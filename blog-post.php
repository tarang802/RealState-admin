<?php
include 'db.php';

if (!isset($_GET['slug'])) {
    echo "Blog post not found.";
    exit();
}

$slug = $_GET['slug'];
$stmt = $conn->prepare("SELECT * FROM blog_posts WHERE slug = ?");
$stmt->bind_param("s", $slug);
$stmt->execute();
$result = $stmt->get_result();
$post = $result->fetch_assoc();

if (!$post) {
    echo "Post not found.";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($post['title']) ?> - REALSTATE</title>
    <link rel="stylesheet" href="style.css?v=1.3">
    <style>
        .blog-post-container {
            max-width: 800px;
            margin: 3rem auto;
            padding: 0 1rem;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        .blog-post-container img {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 12px 12px 0 0;
        }
        .blog-post-content {
            padding: 2rem;
        }
        .blog-post-content h1 {
            margin-top: 0;
            color: #1e1e2f;
        }
        .blog-post-content p {
            line-height: 1.8;
            color: #444;
            font-size: 16px;
        }
        .back-link {
            display: inline-block;
            margin: 2rem 0 0 2rem;
            text-decoration: none;
            color: #e63946;
            font-weight: bold;
        }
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
                <li><a href="properties.php">PROPERTIES</a></li>
                <li><a href="agents.php">OUR AGENTS</a></li>
                <li><a href="blog.php" class="active">BLOG</a></li>
                <li><a href="contact.php">CONTACT</a></li>
            </ul>
        </nav>
    </div>
</header>

<main>
    <div class="blog-post-container">
        <?php if (!empty($post['image'])): ?>
            <img src="uploads/<?= htmlspecialchars($post['image']) ?>" alt="<?= htmlspecialchars($post['title']) ?>">
        <?php endif; ?>
        <div class="blog-post-content">
            <h1><?= htmlspecialchars($post['title']) ?></h1>
            <p><em>Published on <?= date("F j, Y", strtotime($post['created_at'])) ?></em></p>
            <p><?= nl2br($post['content']) ?></p>
        </div>
    </div>
    <a href="blog.php" class="back-link">&larr; Back to Blog</a>
</main>

<footer>
    <p>Real Estate Site &copy; 2025 | <a href="login.php" style="color:white;">Admin Login</a></p>
</footer>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
