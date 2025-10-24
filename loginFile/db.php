<?php

$servername = "localhost";
$db_username = "root";
$db_password = "";
$dbname = "rrmsp_db";

// Attempt to create connection
$conn = @new mysqli($servername, $db_username, $db_password, $dbname);

// Check connection and handle errors
if ($conn->connect_error) {
    // If the connection fails, use die() to output the specific MySQL error 
    // to help diagnose issues like "Access denied" or "Unknown database".
    die("❌ MySQL Connection Failed: (" . $conn->connect_errno . ") " . $conn->connect_error);
}

// CRITICAL FIX: You MUST return the connection object for 'require' to work correctly.
return $conn;
?>
