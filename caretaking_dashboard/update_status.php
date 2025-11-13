<?php
// update_status.php
header('Content-Type: application/json');

// 🚨 KUMPIRMAHIN ang mga detalye 🚨
$servername = "localhost";
$username = "root";       
$password = "";           
$dbname = "rrmsp_db";     // DAPAT TAMA ITO!

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Connection failed: " . $conn->connect_error]);
    exit();
}

// Tandaan: Ang POST data ay gumagamit pa rin ng 'taskId' at 'newStatus' mula sa JS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['taskId']) && isset($_POST['newStatus'])) {
    
    $taskId = (int)$_POST['taskId'];
    $newStatus = $conn->real_escape_string($_POST['newStatus']);
    
    // BINAGO DITO: UPDATED COLUMN NAME TO 'status' (lowercase)
    $sql = "UPDATE dailycaretaking SET status = ? WHERE DailyRecordID = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "SQL Prepare failed: " . $conn->error]);
        $conn->close();
        exit();
    }
    
    // Ang 's' ay string (status), 'i' ay integer (DailyRecordID)
    $stmt->bind_param("si", $newStatus, $taskId);
    
    if ($stmt->execute()) {
        http_response_code(200); 
        echo json_encode(["success" => true, "message" => "Status updated successfully."]);
    } else {
        http_response_code(500); 
        echo json_encode(["success" => false, "message" => "Error executing query: " . $stmt->error]);
    }

    $stmt->close();
} else {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid request parameters."]);
}

$conn->close();
?>