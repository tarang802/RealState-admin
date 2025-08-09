<?php
include 'db.php';

// --- GET PROPERTIES WITH CORRECT FILTERS ---
$properties = [];
$sql = "SELECT * FROM properties";
$conditions = [];
$params = [];
$types = '';

// Use the same filter names as index.php for consistency
if (!empty($_GET['listing_type'])) { $conditions[] = "listing_type = ?"; $params[] = $_GET['listing_type']; $types .= 's'; }
if (!empty($_GET['location'])) { $conditions[] = "location = ?"; $params[] = $_GET['location']; $types .= 's'; }
if (!empty($_GET['property_type'])) { $conditions[] = "property_type = ?"; $params[] = $_GET['property_type']; $types .= 's'; }
if (!empty($_GET['configuration'])) { $conditions[] = "configuration LIKE ?"; $params[] = "%".$_GET['configuration']."%"; $types .= 's'; }

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$property_result = $stmt->get_result();
if ($property_result) {
    while($row = $property_result->fetch_assoc()) {
        $properties[] = $row;
    }
}
$stmt->close();


// --- Helper function for formatting price ---
function formatPrice($price) {
    $value = floatval($price);
    if ($value <= 0) return 'Price on request';
    
    if ($value >= 10000000) {
        return '₹ ' . number_format($value / 10000000, 2) . ' Cr';
    } elseif ($value >= 100000) {
        return '₹ ' . number_format($value / 100000, 2) . ' Lac';
    } else {
        return '₹ ' . number_format($value);
    }
}

// Helper function to generate <option> tags
function generate_options($options_array, $selected_value) {
    foreach ($options_array as $option) {
        $value = htmlspecialchars($option);
        $is_selected = ($selected_value == $value) ? 'selected' : '';
        echo "<option value=\"$value\" $is_selected>$value</option>";
    }
}

// Get distinct values for filter dropdowns
$locations_res = $conn->query("SELECT DISTINCT location FROM properties WHERE location IS NOT NULL AND location != '' ORDER BY location ASC")->fetch_all(MYSQLI_ASSOC);
$types_res = $conn->query("SELECT DISTINCT property_type FROM properties WHERE property_type IS NOT NULL AND property_type != '' ORDER BY property_type ASC")->fetch_all(MYSQLI_ASSOC);
$configs_res = $conn->query("SELECT DISTINCT configuration FROM properties WHERE configuration IS NOT NULL AND configuration != '' ORDER BY configuration ASC")->fetch_all(MYSQLI_ASSOC);

$locations = array_column($locations_res, 'location');
$types = array_column($types_res, 'property_type');
$configs = array_column($configs_res, 'configuration');

// NOTE: We keep the connection open so we can use it inside the loop to fetch images.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/favicon.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Properties - REALSTATE</title>
    <link rel="stylesheet" href="style.css?v=1.4">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        .page-title { text-align: center; color: #1e1e2f; margin-top: 2rem; }
        .filter-container { background-color: #fff; padding: 1.5rem 2rem; margin-bottom: 2rem; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .filter-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.5rem; align-items: end; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { font-weight: 600; margin-bottom: 0.5rem; font-size: 0.9rem; color: #555; }
        .form-group input, .form-group select { padding: 0.75rem; border-radius: 6px; border: 1px solid #ccc; font-size: 1rem; }
        .filter-form button { padding: 0.75rem; background-color: #1e1e2f; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 1rem; }
        
        .property-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 2rem; }
        .property-card { background-color: #fff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); overflow: hidden; transition: transform 0.3s ease, box-shadow 0.3s ease; text-decoration: none; color: inherit; display: flex; flex-direction: column; }
        .property-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.12); }
        .card-image { width: 100%; height: 220px; object-fit: cover; background-color: #f0f0f0; }
        .card-content { padding: 1.5rem; flex-grow: 1; }
        .card-title { margin: 0 0 0.5rem; font-size: 1.3rem; color: #333; }
        .card-location { color: #555; margin-bottom: 1rem; }
        .card-footer { display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem; border-top: 1px solid #f0f0f0; background: #f9f9fa; }
        .card-price { font-size: 1.5rem; font-weight: bold; color: #e63946; }
        .card-details-link { font-weight: 600; color: #1e1e2f; }
        .no-results { text-align: center; grid-column: 1 / -1; padding: 3rem; }
    </style>
</head>
<body>

<header class="main-header">
    <div class="header-container">
        <div class="logo">REALSTATE</div>
        <nav class="main-nav">
            <ul>
                <li><a href="index.php">HOME</a></li>
                <li><a href="about.php">ABOUT US</a></li>
                <li><a href="properties.php" class="active">PROPERTIES</a></li>
                <li><a href="agents.php">OUR AGENTS</a></li>
                <li><a href="blog.php">BLOG</a></li>
                <li><a href="contact.php">CONTACT</a></li>
            </ul>
        </nav>
    </div>
</header>

<main>
    <div class="content-wrapper">
        <h1 class="page-title">Explore Our Properties</h1>
        <div class="filter-container">
            <form action="properties.php" method="GET" class="filter-form">
                <div class="form-group">
                    <label for="listing_type">Listing Type</label>
                    <select name="listing_type" id="listing_type">
                        <option value="">All</option>
                        <?php generate_options(["For Sale", "For Rent", "New", "Office Space"], $_GET['listing_type'] ?? ''); ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="location">Location</label>
                    <select name="location" id="location">
                        <option value="">All</option>
                        <?php generate_options($locations, $_GET['location'] ?? ''); ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="property_type">Property Type</label>
                    <select name="property_type" id="property_type">
                        <option value="">All</option>
                        <?php generate_options($types, $_GET['property_type'] ?? ''); ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="configuration">Configuration</label>
                    <select name="configuration" id="configuration">
                        <option value="">All</option>
                         <?php generate_options($configs, $_GET['configuration'] ?? ''); ?>
                    </select>
                </div>
                <button type="submit">Search</button>
            </form>
        </div>

        <div class="property-grid">
            <?php if (!empty($properties)): ?>
                <?php foreach($properties as $row): ?>
                    <a href="property-detail.php?id=<?= $row['id'] ?>" class="property-card">
                        <?php
                            // CORRECTED LOGIC: Fetch the first thumbnail for this property
                            $first_image_path = 'https://via.placeholder.com/400x225.png?text=No+Image'; // Fallback image
                            $img_stmt = $conn->prepare("SELECT thumbnail_filename FROM property_images WHERE property_id = ? ORDER BY display_order ASC, id ASC LIMIT 1");
                            $img_stmt->bind_param("i", $row['id']);
                            $img_stmt->execute();
                            $img_result = $img_stmt->get_result()->fetch_assoc();
                            if ($img_result && file_exists('uploads/' . $img_result['thumbnail_filename'])) {
                                $first_image_path = 'uploads/' . htmlspecialchars($img_result['thumbnail_filename']);
                            }
                            $img_stmt->close();
                        ?>
                        <img src="<?= $first_image_path ?>" alt="<?= htmlspecialchars($row['name']) ?>" class="card-image">
                        <div class="card-content">
                            <h2 class="card-title"><?= htmlspecialchars($row['name']) ?></h2>
                            <p class="card-location"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['location']) ?></p>
                             <p class="card-location"><i class="fas fa-building"></i> <?= htmlspecialchars($row['property_type']) ?> | <i class="fas fa-bed"></i> <?= htmlspecialchars($row['configuration']) ?></p>
                        </div>
                        <div class="card-footer">
                            <span class="card-price"><?= formatPrice($row['price']) ?></span>
                            <span class="card-details-link">View Details →</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="no-results">No properties found matching your filters. Please try again.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php $conn->close(); // Close the connection at the end of the file ?>

<footer>
    <p>Real Estate Site &copy; 2025 | <a href="login.php" style="color:white;">Admin Login</a></p>
</footer>

</body>
</html>