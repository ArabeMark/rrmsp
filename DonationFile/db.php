<?php
// Database connection file (db.php)

// Connection settings
$servername = "localhost";  // usually localhost
$username   = "root";       // default XAMPP username
$password   = "";           // leave blank if no password
$database   = "rrmsp_db";   // 👉 change this if your database has a different name

// Create connection
$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optional: You can echo this to test
// echo "Database connected successfully!";
?>
