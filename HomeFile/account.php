<?php
include "../loginFile/db.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginFile/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$email = $_SESSION['email'];
$successMsg = "";
$errorMsg = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $new_username = trim($_POST['username']);
    $new_email = trim($_POST['email']);
    $new_password = trim($_POST['password']);

    if (empty($new_username) || empty($new_email)) {
        $errorMsg = "Username and Email are required.";
    } else {
        if (!empty($new_password)) {
            $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE user_access_db SET username=?, email=?, password=? WHERE user_id=?");
            $stmt->bind_param("sssi", $new_username, $new_email, $hashedPassword, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE user_access_db SET username=?, email=? WHERE user_id=?");
            $stmt->bind_param("ssi", $new_username, $new_email, $user_id);
        }

        if ($stmt->execute()) {
            $_SESSION['username'] = $new_username;
            $_SESSION['email'] = $new_email;
            $successMsg = "Profile updated successfully!";
        } else {
            $errorMsg = "Error updating profile.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .settings-card {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
            width: 400px;
        }
        h2 { text-align: center; }
        input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 6px;
            border: 1px solid #ddd;
        }
        button {
            width: 100%;
            padding: 10px;
            background: #e06d33;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
        }
        .message { text-align: center; margin-bottom: 10px; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>
    <div class="settings-card">
        <h2>Profile Settings</h2>
        <?php if (!empty($successMsg)) echo "<p class='message success'>$successMsg</p>"; ?>
        <?php if (!empty($errorMsg)) echo "<p class='message error'>$errorMsg</p>"; ?>

        <form method="POST">
            <input type="text" name="username" value="<?= htmlspecialchars($username) ?>" required>
            <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
            <input type="password" name="password" placeholder="New Password (leave blank to keep current)">
            <button type="submit">Save Changes</button>
        </form>

        <a href="../HomeFile/Homepage.php" style="display:block; text-align:center; margin-top:15px;">Back to Home</a>
    </div>
</body>
</html>
