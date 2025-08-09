<?php
include 'db.php';

$property_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$property_id) { echo "Property not found."; exit(); }

$stmt = $conn->prepare("SELECT * FROM properties WHERE id = ?");
$stmt->bind_param("i", $property_id);
$stmt->execute();
$property = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$property) { echo "Property not found."; exit(); }

$images = [];
$img_stmt = $conn->prepare("SELECT id, original_filename FROM property_images WHERE property_id = ? ORDER BY display_order ASC, id ASC");
$img_stmt->bind_param("i", $property_id);
$img_stmt->execute();
$result_images = $img_stmt->get_result();
while($row = $result_images->fetch_assoc()) { $images[] = $row; }
$img_stmt->close();
$conn->close();

function formatPriceDetail($price) {
    $value = floatval($price);
    if ($value <= 0) return 'Price on Request';
    if ($value >= 10000000) return '₹ ' . number_format($value / 10000000, 2) . ' Cr';
    if ($value >= 100000) return '₹ ' . number_format($value / 100000, 2) . ' Lac';
    return '₹ ' . number_format($value);
}

function getYouTubeEmbedUrl($url) {
    if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match)) {
        return 'https://www.youtube.com/embed/' . $match[1];
    }
    return null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($property['name']) ?> - REALSTATE</title>
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="stylesheet" href="style.css?v=1.5">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <style>
        body { background-color: #f7f9fc; font-family: 'Poppins', sans-serif; }
        .content-wrapper { max-width: 1200px; margin: 0 auto; padding: 0 1rem; }
        .main-header { position: sticky; top: 0; z-index: 1000; background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border-bottom: 1px solid #e9eef2; }
        .header-container { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo { font-family: 'Playfair Display', serif; font-size: 1.8rem; color: #003366; text-decoration: none; }
        .main-nav ul { list-style: none; display: flex; gap: 0.5rem; margin:0; padding:0; }
        .main-nav a { text-decoration: none; color: #2c3e50; font-weight: 500; padding: 0.5rem 1rem; border-radius: 6px; transition: all 0.3s ease; }
        .nav-toggle { display: none; }
        
        .detail-wrapper { margin: 2rem auto; }
        .detail-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 2.5rem; }
        
        .gallery-container { display: flex; gap: 1rem; }
        .gallery-thumbnails { flex: 0 0 80px; }
        .thumbnail-img { width: 80px; height: 60px; object-fit: cover; cursor: pointer; border: 2px solid #ddd; border-radius: 4px; margin-bottom: 0.5rem; transition: border-color 0.2s; }
        .thumbnail-img:hover, .thumbnail-img.active { border-color: #3498db; }
        .gallery-main-image { flex: 1; }
        .main-img { display: block; width: 100%; height: auto; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }

        .property-sidebar { background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .property-title { font-size: 2rem; color: #1e1e2f; margin: 0 0 0.5rem; line-height: 1.3; }
        .property-location { font-size: 1.1rem; color: #555; margin-bottom: 1.5rem; }
        .property-price { font-size: 2.2rem; font-weight: bold; color: #e63946; margin-bottom: 2rem; }
        
        .inquiry-form h3 { margin-top: 0; border-bottom: 2px solid #f0f0f0; padding-bottom: 0.5rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group input[type="text"], .form-group input[type="email"] { width: 100%; padding: 0.8rem; border-radius: 6px; border: 1px solid #ccc; font-size: 1rem; box-sizing: border-box; }
        .form-group button { width: 100%; background: #27ae60; color: white; padding: 0.9rem; border: none; border-radius: 6px; font-weight: bold; font-size: 1.1rem; cursor: pointer; }
        #form-message { margin-top: 1rem; font-weight: bold; text-align: center; }

        .property-lower-details { background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-top: 2rem; grid-column: 1 / -1; }
        .property-lower-details h2 { border-bottom: 2px solid #f0f0f0; padding-bottom: 0.5rem; }
        .property-description { line-height: 1.8; color: #444; }
        
        .video-container { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; max-width: 100%; background: #000; border-radius: 8px; }
        .video-container iframe, .video-container video { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }

        @media (max-width: 900px) {
            .detail-grid { grid-template-columns: 1fr; }
            .property-sidebar { order: -1; }
            .nav-toggle { display: block; font-size: 1.5rem; background: none; border: none; cursor: pointer; color: #003366; z-index: 1001; }
            .main-nav { display: none; position: absolute; top: 70px; left: 0; width: 100%; background: #fff; box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
            .main-nav.nav-open { display: block; }
            .main-nav ul { flex-direction: column; padding: 1rem 0; }
            .main-nav li { width: 100%; }
            .main-nav a { display: block; text-align: center; padding: 1rem; border-radius: 0; }
        }
    </style>
</head>
<body>

<header class="main-header">
    <div class="content-wrapper header-container">
        <a href="index.php" class="logo">REALSTATE</a>
        <button class="nav-toggle" id="nav-toggle" aria-label="Toggle navigation"><i class="fas fa-bars"></i></button>
        <nav class="main-nav" id="main-nav">
            <ul>
                <li><a href="index.php">HOME</a></li>
                <li><a href="about.php">ABOUT US</a></li>
                <li><a href="properties.php">PROPERTIES</a></li>
                <li><a href="agents.php">OUR AGENTS</a></li>
                <li><a href="contact.php">CONTACT</a></li>
            </ul>
        </nav>
    </div>
</header>

<main>
    <div class="detail-wrapper">
        <div class="detail-grid">
            <div class="property-gallery">
                <div class="gallery-container">
                    <div class="gallery-thumbnails">
                        <?php if (!empty($images)): foreach($images as $img): ?>
                            <img src="uploads/<?= htmlspecialchars($img['original_filename']) ?>" class="thumbnail-img" onmouseover="changeImage(this)">
                        <?php endforeach; else: ?>
                            <img src="https://via.placeholder.com/80x60.png?text=No+Image" class="thumbnail-img">
                        <?php endif; ?>
                    </div>
                    <div class="gallery-main-image">
                        <img src="uploads/<?= htmlspecialchars($images[0]['original_filename'] ?? 'fallback.jpg') ?>" id="main-img" class="main-img">
                    </div>
                </div>
            </div>

            <aside class="property-sidebar">
                <h1 class="property-title"><?= htmlspecialchars($property['name']) ?></h1>
                <p class="property-location"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($property['location']) ?></p>
                <p class="property-price"><?= formatPriceDetail($property['price']) ?></p>
                <div class="inquiry-form">
                    <h3>Make an Inquiry</h3>
                    <form id="inquiryForm" method="POST">
                        <input type="hidden" name="property_id" value="<?= $property['id'] ?>">
                        <input type="hidden" name="property_name" value="<?= htmlspecialchars($property['name']) ?>">
                        <div class="form-group"><input type="text" name="name" placeholder="Your Name *" required></div>
                        <div class="form-group"><input type="text" name="phone" placeholder="Your Phone Number *" required></div>
                        <div class="form-group"><input type="email" name="email" placeholder="Your Email Address *" required></div>
                        <div class="form-group"><button type="submit">Submit Inquiry</button></div>
                        <div id="form-message"></div>
                    </form>
                </div>
            </aside>

            <div class="property-lower-details">
                <h2>Description</h2>
                <p class="property-description"><?= nl2br(htmlspecialchars($property['description'])) ?></p>

                <?php
                    $video_url = $property['video_url'] ?? '';
                    $youtube_embed_url = getYouTubeEmbedUrl($video_url);

                    if ($youtube_embed_url):
                ?>
                    <h2 style="margin-top:2rem;">Property Video</h2>
                    <div class="video-container">
                        <iframe src="<?= htmlspecialchars($youtube_embed_url) ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    </div>
                <?php
                    elseif (!empty($video_url) && strpos($video_url, 'uploads/videos/') !== false && file_exists($video_url)):
                ?>
                    <h2 style="margin-top:2rem;">Property Video</h2>
                    <div class="video-container">
                        <video controls width="100%">
                            <source src="<?= htmlspecialchars($video_url) ?>" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<footer>
    <p>Real Estate Site &copy; 2025 | <a href="login.php" style="color:white;">Admin Login</a></p>
</footer>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const navToggle = document.getElementById('nav-toggle');
        const mainNav = document.getElementById('main-nav');
        if (navToggle) {
            navToggle.addEventListener('click', function() {
                mainNav.classList.toggle('nav-open');
            });
        }
        
        const firstThumbnail = document.querySelector('.thumbnail-img');
        if (firstThumbnail) {
            firstThumbnail.classList.add('active');
        }

        const form = document.getElementById('inquiryForm');
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const messageDiv = document.getElementById('form-message');
            messageDiv.innerHTML = "Sending...";
            const formData = new FormData(form);

            fetch('submit_inquiry.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                messageDiv.innerHTML = `<div style="color:green;">${data}</div>`;
                form.reset();
            })
            .catch(error => {
                messageDiv.innerHTML = `<div style="color:red;">An error occurred. Please try again.</div>`;
            });
        });
    });

    function changeImage(element) {
        document.querySelectorAll('.thumbnail-img').forEach(t => t.classList.remove('active'));
        element.classList.add('active');
        const mainImg = document.getElementById('main-img');
        mainImg.src = element.src;
    }
</script>

</body>
</html>
