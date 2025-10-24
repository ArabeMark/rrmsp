<?php
session_start();

if (!isset($_POST["token"])) {
    die("Token missing from form submission");
}

// 1. Get and hash the token from POST data
$token = $_POST["token"];
$token_hash = hash("sha256", $token);

// 2. Get and validate new passwords
$password = $_POST["password"] ?? '';
$password_confirmation = $_POST["password_confirmation"] ?? '';

// Basic password validation
if (strlen($password) < 8) {
    $error_msg = "Password must be at least 8 characters.";
    header("Location: reset-password.php?token=" . urlencode($token) . "&error=" . urlencode($error_msg));
    exit;
}

if ($password !== $password_confirmation) {
    $error_msg = "Passwords do not match.";
    header("Location: reset-password.php?token=" . urlencode($token) . "&error=" . urlencode($error_msg));
    exit;
}

// Hash the new password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// 3. Connect to database
$mysqli = require __DIR__ . "/db.php";

// 4. Query to find the user by the token hash
$sql = "SELECT * FROM user_access_db WHERE reset_token_hash = ?";

$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    die("Database error: " . $mysqli->error);
}
$stmt->bind_param("s", $token_hash);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    die("Token not found or is invalid.");
}

// 5. Check token expiration again
if (strtotime($user["reset_token_expires_at"]) <= time()) {
    die("Token has expired. Please request a new password reset link.");
}

// 6. Update the user's password and clear the reset token fields
$update_sql = "UPDATE user_access_db
               SET password = ?,
                   reset_token_hash = NULL,
                   reset_token_expires_at = NULL
               WHERE user_id = ?";

$update_stmt = $mysqli->prepare($update_sql);
if (!$update_stmt) {
    die("Database update error: " . $mysqli->error);
}

$update_stmt->bind_param("si", $password_hash, $user["user_id"]);

if ($update_stmt->execute()) {
    // 7. SUCCESS: Set session message and redirect to login.php
    $_SESSION['login_success'] = "Your password has been successfully reset. Please log in with your new password.";
    header("Location: login.php");
    exit;
} else {
    // Handle update error
    $error_msg = "Failed to update password. Please try again.";
    header("Location: reset-password.php?token=" . urlencode($token) . "&error=" . urlencode($error_msg));
    exit;
}

$update_stmt->close();

?>