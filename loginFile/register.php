<?php
include "db.php";
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["register"])) {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    $errors = [];

    // Validation checks
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match!";
    }

    // Check if email already exists
    $stmt = $conn->prepare("SELECT * FROM user_access_db WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $errors[] = "Email already exists.";
    }
    $stmt->close();

    // Return to login with error messages if any
    if (!empty($errors)) {
        $_SESSION['registration_errors'] = $errors;
        $_SESSION['reg_username'] = $username;
        $_SESSION['reg_email'] = $email;
        $_SESSION['reg_password'] = $password;
        $_SESSION['reg_confirm_password'] = $confirm_password;
        $_SESSION['show_register_panel'] = true;

        header("Location: login.php");
        exit();
    }

    // Insert new user if no errors
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $role = "standard";

    $stmt = $conn->prepare("INSERT INTO user_access_db (username, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);
    $stmt->execute();

    $_SESSION['login_success'] = "Registration successful! You can now log in.";
    header("Location: login.php");
    exit();
}
?>
