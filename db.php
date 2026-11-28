<?php
// db.php database connection file using mysqli
require_once __DIR__ . '/config.php';

// Ensure constants match what you defined in config.php (e.g., DB_HOST, DB_USER, DB_PASS, DB_NAME)
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check if the connection succeeded
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

// Set the character set to utf8mb4
$conn->set_charset('utf8mb4');
?>