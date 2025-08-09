<?php
// Local XAMPP Database Connection
$db_host = 'localhost';
$db_user = 'root';      // default XAMPP username
$db_pass = '';          // default XAMPP password is empty
$db_name = 'tarang_db'; // the database name you created in phpMyAdmin

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
