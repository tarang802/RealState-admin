<?php
session_start();
// Create a secret, random token for this page load
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';
$message = '';

// --- Handle Deleting an Image --- (This logic is now moved to delete_hero.php)

// --- Handle Uploading a New Image ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES['hero_image'])) {
    // Note: We recommend adding file type validation here as well
    $upload_dir = 'uploads/';
    $file_name = time() . '_' . basename($_FILES['hero_image']['name']);
    $target_file = $upload_dir . $file_name;
    if (move_uploaded_file($_FILES['hero_image']['tmp_name'], $target_file)) {
        $stmt_insert = $conn->prepare("INSERT INTO hero_images (image_filename) VALUES (?)");
        $stmt_insert->bind_param("s", $file_name);
        if ($stmt_insert->execute()) {
            $message = "✅ New image uploaded successfully.";
        }
        $stmt_insert->close();
    } else {
        $message = "❌ Error uploading file.";
    }
}

// Fetch all hero images to display them
$hero_images_result = $conn->query("SELECT id, image_filename FROM hero_images ORDER BY display_order ASC, id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Homepage Slider</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <style>
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #e8f0ff, #fde7f9); transition: background 0.3s ease; padding: 1rem; box-sizing: border-box; min-height:100vh; }
        body.dark-mode { background: linear-gradient(135deg, #0f0f0f, #2e1a2b); }
        
        .page-container { 
            max-width: 1000px; margin: auto; padding: 1.5rem; border-radius: 16px; 
            background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px); 
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15); border: 1px solid rgba(255, 255, 255, 0.2); color: #1e1e2f; 
        }
        body.dark-mode .page-container { background: rgba(30, 30, 30, 0.5); border-color: rgba(255, 255, 255, 0.1); color: #f0f0f0; }

        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { margin: 0; font-size: 1.8rem; }
        .header-actions { display: flex; gap: 1rem; align-items: center; }
        .btn { padding: 0.7rem 1.2rem; border-radius: 6px; text-decoration: none; font-weight: bold; border: none; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 0.5rem; }
        .btn-back, .btn-mode { background: #1e1e2f; color: white; }
        body.dark-mode .btn-back { background: #4a4a5e; }
        body.dark-mode .btn-mode { background: #f0f0f0; color: #1e1e2f; }
        .upload-section { padding: 1.5rem; background: rgba(0,0,0,0.02); border-radius: 8px; }
        body.dark-mode .upload-section { background: rgba(255,255,255,0.05); }
        label { font-weight: 600; display: block; margin-bottom: 0.5rem; }
        input[type="file"] { width: 100%; font-size: 1rem; }
        .btn-upload { background-color: #3498db; color: white; width: 100%; margin-top: 1rem; padding: 0.8rem; font-size: 1rem; }
        .message { text-align: center; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: bold; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .gallery-header { margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid rgba(0,0,0,0.1); }
        body.dark-mode .gallery-header { border-top-color: rgba(255,255,255,0.1); }
        .gallery-header small { color: #555; font-weight: normal; }
        body.dark-mode .gallery-header small { color: #bbb; }
        .saving-indicator { display: none; margin-left: 1rem; font-weight: bold; color: #3498db; }
        body.dark-mode .saving-indicator { color: #91c8ff; }
        .image-gallery { display: flex; flex-wrap: wrap; gap: 1rem; margin-top: 1.5rem; }
        .image-item { background: #fff; padding: 0.5rem; border-radius: 8px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.08); cursor: grab; transition: box-shadow 0.2s ease; }
        .image-item:active { cursor: grabbing; box-shadow: 0 8px 20px rgba(0,0,0,0.15); }
        .image-item img { width: 180px; height: 100px; object-fit: cover; display: block; margin-bottom: 0.5rem; border-radius: 5px; }
        body.dark-mode .image-item { background: #1e1e2f; border: 1px solid #444; }
        .btn-delete { width: 100%; margin-top: 0.5rem; background-color: #e74c3c; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-weight: bold; font-family: inherit; font-size: inherit; border: none; cursor: pointer; }
        .sortable-ghost { opacity: 0.4; background: #c8ebfb; }
    </style>
</head>
<body class="admin-page">
    <input type="hidden" id="csrf-token-value" value="<?= $_SESSION['csrf_token'] ?>">

    <div class="page-container">
        <header class="page-header">
            <h2>🖼️ Manage Homepage Slider</h2>
            <div class="header-actions">
                <a href="dashboard.php" class="btn btn-back">⬅ Back</a>
                <button class="btn btn-mode" onclick="toggleDarkMode()">🌓 Mode</button>
            </div>
        </header>

        <main>
            <div class="upload-section">
                <h3>Upload New Image</h3>
                <?php if (!empty($message)): ?>
                    <p class="message"><?= htmlspecialchars($message) ?></p>
                <?php endif; ?>
                <form action="manage_hero.php" method="post" enctype="multipart/form-data">
                    <label for="hero_image">Select Image (Recommended Aspect Ratio: 16:9)</label>
                    <input type="file" name="hero_image" id="hero_image" required accept="image/*">
                    <button type="submit" class="btn btn-upload">Upload Image</button>
                </form>
            </div>

            <div class="gallery-header">
                <h2>Current Slider Images <small>(Drag to reorder)</small><span class="saving-indicator">Saving...</span></h2>
            </div>
            
            <div class="image-gallery" id="sortable-gallery">
                <?php if ($hero_images_result->num_rows > 0): ?>
                    <?php while($img = $hero_images_result->fetch_assoc()): ?>
                        <div class="image-item" data-id="<?= $img['id'] ?>">
                            <img src="uploads/<?= htmlspecialchars($img['image_filename']) ?>" alt="Hero Image">
                            <form action="delete_hero.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this image?');">
                                <input type="hidden" name="id" value="<?= $img['id'] ?>">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <button type="submit" class="btn-delete">Delete</button>
                            </form>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No images have been uploaded for the hero slider yet.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
      function toggleDarkMode() { document.body.classList.toggle('dark-mode'); localStorage.setItem('theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light'); }
      window.onload = () => { if (localStorage.getItem('theme') === 'dark') { document.body.classList.add('dark-mode'); } };

      const gallery = document.getElementById('sortable-gallery');
      const savingIndicator = document.querySelector('.saving-indicator');
      const csrfToken = document.getElementById('csrf-token-value').value; // Get token from hidden input

      new Sortable(gallery, {
          animation: 150,
          ghostClass: 'sortable-ghost',
          onEnd: function () {
              savingIndicator.style.display = 'inline';
              const imageIds = Array.from(gallery.querySelectorAll('.image-item')).map(item => item.dataset.id);
              
              // Create the data payload including the CSRF token
              const payload = {
                  image_ids: imageIds,
                  csrf_token: csrfToken 
              };

              fetch('update_hero_order.php', {
                  method: 'POST',
                  headers: { 'Content-Type': 'application/json' },
                  body: JSON.stringify(payload) // Send the payload
              })
              .then(response => response.json())
              .then(data => {
                  if (!data.success) {
                      alert('Failed to save order: ' + (data.message || 'Unknown error'));
                  }
                  savingIndicator.style.display = 'none';
              })
              .catch(() => { alert('Failed to save order'); savingIndicator.style.display = 'none'; });
          }
      });
    </script>
</body>
</html>