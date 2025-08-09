<?php
session_start();

// 1. Check if the request is a POST and if the token is valid
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || 
    empty($_POST['csrf_token']) || 
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    
    die('CSRF validation failed. Request blocked.');
}

// 2. Security check: make sure an admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$image_id_to_delete = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($image_id_to_delete > 0) {
    // First, get the filename to delete the file from the server
    $stmt_select = $conn->prepare("SELECT image_filename FROM hero_images WHERE id = ?");
    $stmt_select->bind_param("i", $image_id_to_delete);
    $stmt_select->execute();
    $result = $stmt_select->get_result();
    if ($row = $result->fetch_assoc()) {
        $filename_to_delete = $row['image_filename'];
        if ($filename_to_delete && file_exists('uploads/' . $filename_to_delete)) {
            unlink('uploads/' . $filename_to_delete);
        }
    }
    $stmt_select->close();
    
    // Now, delete the record from the database
    $stmt_delete = $conn->prepare("DELETE FROM hero_images WHERE id = ?");
    $stmt_delete->bind_param("i", $image_id_to_delete);
    $stmt_delete->execute();
    $stmt_delete->close();
}

$conn->close();

// Redirect back to the hero management page
header("Location: manage_hero.php");
exit();

?>