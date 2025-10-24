<?php
// register_process.php - Handles the registration form submission logic

session_start();
include "db.php"; // Load the $conn connection variable

// CRITICAL CHECK FOR DATABASE CONNECTION
if (!isset($conn) || $conn === null) {
    $_SESSION['login_error'] = "A critical system error occurred. Please try again later.";
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['register'])) {
    
    $registration_errors = [];

    // 1. Sanitize and Get Data
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $desired_role = $_POST['desired_role'] ?? 'user'; // NEW: Get the desired role

    // Store input data in session in case of error
    $_SESSION['reg_username'] = $username;
    $_SESSION['reg_email'] = $email;
    $_SESSION['show_register_panel'] = true; // Keep registration panel open on error

    // 2. Validations
    if (empty($username) || empty($email) || empty($password) || empty($confirm)) {
        $registration_errors[] = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $registration_errors[] = "Invalid email address.";
    } elseif ($password !== $confirm) {
        $registration_errors[] = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $registration_errors[] = "Password must be at least 8 characters.";
    }
    
    // Validate desired role
    $valid_roles = ['user', 'volunteer', 'admin'];
    if (!in_array($desired_role, $valid_roles)) {
        $desired_role = 'user'; // Default to 'user' if invalid
    }

    if (empty($registration_errors)) {
        // 3. Check if email exists
        $stmt = $conn->prepare("SELECT user_id FROM user_access_db WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) { $registration_errors[] = "Email address already registered."; }
        $stmt->close();
    }

    if (empty($registration_errors)) {
        // 4. Register the user
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // The current approved role is ALWAYS 'user' on registration.
        $current_role = 'user'; 

        // Insert new user with default 'user' role and their requested 'desired_role'
        $sql = "INSERT INTO user_access_db (username, email, password, role, desired_role) VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssss", $username, $email, $password_hash, $current_role, $desired_role);

        if ($stmt->execute()) {
            // SUCCESS
            unset($_SESSION['reg_username']);
            unset($_SESSION['reg_email']);
            unset($_SESSION['show_register_panel']);
            
            // Set success message
            if ($desired_role === 'user') {
                $_SESSION['login_success'] = "Registration successful! You may now log in.";
            } else {
                $_SESSION['login_success'] = "Registration successful! Your request to become a **".htmlspecialchars($desired_role)."** is **pending admin approval**. Please log in and check back later.";
            }

            header("Location: login.php");
            exit;
        } else {
            $registration_errors[] = "Failed to register user: " . $stmt->error;
        }
        $stmt->close();
    }
    
    // 5. If there are errors, store them in session and redirect back to login.php
    if (!empty($registration_errors)) {
        $_SESSION['registration_errors'] = $registration_errors;
        header("Location: login.php");
        exit;
    }

} else {
    // If accessed without POST data
    header("Location: login.php");
    exit;
}
?>