<?php
include 'db.php';

// Check if it's a POST request
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get data from the form
    $property_id = $_POST['property_id'] ?? 0;
    $property_name = $_POST['property_name'] ?? 'Unknown Property';
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';

    // Combine checked configurations into a single string
    $configurations_interested = isset($_POST['configurations']) ? implode(', ', $_POST['configurations']) : '';
    // Check if the home loan box was ticked
    $wants_home_loan = isset($_POST['wants_home_loan']) ? 1 : 0;

    // Simple validation
    if (!empty($name) && !empty($phone) && !empty($email) && !empty($property_id)) {
        $stmt = $conn->prepare("INSERT INTO inquiries (property_id, property_name, name, phone, email, configurations_interested, wants_home_loan) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssssi", $property_id, $property_name, $name, $phone, $email, $configurations_interested, $wants_home_loan);

        if ($stmt->execute()) {
            echo "Thank you! We have received your inquiry and will get back to you shortly.";
        } else {
            echo "Error: Could not save your inquiry. Please try again.";
        }
        $stmt->close();
    } else {
        echo "Please fill out all required fields.";
    }
    $conn->close();
} else {
    // Not a POST request
    echo "Invalid request method.";
}
?>