<?php
session_start();
header('Content-Type: application/json');

// Get raw JSON input and decode
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Get the token and the image IDs from the decoded data
$submitted_token = $data['csrf_token'] ?? '';
$image_ids = $data['image_ids'] ?? [];

// Ensure the request is authorized, is a POST request, and the token is valid
if (!isset($_SESSION['admin_id']) || 
    $_SERVER['REQUEST_METHOD'] !== 'POST' || 
    empty($submitted_token) || 
    !hash_equals($_SESSION['csrf_token'], $submitted_token)) {
    
    echo json_encode(['success' => false, 'message' => 'Unauthorized or invalid request.']);
    exit();
}

include 'db.php';

// Validate the input format
if (!is_array($image_ids)) {
    echo json_encode(['success' => false, 'message' => 'Invalid data format']);
    $conn->close();
    exit();
}

// Prepare and execute update queries
$stmt = $conn->prepare("UPDATE hero_images SET display_order = ? WHERE id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'DB preparation failed']);
    $conn->close();
    exit();
}

$conn->begin_transaction();
try {
    foreach ($image_ids as $order => $id) {
        // Basic validation for each ID
        $display_order = (int)$order;
        $image_id = (int)$id;

        if ($image_id > 0) {
            $stmt->bind_param("ii", $display_order, $image_id);
            $stmt->execute();
        }
    }
    $conn->commit();
    $success = true;
} catch (mysqli_sql_exception $exception) {
    $conn->rollback();
    $success = false;
}

$stmt->close();
$conn->close();

// Respond with success or failure
if ($success) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update order in the database.']);
}
?>