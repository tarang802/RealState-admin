<?php
session_start();

// 1. Check if the user is an admin and the request is valid
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || 
    empty($_POST['csrf_token']) || 
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    
    die('Invalid request or CSRF validation failed.');
}

include 'db.php'; 

// 2. Get the Property ID from the form submission
$property_id_to_delete = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($property_id_to_delete > 0) {

    // Start a transaction to ensure all operations succeed or none do
    $conn->begin_transaction();

    try {
        // 3. Find all image files associated with this property from the 'property_images' table
        $stmt_select_images = $conn->prepare("SELECT thumbnail_filename FROM property_images WHERE property_id = ?");
        $stmt_select_images->bind_param("i", $property_id_to_delete);
        $stmt_select_images->execute();
        $images_result = $stmt_select_images->get_result();
        $images_to_unlink = $images_result->fetch_all(MYSQLI_ASSOC);
        $stmt_select_images->close();

        // 4. Delete the actual image files from the 'uploads/' folder
        foreach ($images_to_unlink as $img) {
            if (!empty($img['thumbnail_filename'])) {
                $file_path = 'uploads/' . $img['thumbnail_filename'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
        }

        // 5. Delete the image records from the 'property_images' table
        $stmt_delete_images = $conn->prepare("DELETE FROM property_images WHERE property_id = ?");
        $stmt_delete_images->bind_param("i", $property_id_to_delete);
        $stmt_delete_images->execute();
        $stmt_delete_images->close();

        // 6. Finally, delete the main property record from the 'properties' table
        $stmt_delete_property = $conn->prepare("DELETE FROM properties WHERE id = ?");
        $stmt_delete_property->bind_param("i", $property_id_to_delete);
        $stmt_delete_property->execute();
        $stmt_delete_property->close();
        
        // If all went well, commit the changes
        $conn->commit();

    } catch (Exception $e) {
        // If any step fails, roll back all changes
        $conn->rollback();
        // You could log the error here: error_log($e->getMessage());
        die("An error occurred while deleting the property. No changes were made.");
    }
}

$conn->close();

// 7. Redirect back to the manage page
header("Location: manage-properties.php");
exit();
?>