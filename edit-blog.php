<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

$message = '';
$post_id = $_GET['id'] ?? 0;

if (!$post_id) {
    header("Location: manage-blog.php");
    exit();
}

// Handle form submission for updating the post
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $slug = $_POST['slug'] ?: strtolower(trim(preg_replace('/[^a-z0-9-]+/', '-', $title)));
    $content = $_POST['content'];
    
    // Check if a new image is being uploaded
    if (!empty($_FILES['image']['name'])) {
        // First, delete the old image file if it exists
        $stmt_select = $conn->prepare("SELECT image FROM blog_posts WHERE id = ?");
        $stmt_select->bind_param("i", $post_id);
        $stmt_select->execute();
        $result_img = $stmt_select->get_result();
        if ($row_img = $result_img->fetch_assoc()) {
            if (!empty($row_img['image']) && file_exists('uploads/' . $row_img['image'])) {
                unlink('uploads/' . $row_img['image']);
            }
        }
        $stmt_select->close();
        
        // Now, upload the new image
        $new_image_filename = time() . '_' . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], "uploads/" . $new_image_filename);

        // Prepare UPDATE query that includes the new image filename
        $stmt_update = $conn->prepare("UPDATE blog_posts SET title = ?, slug = ?, content = ?, image = ? WHERE id = ?");
        $stmt_update->bind_param("ssssi", $title, $slug, $content, $new_image_filename, $post_id);
    } else {
        // Prepare UPDATE query that does NOT change the image
        $stmt_update = $conn->prepare("UPDATE blog_posts SET title = ?, slug = ?, content = ? WHERE id = ?");
        $stmt_update->bind_param("sssi", $title, $slug, $content, $post_id);
    }

    if ($stmt_update->execute()) {
        $message = "✅ Blog post updated successfully!";
    } else {
        $message = "❌ Error updating post: " . $stmt_update->error;
    }
    $stmt_update->close();
}

// Fetch the current post details to pre-fill the form
$stmt_fetch = $conn->prepare("SELECT * FROM blog_posts WHERE id = ?");
$stmt_fetch->bind_param("i", $post_id);
$stmt_fetch->execute();
$result = $stmt_fetch->get_result();
$post = $result->fetch_assoc();
$stmt_fetch->close();
$conn->close();

if (!$post) {
    echo "Blog post not found.";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Blog Post - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #e8f0ff, #fde7f9); transition: background 0.3s ease; padding: 2rem; box-sizing: border-box; }
        body.dark-mode { background: linear-gradient(135deg, #0f0f0f, #2e1a2b); }
        .page-container { max-width: 900px; margin: auto; padding: 2.5rem; border-radius: 16px; background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px); box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15); border: 1px solid rgba(255, 255, 255, 0.2); color: #1e1e2f; }
        body.dark-mode .page-container { background: rgba(30, 30, 30, 0.5); border-color: rgba(255, 255, 255, 0.1); color: #f0f0f0; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { margin: 0; font-size: 1.8rem; }
        .header-actions { display: flex; gap: 1rem; align-items: center; }
        .btn { padding: 0.7rem 1.2rem; border-radius: 6px; text-decoration: none; font-weight: bold; border: none; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 0.5rem; }
        .btn-back { background: #6c757d; color: white; }
        .btn-mode { background: #1e1e2f; color: white; }
        body.dark-mode .btn-mode { background: #f0f0f0; color: #1e1e2f; }
        .form-group { margin-bottom: 1.5rem; position: relative; }
        label { font-weight: 600; display: block; margin-bottom: 0.5rem; }
        input[type="text"], input[type="file"], textarea { width: 100%; padding: 0.8rem; border-radius: 6px; border: 1px solid #ccc; font-size: 1rem; background-color: rgba(255, 255, 255, 0.5); box-sizing: border-box; }
        textarea { resize: vertical; min-height: 150px; font-family: 'Segoe UI', sans-serif; }
        body.dark-mode input, body.dark-mode textarea { background-color: rgba(43, 43, 43, 0.5); color: white; border: 1px solid #444; }
        .btn-update { width: 100%; padding: 1rem; font-size: 1.1rem; font-weight: bold; background-color: #27ae60; color: white; }
        .message { text-align: center; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: bold; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .slug-note { font-size: 0.8rem; color: #555; margin-top: 0.25rem; }
        body.dark-mode .slug-note { color: #bbb; }
        .current-image { font-weight: 600; }
        .current-image img { max-width: 200px; border-radius: 6px; margin-top: 0.5rem; display: block; border: 1px solid #ddd; }
        body.dark-mode .current-image img { border-color: #444; }
    </style>
</head>
<body>
    <div class="page-container">
        <header class="page-header">
            <h2>✏️ Edit Blog Post</h2>
            <div class="header-actions">
                <a href="manage-blog.php" class="btn btn-back">⬅ Blog List</a>
                <button class="btn btn-mode" onclick="toggleDarkMode()">🌓 Mode</button>
            </div>
        </header>

        <main>
            <?php if (!empty($message)): ?>
                <p class="message"><?= $message ?></p>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Post Title *</label>
                    <input type="text" name="title" id="title" value="<?= htmlspecialchars($post['title']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="slug">URL Slug</label>
                    <input type="text" name="slug" id="slug" value="<?= htmlspecialchars($post['slug']) ?>" placeholder="e.g., my-first-blog-post">
                    <div class="slug-note">This is the unique URL for your post. It's generated automatically, but you can change it.</div>
                </div>
                <div class="form-group">
                    <label for="content">Content *</label>
                    <textarea name="content" id="content" rows="15" required><?= htmlspecialchars($post['content']) ?></textarea>
                </div>
                <div class="form-group">
                    <label for="image">New Featured Image (optional, will replace the old one)</label>
                    <input type="file" name="image" id="image" accept="image/*">
                     <?php if (!empty($post['image'])): ?>
                        <div class="current-image">
                            <p>Current Image:</p>
                            <img src="uploads/<?= htmlspecialchars($post['image']) ?>" alt="Current featured image">
                        </div>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-update">Update Post</button>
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