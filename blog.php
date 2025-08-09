<?php
include 'db.php';

$sql = "SELECT id, title, slug, content, image, created_at FROM blog_posts ORDER BY created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/favicon.png">
  <meta charset="UTF-8">
  <title>Blog - REALSTATE</title>
  <link rel="stylesheet" href="style.css?v=1.3">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>

  <header class="main-header">
    <div class="header-container">
      <div class="logo">REALSTATE</div>
      <nav class="main-nav">
        <ul>
          <li><a href="index.php">HOME</a></li>
          <li><a href="about.php">ABOUT US</a></li>
          <li><a href="properties.php">PROPERTIES</a></li>
          <li><a href="agents.php">OUR AGENTS</a></li>
          <li><a href="blog.php" class="active">BLOG</a></li>
          <li><a href="contact.php">CONTACT</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <main style="max-width: 1000px; margin: 3rem auto; padding: 0 1rem;">
    <h1 style="text-align:center;">Our Real Estate Blog</h1>

    <?php if ($result && $result->num_rows > 0): ?>
      <div style="display: grid; gap: 2rem; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); margin-top: 2rem;">
        <?php while($row = $result->fetch_assoc()): ?>
          <div style="background:#fff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.08);">
            <?php if (!empty($row['image'])): ?>
              <img src="uploads/<?= htmlspecialchars($row['image']) ?>" alt="<?= htmlspecialchars($row['title']) ?>" style="width:100%; height:180px; object-fit:cover;">
            <?php endif; ?>
            <div style="padding: 1rem;">
              <h3 style="margin: 0 0 0.5rem;"><?= htmlspecialchars($row['title']) ?></h3>
              <p style="font-size: 0.85rem; color: #666;">Published on <?= date("F j, Y", strtotime($row['created_at'])) ?></p>
              <p><?= htmlspecialchars(mb_substr(strip_tags($row['content']), 0, 100)) ?>...</p>
              <a href="blog-post.php?slug=<?= htmlspecialchars($row['slug']) ?>" style="color:#e63946; font-weight:bold;">Read More →</a>
            </div>
          </div>
        <?php endwhile; ?>
      </div>
    <?php else: ?>
      <p style="text-align:center; padding: 2rem;">No blog posts found yet. Please check back soon!</p>
    <?php endif; ?>

  </main>

  <footer>
    <p>Real Estate Site &copy; 2025 | <a href="login.php" style="color:white;">Admin Login</a></p>
  </footer>

</body>
</html>

<?php $conn->close(); ?>
