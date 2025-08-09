<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

$message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $slug = $_POST['slug'] ?: strtolower(trim(preg_replace('/[^a-z0-9-]+/', '-', $title)));
    $content = $_POST['content'];
    $image = '';

    // Check if an image was uploaded and there's no error
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image_tmp_name = $_FILES['image']['tmp_name'];
        $image_name = basename($_FILES['image']['name']);
        
        // --- SECURE UPLOAD LOGIC ---
        $upload_dir = 'uploads/';
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $file_extension = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));

        // 1. Check the file extension
        if (in_array($file_extension, $allowed_extensions)) {
            // 2. Verify the MIME type to ensure it's a real image
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $image_tmp_name);
            finfo_close($finfo);

            if (strpos($mime_type, 'image/') === 0) {
                // It's a valid image, proceed with saving
                $image = time() . '_' . $image_name;
                if (move_uploaded_file($image_tmp_name, $upload_dir . $image)) {
                    // File moved successfully
                } else {
                    $message = "❌ Error: Could not move the uploaded file.";
                    $image = ''; // Clear image name on failure
                }
            } else {
                $message = "❌ Error: Invalid file type. The uploaded file is not a real image.";
            }
        } else {
            $message = "❌ Error: Invalid file extension. Only JPG, PNG, GIF, and WEBP are allowed.";
        }
        // --- END OF SECURE UPLOAD LOGIC ---
    }

    // Only proceed to database insertion if there was no upload error message
    if (empty($message)) {
        $stmt = $conn->prepare("INSERT INTO blog_posts (title, slug, content, image) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $title, $slug, $content, $image);
        
        if ($stmt->execute()) {
            $message = "✅ Blog post published successfully!";
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add New Blog Post - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css?v=1.4"> <style>
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #e8f0ff, #fde7f9); transition: background 0.3s ease; padding: 1rem; box-sizing: border-box; min-height:100vh; }
        body.dark-mode { background: linear-gradient(135deg, #0f0f0f, #2e1a2b); }
        .page-container { max-width: 900px; margin: auto; padding: 1.5rem; border-radius: 16px; background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px); box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15); border: 1px solid rgba(255, 255, 255, 0.2); color: #1e1e2f; }
        body.dark-mode .page-container { background: rgba(30, 30, 30, 0.5); border-color: rgba(255, 255, 255, 0.1); color: #f0f0f0; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { margin: 0; font-size: 1.8rem; }
        .header-actions { display: flex; gap: 1rem; align-items: center; }
        .btn { padding: 0.7rem 1.2rem; border-radius: 6px; text-decoration: none; font-weight: bold; border: none; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 0.5rem; }
        .btn-back, .btn-mode { background: #1e1e2f; color: white; }
        body.dark-mode .btn-back { background: #4a4a5e; }
        body.dark-mode .btn-mode { background: #f0f0f0; color: #1e1e2f; }
        .form-group { margin-bottom: 1.5rem; position: relative; }
        label { font-weight: 600; display: block; margin-bottom: 0.5rem; }
        input[type="text"], input[type="file"], textarea { width: 100%; padding: 0.8rem; border-radius: 6px; border: 1px solid #ccc; font-size: 1rem; background-color: rgba(255, 255, 255, 0.5); box-sizing: border-box; }
        textarea { resize: vertical; min-height: 150px; font-family: 'Segoe UI', sans-serif; }
        body.dark-mode input, body.dark-mode textarea { background-color: rgba(43, 43, 43, 0.5); color: white; border: 1px solid #444; }
        .btn-publish { width: 100%; padding: 1rem; font-size: 1.1rem; font-weight: bold; background-color: #27ae60; color: white; }
        .message { text-align: center; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: bold; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background-color: #f8d7da; color: #721c24; border-color: #f5c6cb; }
        .slug-note { font-size: 0.8rem; color: #555; margin-top: 0.25rem; }
        body.dark-mode .slug-note { color: #bbb; }
    </style>
</head>
<body class="admin-page">
    <div class="page-container">
        <header class="page-header">
            <h2>➕ Add New Blog Post</h2>
            <div class="header-actions">
                <a href="manage-blog.php" class="btn btn-back">⬅ Blog List</a>
                <button class="btn btn-mode" onclick="toggleDarkMode()">🌓 Mode</button>
            </div>
        </header>

        <main>
            <?php if (!empty($message)): ?>
                <p class="message <?= strpos($message, 'Error') !== false ? 'error' : '' ?>"><?= $message ?></p>
            <?php endif; ?>
            
            <form method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Post Title *</label>
                    <input type="text" name="title" id="title" required>
                </div>
                <div class="form-group">
                    <label for="slug">URL Slug (auto-generated)</label>
                    <input type="text" name="slug" id="slug" placeholder="e.g., my-first-blog-post">
                    <div class="slug-note">This is the unique URL for your post.</div>
                </div>
                <div class="form-group">
                    <label for="content">Content *</label>
                    <textarea name="content" id="content" rows="15" required></textarea>
                </div>
                <div class="form-group">
                    <label for="image">Featured Image (optional)</label>
                    <input type="file" name="image" id="image" accept="image/*">
                </div>
                <button type="submit" class="btn btn-publish">Publish Post</button>
            </form>
        </main>
    </div>

    <script>
        function toggleDarkMode() { document.body.classList.toggle('dark-mode'); localStorage.setItem('theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light'); }
        window.onload = () => { if (localStorage.getItem('theme') === 'dark') { document.body.classList.add('dark-mode'); } };
        
        const titleInput = document.getElementById('title');
        const slugInput = document.getElementById('slug');
        if (titleInput && slugInput) {
            titleInput.addEventListener('input', function() {
                slugInput.value = this.value.toLowerCase().trim().replace(/\s+/g, '-').replace(/[^\w\-]+/g, '').replace(/\-\-+/g, '-');
            });
        }
    </script>
</body>
</html>