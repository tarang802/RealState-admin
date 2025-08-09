<?php
session_start();
// Create a secret, random token for this page load, which will be used in the delete forms.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

// --- Handle Search Functionality ---
$search_term = $_GET['search'] ?? '';
$properties = [];

$sql = "SELECT * FROM properties";
$params = [];
$types = '';

if (!empty($search_term)) {
    $sql .= " WHERE name LIKE ? OR property_code LIKE ?";
    $like_term = "%" . $search_term . "%";
    $params[] = $like_term;
    $params[] = $like_term;
    $types = 'ss';
}
$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while($row = $result->fetch_assoc()) {
        $properties[] = $row;
    }
}
$stmt->close();
// We keep the connection open to use it inside the loop below
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Properties - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #e8f0ff, #fde7f9); transition: background-color 0.3s; padding: 1rem; box-sizing: border-box; min-height: 100vh; }
        body.dark-mode { background: linear-gradient(135deg, #0f0f0f, #2e1a2b); }
        
        .page-container { 
            max-width: 1200px; 
            margin: auto; 
            padding: 1.5rem; 
            border-radius: 16px; 
            background: rgba(255, 255, 255, 0.2); 
            backdrop-filter: blur(15px); 
            -webkit-backdrop-filter: blur(15px); 
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15); 
            border: 1px solid rgba(255, 255, 255, 0.2); 
            color: #1e1e2f;
        }
        body.dark-mode .page-container { background: rgba(30, 30, 30, 0.5); border-color: rgba(255, 255, 255, 0.1); color: #f0f0f0; }

        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { margin: 0; font-size: 1.8rem; }
        .header-actions { display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; }
        .search-form { display: flex; gap: 0.5rem; }
        .search-form input { padding: 0.7rem; border: 1px solid #ccc; border-radius: 6px; background-color: rgba(255,255,255,0.5); font-size: 1rem; }
        body.dark-mode .search-form input { background: rgba(43,43,43,0.5); color: white; border-color: #444; }
        .btn { padding: 0.7rem 1.2rem; border-radius: 6px; text-decoration: none; font-weight: bold; border: none; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 0.5rem; }
        .btn-search { background-color: #3498db; color: white; }
        .btn-back { background: #1e1e2f; color: white; }
        .btn-mode { background: #1e1e2f; color: white; }
        body.dark-mode .btn-mode { background: #f0f0f0; color: #1e1e2f; }
        body.dark-mode .btn-back { background: #4a4a5e; }

        .content-header { margin-bottom: 2rem; padding-bottom: 1rem; border-bottom: 1px solid rgba(0,0,0,0.1); }
        body.dark-mode .content-header { border-bottom-color: rgba(255,255,255,0.1); }
        .content-header h3 { margin: 0; }
        .property-count { color: #555; font-weight: 600; }
        body.dark-mode .property-count { color: #bbb; }
        .property-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; }
        .property-card { background: #fff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); overflow: hidden; display: flex; flex-direction: column; transition: transform 0.2s ease, box-shadow 0.2s ease; }
        body.dark-mode .property-card { background: #2c3e50; }
        .property-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.12); }
        .card-image { width: 100%; height: 180px; object-fit: cover; background-color: #f0f0f0; }
        .card-content { padding: 1rem; flex-grow: 1; }
        .card-content h3 { margin: 0 0 0.5rem; font-size: 1.2rem; }
        .property-code { font-size: 0.8rem; background: #eee; color: #555; padding: 2px 6px; border-radius: 4px; display: inline-block; margin-bottom: 0.5rem; font-family: monospace; }
        body.dark-mode .property-code { background: #444; color: #ddd; }
        .card-details { font-size: 0.9rem; color: #666; margin-bottom: 1rem; }
        body.dark-mode .card-details { color: #ccc; }
        .card-actions { display: flex; gap: 0.5rem; padding: 1rem; background-color: #f9f9f9; border-top: 1px solid #eee; }
        body.dark-mode .card-actions { background-color: #1e1e2f; border-top-color: #444; }
        .btn-edit { flex-grow: 1; text-align: center; justify-content: center; background-color: #27ae60; color: white; }
        
        .delete-form { margin: 0; flex-grow: 1; }
        .btn-delete { width: 100%; background-color: #e74c3c; color: white; }
        
        @media (max-width: 768px) {
            body { padding: 0.5rem; }
            .page-container { padding: 1rem; background: #ffffff; backdrop-filter: none; -webkit-backdrop-filter: none; }
            body.dark-mode .page-container { background: #1e1e2f; }
            .page-header { flex-direction: column; align-items: flex-start; gap: 1.5rem; }
            .header-actions { width: 100%; flex-direction: column; align-items: stretch; }
            .header-actions .btn { justify-content: center; }
            .search-form { flex-direction: column; align-items: stretch; }
            .search-form input, .search-form button { width: 100%; box-sizing: border-box; }
        }
    </style>
</head>
<body class="admin-page">

    <div class="page-container">
        <header class="page-header">
            <h2>🏡 Manage Properties</h2>
            <div class="header-actions">
                <form action="manage-properties.php" method="GET" class="search-form">
                    <input type="search" name="search" placeholder="Search by name or code..." value="<?= htmlspecialchars($search_term) ?>">
                    <button type="submit" class="btn btn-search">🔍 Search</button>
                </form>
                <a href="dashboard.php" class="btn btn-back">⬅ Back</a>
                <button class="btn btn-mode" onclick="toggleDarkMode()">🌓 Mode</button>
            </div>
        </header>

        <main class="main-content">
            <div class="content-header">
                <h3>
                    <?php
                        if (!empty($search_term)) {
                            echo 'Search Results for "' . htmlspecialchars($search_term) . '"';
                        } else {
                            echo 'All Properties';
                        }
                    ?>
                </h3>
                <span class="property-count">📊 <?= count($properties) ?> properties found</span>
            </div>

            <div class="property-grid">
                <?php if (!empty($properties)): ?>
                    <?php foreach($properties as $property): ?>
                        <div class="property-card">
                            <?php
                                // CORRECTED LOGIC: Fetch the first thumbnail for this property from the property_images table
                                $main_image_path = 'https://via.placeholder.com/400x300.png?text=No+Image'; // Fallback
                                $img_stmt = $conn->prepare("SELECT thumbnail_filename FROM property_images WHERE property_id = ? ORDER BY display_order ASC, id ASC LIMIT 1");
                                $img_stmt->bind_param("i", $property['id']);
                                $img_stmt->execute();
                                $img_result = $img_stmt->get_result()->fetch_assoc();
                                if ($img_result && file_exists('uploads/' . $img_result['thumbnail_filename'])) {
                                    $main_image_path = 'uploads/' . htmlspecialchars($img_result['thumbnail_filename']);
                                }
                                $img_stmt->close();
                            ?>
                            <img src="<?= $main_image_path ?>" alt="<?= htmlspecialchars($property['name']) ?>" class="card-image">

                            <div class="card-content">
                                <h3><?= htmlspecialchars($property['name']) ?></h3>
                                <span class="property-code"><?= htmlspecialchars($property['property_code']) ?></span>
                                <p class="card-details">
                                    <strong>Location:</strong> <?= htmlspecialchars($property['location']) ?><br>
                                    <strong>Status:</strong> <?= htmlspecialchars($property['status']) ?><br>
                                </p>
                            </div>

                            <div class="card-actions">
                                <a href="edit-property.php?id=<?= $property['id'] ?>" class="btn btn-edit">✏️ Edit</a>
                                <form action="delete-property.php" method="POST" class="delete-form" onsubmit="return confirm('Are you sure you want to delete this property?');">
                                    <input type="hidden" name="id" value="<?= $property['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <button type="submit" class="btn btn-delete">🗑️ Delete</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No properties found. <a href="add-property.php">Add one now</a>.</p>
                <?php endif; ?>
            </div>

        </main>
    </div>
    
    <script>
      function toggleDarkMode() {
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light');
      }
      window.onload = () => {
        if (localStorage.getItem('theme') === 'dark') {
          document.body.classList.add('dark-mode');
        }
      };
    </script>
    <?php $conn->close(); // Close the database connection at the very end of the script ?>
</body>
</html>