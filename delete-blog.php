<?php
session_start();

// 1. Check if the request is a POST and if the token is valid
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || 
    empty($_POST['csrf_token']) || 
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    
    // If checks fail, block the request
    die('CSRF validation failed. Request blocked.');
}

// 2. Security check: make sure an admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

// 3. Get the blog ID from the POST data
$blog_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($blog_id > 0) {
    // Optional: delete associated image file
    $stmt = $conn->prepare("SELECT image FROM blog_posts WHERE id = ?");
    $stmt->bind_param("i", $blog_id);
    $stmt->execute();
    $stmt->bind_result($image);
    if ($stmt->fetch() && $image && file_exists("uploads/" . $image)) {
        unlink("uploads/" . $image); // Delete image file
    }
    $stmt->close();

    // Delete the blog post from the database
    $delete_stmt = $conn->prepare("DELETE FROM blog_posts WHERE id = ?");
    $delete_stmt->bind_param("i", $blog_id);
    $delete_stmt->execute();
    $delete_stmt->close();
}

$conn->close();

// Redirect back to the blog management page
header("Location: manage-blog.php");
exit();
?>