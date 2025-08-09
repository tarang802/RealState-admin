<?php
session_start();
// Create a secret, random token for this page load
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

$result = $conn->query("SELECT * FROM blog_posts ORDER BY created_at DESC");
$posts = [];
if ($result) {
    while($row = $result->fetch_assoc()) {
        $posts[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Blog Posts - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #e8f0ff, #fde7f9); transition: background 0.3s ease; padding: 1rem; box-sizing: border-box; min-height:100vh; }
        body.dark-mode { background: linear-gradient(135deg, #0f0f0f, #2e1a2b); }
        
        .page-container { 
            max-width: 1100px; 
            margin: auto; 
            padding: 1.5rem; 
            border-radius: 16px; 
            background: #ffffff;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1); 
            color: #1e1e2f; 
        }
        body.dark-mode .page-container { background: #1e1e2f; color: #f0f0f0; }

        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h2 { margin: 0; font-size: 1.8rem; }
        .header-actions { display: flex; gap: 1rem; align-items: center; }
        .btn { padding: 0.7rem 1.2rem; border-radius: 6px; text-decoration: none; font-weight: bold; border: none; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 0.5rem; }
        .btn-add { background-color: #27ae60; color: white; }
        
        .btn-back, .btn-mode { 
            background: #1e1e2f;
            color: white; 
        }
        .btn-back:hover, .btn-mode:hover {
            background: #333;
        }
        body.dark-mode .btn-back { background: #4a4a5e; }
        body.dark-mode .btn-mode { background: #f0f0f0; color: #1e1e2f; }
        
        .blog-table { width: 100%; border-collapse: collapse; }
        .blog-table th, .blog-table td { padding: 1rem; text-align: left; border-bottom: 1px solid #e0e0e0; }
        body.dark-mode .blog-table th, body.dark-mode .blog-table td { border-bottom-color: #444; }
        .blog-table thead { font-size: 0.9rem; text-transform: uppercase; color: #555; }
        body.dark-mode .blog-table thead { color: #bbb; }
        .blog-table img { height: 40px; width: 70px; object-fit: cover; border-radius: 4px; }
        .actions-cell { text-align: right !important; }
        .actions-menu-container { position: relative; display: inline-block; }
        .actions-button { background: #f0f0f0; border: none; font-size: 1.2rem; font-weight: bold; cursor: pointer; border-radius: 50%; width: 35px; height: 35px; line-height: 35px; padding: 0; }
        body.dark-mode .actions-button { background: #444; color: #fff; }
        .actions-dropdown { display: none; position: absolute; right: 0; top: 40px; background: white; border-radius: 8px; box-shadow: 0 5px 20px rgba(0,0,0,0.2); z-index: 10; min-width: 150px; overflow: hidden; padding: 0.5rem 0; }
        body.dark-mode .actions-dropdown { background: #2c3e50; }
        .actions-dropdown.show-menu { display: block; }
        .actions-dropdown a, .actions-dropdown button { display: flex; align-items: center; gap: 0.8rem; padding: 0.8rem 1rem; text-decoration: none; color: #333; transition: background-color 0.2s; background: none; border: none; width: 100%; text-align: left; font-size: inherit; font-family: inherit; cursor: pointer; }
        body.dark-mode .actions-dropdown a, body.dark-mode .actions-dropdown button { color: #f0f0f0; }
        .actions-dropdown a:hover, .actions-dropdown button:hover { background-color: #f5f5f5; }
        body.dark-mode .actions-dropdown a:hover, body.dark-mode .actions-dropdown button:hover { background-color: #34495e; }
        .actions-dropdown .delete-action { color: #e74c3c; }

        @media (max-width: 768px) {
            body { padding: 0.5rem; }
            .page-container { padding: 1rem; }
            .page-header { flex-direction: column; align-items: flex-start; gap: 1rem; }
            .header-actions { width: 100%; flex-direction: column; align-items: stretch; }
            .header-actions .btn { justify-content: center; }
            .blog-table { display: block; width: 100%; }
            .blog-table thead { display: none; }
            .blog-table tr { border-bottom: 1px solid #ddd; margin-bottom: 1rem; padding-bottom: 1rem; }
            body.dark-mode .blog-table tr { border-bottom-color: #444; }
            .blog-table td { display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0; text-align: right !important; border-bottom: none; }
            .blog-table td::before { content: attr(data-label); font-weight: bold; text-align: left; padding-right: 1rem; }
            .actions-cell { justify-content: flex-end !important; }
        }
    </style>
</head>
<body class="admin-page">
    <div class="page-container">
        <header class="page-header">
            <h2>📝 Manage Blog Posts</h2>
            <div class="header-actions">
                <a href="add-blog.php" class="btn btn-add">➕ Add New Post</a>
                <a href="dashboard.php" class="btn btn-back">⬅ Back</a>
                <button class="btn btn-mode" onclick="toggleDarkMode()">🌓 Mode</button>
            </div>
        </header>

        <main>
            <table class="blog-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Title</th>
                        <th>Slug</th>
                        <th>Date</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($posts)): ?>
                        <?php foreach($posts as $post): ?>
                            <tr>
                                <td data-label="Image">
                                    <?php if (!empty($post['image'])): ?>
                                        <img src="uploads/<?= htmlspecialchars($post['image']) ?>" alt="Post image">
                                    <?php else: ?>
                                        <span>No Image</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Title"><?= htmlspecialchars($post['title']) ?></td>
                                <td data-label="Slug">/<?= htmlspecialchars($post['slug']) ?></td>
                                <td data-label="Date"><?= date("M d, Y", strtotime($post['created_at'])) ?></td>
                                <td data-label="Actions" class="actions-cell">
                                    <div class="actions-menu-container">
                                        <button class="actions-button" onclick="toggleMenu(event)">•••</button>
                                        <div class="actions-dropdown">
                                            <a href="edit-blog.php?id=<?= $post['id'] ?>">✏️ Edit</a>
                                            <form action="delete-blog.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this post?');">
                                                <input type="hidden" name="id" value="<?= $post['id'] ?>">
                                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                                <button type="submit" class="delete-action">🗑️ Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align:center; padding: 2rem;">No blog posts found. <a href="add-blog.php">Add one now</a>.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </main>
    </div>

    <script>
      function toggleDarkMode() { document.body.classList.toggle('dark-mode'); localStorage.setItem('theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light'); }
      window.onload = () => { if (localStorage.getItem('theme') === 'dark') { document.body.classList.add('dark-mode'); } };
      
      function toggleMenu(event) {
          event.stopPropagation();
          let dropdown = event.target.nextElementSibling;
          // Close all other open dropdowns first
          document.querySelectorAll('.actions-dropdown.show-menu').forEach(d => {
              if (d !== dropdown) d.classList.remove('show-menu');
          });
          dropdown.classList.toggle('show-menu');
      }
      // Close dropdowns if clicking anywhere else on the page
      window.onclick = function(event) {
          if (!event.target.matches('.actions-button')) {
              document.querySelectorAll('.actions-dropdown.show-menu').forEach(d => {
                  d.classList.remove('show-menu');
              });
          }
      }
    </script>
</body>
</html>