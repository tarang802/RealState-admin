<?php
include 'db.php';

// --- 1. Fetch data for Dynamic Filters ---
function get_distinct_options($conn, $column) {
    $result = $conn->query("SELECT DISTINCT {$column} FROM properties WHERE {$column} IS NOT NULL AND {$column} != '' ORDER BY {$column} ASC");
    return $result->fetch_all(MYSQLI_ASSOC);
}
$locations = get_distinct_options($conn, 'location');
$property_types = get_distinct_options($conn, 'property_type');
$configurations = get_distinct_options($conn, 'configuration');
$listing_types = get_distinct_options($conn, 'listing_type');

// --- 2. GET HERO IMAGES ---
$hero_slides = $conn->query("SELECT image_filename FROM hero_images ORDER BY display_order ASC, id DESC")->fetch_all(MYSQLI_ASSOC);

// --- 3. GET PROPERTIES ---
$properties = [];
$sql = "SELECT id, name, location, price, price_unit, video_url, description FROM properties ORDER BY created_at DESC LIMIT 9";
$property_result = $conn->query($sql);

if ($property_result) {
    $image_stmt = $conn->prepare("SELECT thumbnail_filename FROM property_images WHERE property_id = ? ORDER BY display_order ASC, id ASC");
    while($row = $property_result->fetch_assoc()) {
        $image_stmt->bind_param("i", $row['id']);
        $image_stmt->execute();
        $images_result = $image_stmt->get_result();
        $row['thumbnails'] = $images_result->fetch_all(MYSQLI_ASSOC);
        $properties[] = $row;
    }
    $image_stmt->close();
}

function formatPrice($price_val, $unit = null) {
    $price = floatval($price_val);
    if ($price <= 0) return 'Price on Request';
    if ($price >= 10000000) return '₹' . number_format($price / 10000000, 2) . ' Cr';
    if ($price >= 100000) return '₹' . number_format($price / 100000, 2) . ' Lac';
    $unit_clean = strtolower(trim($unit ?? ''));
    if ($unit_clean === 'crores') return '₹' . number_format($price, 2) . ' Cr';
    if ($unit_clean === 'lakhs') return '₹' . number_format($price, 2) . ' Lac';
    return '₹' . number_format($price);
}

function generate_options($options, $column_name, $selected_value) {
    foreach ($options as $option) {
        $value = $option[$column_name];
        $is_selected = ($selected_value == $value) ? 'selected' : '';
        echo "<option value=\"" . htmlspecialchars($value) . "\" $is_selected>" . htmlspecialchars($value) . "</option>";
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>REALSTATE - Find Your Dream Home</title>
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/swiper@8/swiper-bundle.min.css" />
    <style>
        :root {
            --primary-color: #003366; --secondary-color: #f39c12; --bg-color: #f7f9fc;
            --text-dark: #2c3e50; --text-light: #7f8c8d; --white: #ffffff; --border-color: #e9eef2;
            --font-family-sans: 'Poppins', sans-serif; --font-family-serif: 'Playfair Display', serif;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: var(--font-family-sans); background-color: var(--bg-color); color: var(--text-dark); }
        .content-wrapper { max-width: 1200px; margin: 0 auto; padding: 0 1rem; }
        
        .main-header { position: sticky; top: 0; z-index: 1000; background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border-bottom: 1px solid var(--border-color); }
        .header-container { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo { font-family: var(--font-family-serif); font-size: 1.8rem; color: var(--primary-color); text-decoration: none; }
        .nav-toggle { display: none; }
        .main-nav ul { list-style: none; display: flex; gap: 0.5rem; }
        .main-nav a { text-decoration: none; color: var(--text-dark); font-weight: 500; padding: 0.5rem 1rem; border-radius: 6px; transition: all 0.3s ease; }
        .main-nav a:hover { color: var(--primary-color); background-color: var(--border-color); }
        .main-nav a.active { background-color: var(--primary-color); color: var(--white); }

        @media (max-width: 992px) {
            .nav-toggle { display: block; font-size: 1.5rem; background: none; border: none; cursor: pointer; color: var(--primary-color); z-index: 1001; }
            .main-nav { display: none; position: absolute; top: 70px; left: 0; width: 100%; background: var(--white); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
            .main-nav.nav-open { display: block; }
            .main-nav ul { flex-direction: column; padding: 1rem 0; }
            .main-nav li { width: 100%; }
            .main-nav a { display: block; text-align: center; padding: 1rem; border-radius: 0; }
        }

        .hero-section { position: relative; width: 100%; height: 65vh; max-height: 550px; background: #333; }
        .hero-swiper-container { width: 100%; height: 100%; }
        .hero-swiper-container img { width: 100%; height: 100%; object-fit: cover; filter: brightness(0.6); }
        .hero-text { position: absolute; text-align: center; color: var(--white); z-index: 10; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 90%;}
        .hero-text h1 { font-family: var(--font-family-serif); font-size: clamp(2rem, 5vw, 3rem); margin-bottom: 0.5rem; }
        .hero-text p { font-size: clamp(1rem, 2.5vw, 1.2rem); font-weight: 400; }

        .filter-bar-container { position: relative; margin-top: -80px; z-index: 20; }
        .filter-bar { background: var(--white); padding: 2rem; border-radius: 12px; box-shadow: 0 15px 40px rgba(0, 41, 82, 0.1); }
        .filter-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; align-items: flex-end; }
        .form-group label { font-weight: 600; font-size: 0.9rem; display: block; margin-bottom: 0.5rem; }
        .form-group select { width: 100%; padding: 0.8rem; border-radius: 6px; border: 1px solid #ccc; background-color: #fff; font-size: 1rem; }
        .btn-search { padding: 0.8rem; background: var(--secondary-color); color: var(--white); border: none; border-radius: 6px; font-weight: 600; cursor: pointer; transition: background 0.3s; width: 100%; font-size: 1rem; }
        .btn-search:hover { background: #e68a00; }

        .section { padding: 4rem 1rem; }
        .section-title { text-align: center; font-family: var(--font-family-serif); font-size: 2.5rem; color: var(--text-dark); margin-bottom: 3rem; }
        .property-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 2rem; }
        .property-card { background: var(--white); border-radius: 12px; overflow: hidden; box-shadow: 0 5px 25px rgba(0, 41, 82, 0.08); transition: all 0.3s ease; display: flex; flex-direction: column; }
        .property-card:hover { transform: translateY(-8px); box-shadow: 0 15px 35px rgba(0, 41, 82, 0.12); }
        
        /* --- THIS IS THE CORRECT FIX FOR UNIFORM IMAGE SIZES --- */
        .card-image-slider {
            position: relative;
            aspect-ratio: 16 / 10; /* Forces a consistent widescreen shape */
            background-color: var(--border-color);
        }
        .property-card .card-image-slider .swiper-container,
        .property-card .card-image-slider .swiper-slide,
        .property-card .card-image-slider img {
            width: 100%;
            height: 100%;
            object-fit: cover; /* This prevents stretching and distortion */
        }
        /* --- END OF FIX --- */

        .card-swiper-container .swiper-button-next, .card-swiper-container .swiper-button-prev { color: var(--white); --swiper-navigation-size: 28px; }
        .card-swiper-container .swiper-button-next:after, .card-swiper-container .swiper-button-prev:after { text-shadow: 0 0 8px rgba(0,0,0,0.6); }
        .video-indicator { position: absolute; top: 12px; right: 12px; background: rgba(0,0,0,0.6); color: white; border-radius: 50%; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; font-size: 14px; z-index: 5; }
        .card-content { padding: 1.5rem; flex-grow: 1; display: flex; flex-direction: column; }
        .card-title { font-size: 1.25rem; font-weight: 600; margin-bottom: 0.5rem; }
        .card-location { color: var(--text-light); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem; }
        .card-description { font-size: 0.9rem; color: #555; line-height: 1.5; margin-bottom: 1.5rem; flex-grow: 1; }
        .card-footer { display: flex; justify-content: space-between; align-items: center; margin-top: auto; }
        .card-price { font-size: 1.4rem; font-weight: 700; color: var(--primary-color); }
        .btn-details { background: var(--border-color); color: var(--text-dark); text-decoration: none; padding: 0.6rem 1.2rem; border-radius: 6px; font-weight: 500; transition: all 0.3s ease; }
        .btn-details:hover { background: var(--primary-color); color: var(--white); }
        
        footer { background-color: var(--text-dark); color: var(--white); text-align: center; padding: 2rem 1rem; margin-top: 3rem; }
    </style>
</head>
<body>
    <header class="main-header">
        <div class="content-wrapper header-container">
            <a href="index.php" class="logo">REALSTATE</a>
            <button class="nav-toggle" id="nav-toggle" aria-label="Toggle navigation"><i class="fas fa-bars"></i></button>
            <nav class="main-nav" id="main-nav">
                <ul>
                    <li><a href="index.php" class="active">HOME</a></li>
                    <li><a href="about.php">ABOUT US</a></li>
                    <li><a href="properties.php">PROPERTIES</a></li>
                    <li><a href="agents.php">OUR AGENTS</a></li>
                    <li><a href="contact.php">CONTACT</a></li>
                </ul>
            </nav>
        </div>
    </header>
    
    <main>
        <section class="hero-section">
            <div class="swiper-container hero-swiper-container">
                <div class="swiper-wrapper">
                    <?php if (!empty($hero_slides)): foreach($hero_slides as $slide): ?>
                        <div class="swiper-slide"><img loading="eager" src="uploads/<?= htmlspecialchars($slide['image_filename']) ?>" alt="Real Estate Promotion"></div>
                    <?php endforeach; else: ?>
                        <div class="swiper-slide"><img src="https://via.placeholder.com/1600x900.png?text=Welcome" alt="Fallback Hero Image"></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="hero-text">
                <h1>Find Your Next Dream Home</h1>
                <p>The best properties in Tamil Nadu, curated for you.</p>
            </div>
        </section>

        <div class="content-wrapper filter-bar-container">
            <div class="filter-bar">
                <form action="properties.php" method="GET" class="filter-form">
                    <div class="form-group"><label>Listing Type</label><select name="listing_type"><option value="">All</option><?php generate_options($listing_types, 'listing_type', $_GET['listing_type'] ?? ''); ?></select></div>
                    <div class="form-group"><label>Location</label><select name="location"><option value="">All</option><?php generate_options($locations, 'location', $_GET['location'] ?? ''); ?></select></div>
                    <div class="form-group"><label>Property Type</label><select name="property_type"><option value="">All</option><?php generate_options($property_types, 'property_type', $_GET['property_type'] ?? ''); ?></select></div>
                    <div class="form-group"><button type="submit" class="btn-search"><i class="fa-solid fa-magnifying-glass"></i> Search</button></div>
                </form>
            </div>
        </div>
        
        <section class="section">
            <div class="content-wrapper">
                <h2 class="section-title">Featured Properties</h2>
                <div class="property-grid">
                    <?php if (!empty($properties)): foreach($properties as $property): ?>
                        <div class="property-card">
                            <div class="card-image-slider">
                                <?php if(!empty($property['video_url'])): ?>
                                    <div class="video-indicator"><i class="fas fa-play"></i></div>
                                <?php endif; ?>
                                <div class="swiper-container card-swiper-container">
                                    <div class="swiper-wrapper">
                                        <?php if (!empty($property['thumbnails'])): foreach($property['thumbnails'] as $img): ?>
                                            <div class="swiper-slide"><img loading="lazy" src="uploads/<?= htmlspecialchars($img['thumbnail_filename']) ?>" alt="<?= htmlspecialchars($property['name']) ?>"></div>
                                        <?php endforeach; else: ?>
                                            <div class="swiper-slide"><img loading="lazy" src="https://via.placeholder.com/400x250.png?text=No+Image" alt="No Image"></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="swiper-button-next"></div>
                                    <div class="swiper-button-prev"></div>
                                </div>
                            </div>
                            <div class="card-content">
                                <h3 class="card-title"><a href="property-detail.php?id=<?= $property['id'] ?>" style="text-decoration:none; color:inherit;"><?= htmlspecialchars($property['name']) ?></a></h3>
                                <p class="card-location"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($property['location']) ?></p>
                                <p class="card-description">
                                    <?php
                                        $clean_desc = strip_tags($property['description']);
                                        echo htmlspecialchars(mb_substr($clean_desc, 0, 80)) . (mb_strlen($clean_desc) > 80 ? '...' : '');
                                    ?>
                                </p>
                                <div class="card-footer">
                                    <span class="card-price"><?= formatPrice($property['price'], $property['price_unit'] ?? null) ?></span>
                                    <a href="property-detail.php?id=<?= $property['id'] ?>" class="btn-details">Details</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; else: ?>
                        <p style='text-align: center; grid-column: 1 / -1; padding: 2rem;'>No featured properties found at the moment.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>
    
    <footer>
        <p>Real Estate Site &copy; 2025 | <a href="login.php" style="color:white;">Admin Login</a></p>
    </footer>

    <script src="https://unpkg.com/swiper@8/swiper-bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const navToggle = document.getElementById('nav-toggle');
            const mainNav = document.getElementById('main-nav');
            if (navToggle) {
                navToggle.addEventListener('click', function() {
                    mainNav.classList.toggle('nav-open');
                });
            }

            new Swiper('.hero-swiper-container', { 
                loop: true, 
                effect: 'fade',
                autoplay: { delay: 4000, disableOnInteraction: false },
            });
            
            document.querySelectorAll('.card-swiper-container').forEach(function(container) {
                new Swiper(container, { 
                    loop: true, 
                    effect: 'slide',
                    navigation: {
                        nextEl: container.querySelector('.swiper-button-next'),
                        prevEl: container.querySelector('.swiper-button-prev'),
                    },
                });
            });
        });
    </script>
</body>
</html>