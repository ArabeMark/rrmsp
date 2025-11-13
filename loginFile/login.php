<?php
include "db.php";
session_start();

// ✅ Database connection check
if (!isset($conn) || $conn === null) {
    die("Database connection error.");
}

// ✅ Initialize variables
$registration_errors = [];
$login_error = null;
$show_register_panel = false;

// Form data retainers
$reg_username = "";
$reg_email = "";
$reg_password = "";
$reg_confirm_password = "";
$login_email = "";

// ✅ Retrieve registration errors and retained input
if (isset($_SESSION['registration_errors'])) {
    $registration_errors = $_SESSION['registration_errors'];
    unset($_SESSION['registration_errors']);

    if (isset($_SESSION['reg_username'])) {
        $reg_username = $_SESSION['reg_username'];
        unset($_SESSION['reg_username']);
    }
    if (isset($_SESSION['reg_email'])) {
        $reg_email = $_SESSION['reg_email'];
        unset($_SESSION['reg_email']);
    }
    if (isset($_SESSION['reg_password'])) {
        $reg_password = $_SESSION['reg_password'];
        unset($_SESSION['reg_password']);
    }
    if (isset($_SESSION['reg_confirm_password'])) {
        $reg_confirm_password = $_SESSION['reg_confirm_password'];
        unset($_SESSION['reg_confirm_password']);
    }
}

// ✅ Determine which panel to show
if (isset($_SESSION['show_register_panel'])) {
    $show_register_panel = $_SESSION['show_register_panel'];
    unset($_SESSION['show_register_panel']);
}

// ✅ Retrieve login errors
if (isset($_SESSION['login_error'])) {
    $login_error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);

    if (isset($_SESSION['login_email'])) {
        $login_email = $_SESSION['login_email'];
        unset($_SESSION['login_email']);
    }
}

// ===========================================
// ✅ NEW: Handle Guest access
// ===========================================
if (isset($_GET['guest']) && $_GET['guest'] == 'true') {
    // Clear all previous session data EXCEPT the current guest state (if you want to keep it)
    // Pero since gusto nila ng FULL ACCESS, ibig sabihin gusto na nilang MAG-REGISTER/MAG-LOGIN.
    // Kaya dapat i-clear na natin ang guest mode.
    
    // Set a flag to FORCE the registration panel open
    $_SESSION['show_register_panel'] = true;
    
    // Optionally set a message for the user
    $_SESSION['login_error'] = "To get full access, you must first register for an account.";

    // Redirect pabalik sa login.php (pero dahil may 'show_register_panel' flag, 
    // magre-render siya sa Registration panel)
    header("Location: ../HomeFile/Homepage.php");
    exit();
}
// ===========================================

// ✅ Handle login submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST["register"])) {
    // Clear guest session if a login attempt is made
    if (isset($_SESSION['is_guest'])) {
        unset($_SESSION['is_guest']);
    }

    $email = isset($_POST["email"]) ? trim($_POST["email"]) : null;
    $password = isset($_POST["password"]) ? $_POST["password"] : null;

    $temp_login_error = null;

    if (empty($email) || empty($password)) {
        $temp_login_error = "Please fill in both email and password.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM user_access_db WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $temp_login_error = "No account found with this email. Please register first!";
        } else {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user["password"])) {
                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["role"] = $user["role"];
                $_SESSION["email"] = $user["email"];

                $update = $conn->prepare("UPDATE user_access_db SET time_login = NOW() WHERE user_id = ?");
                $update->bind_param("i", $user["user_id"]);
                $update->execute();
                $update->close();

                header("Location: ../HomeFile/Homepage.php"); 
                exit();
            } else {
                $temp_login_error = "Wrong password. Please try again.";
            }
        }
        $stmt->close();
    }

    if ($temp_login_error) {
        $_SESSION['login_error'] = $temp_login_error;
        $_SESSION['login_email'] = $email;
        header("Location: login.php");
        exit;
    }
}
?> 

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login & Registration</title>
    <link href="https://cdn.lineicons.com/4.0/lineicons.css" rel="stylesheet" /> 
    <link rel="stylesheet" href="login.css">
</head>
<body>

<div class="navbar">
    <img class="logo" src="../img/logo.jpeg" alt="Logo">
    <div class="nav-links">
        <a href="../HomeFile/Homepage.php"><span class="home_span">Home</span></a>
        <a href="../OurMissionFile/OurMission.php">Our mission</a>
        <a href="../AdoptFile/Adopt.php">Adopt</a>
        <a href="../RehomeFile/Rehome.php">Rehome</a>
            <select class="How_to_help_selector" onchange="navigateToPage(this.value)">
              <option value="">How to help</option>
              <option value="../DonationFile/donation.php">Donation</option>
              <option value="../AdminFile/volunteer.php">Volunteer</option>
            </select>
        <a href="#">Contact</a>
    </div>
    <div class="login-btn">
        <button class="btn_login">
            <a href="../loginFile/login.php">Log In</a>
        </button>
    </div>
</div>

<div class="container <?php echo $show_register_panel ? 'right-panel-active' : ''; ?>" id="container">

    <div class="form-container register-container">
        <form action="register.php" method="POST">
            <h1>Register</h1>
            
            <div class="input-field">
                <i class="lni lni-user"></i> 
                <input type="text" name="username" placeholder="Name" value="<?php echo htmlspecialchars($reg_username); ?>" required>
            </div>
            
            <div class="input-field">
                <i class="lni lni-envelope"></i>
                <input type="email" name="email" placeholder="Email" value="<?php echo htmlspecialchars($reg_email); ?>" required>
            </div>
             <?php 
            if (in_array("Email already exists.", $registration_errors)): ?>
                <p style="color: red; font-size: 10px; margin: -15px 0 0px 0; text-align: left; width: 100%; padding-left: 10px;">
                    Email already exists.
                </p>
            <?php endif; ?>

            <div class="input-field">
                <i class="lni lni-lock-alt"></i>
                <input type="password" name="password" placeholder="Password" value="<?php echo htmlspecialchars($reg_password); ?>" id="register-password" required>
            </div>
            <?php 
            if (in_array("Password must be at least 8 characters long.", $registration_errors)): ?>
                <p style="color: red; font-size: 10px; margin: -15px 0 0px 0; text-align: left; width: 100%; padding-left: 15px;">
                    Password must be at least 8 characters long.
                </p>
            <?php endif; ?>

            <div class="input-field">
                <i class="lni lni-lock-alt"></i>
                <input type="password" name="confirm_password" placeholder="Confirm Password" value="<?php echo htmlspecialchars($reg_confirm_password); ?>" id="confirm-password" required>
            </div>
            <?php 
            if (in_array("Passwords do not match!", $registration_errors)): ?>
                <p style="color: red; font-size: 10px; margin: -15px 0 0px 0; text-align: left; width: 100%; padding-left: 10px;">
                    Passwords do not match!
                </p>
            <?php endif; ?>
            <button type="submit" name="register">Register</button>
            
            </form>
    </div>

    <div class="form-container login-container">
        <form action="login.php" method="POST">
            <h1>Sign In</h1>
            
            <?php if (!empty($login_error)): ?>
                <div style="color: red; margin-bottom: 15px; text-align: center; width: 100%; padding: 0 20px;">
                    <p style="font-size: 12px; margin: 5px 0;"><?php echo htmlspecialchars($login_error); ?></p>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['login_success'])): ?>
                <div style="color: green; margin-bottom: 15px; text-align: center; width: 100%; padding: 0 20px;">
                    <p style="font-size: 12px; margin: 5px 0;">
                        <?php 
                            echo htmlspecialchars($_SESSION['login_success']); 
                            unset($_SESSION['login_success']); 
                        ?>
                    </p>
                </div>
            <?php endif; ?>


            <div class="input-field">
                <i class="lni lni-envelope"></i>
                <input type="email" name="email" placeholder="Email" value="<?php echo htmlspecialchars($login_email); ?>" required>
            </div>
            <div class="input-field">
                <i class="lni lni-lock-alt"></i>
                <input type="password" name="password" placeholder="Password" id="login-password" required>
            </div>
            
            <div class="content">
                <div class="checkbox">
                    <input type="checkbox" name="remember" id="checkbox">
                    <label for="checkbox">Remember me</label>
                </div>
                <div class="pass-link">
                    <a href="recovery.php">Recovery Password</a>
                </div>
            </div>
            
            <button type="submit">Login</button>

                <div class="pass-guest">
                    <a href="login.php?guest=true">
                    Continue as Guest
                    </a>
                </div>
            </form>
    </div>

    <div class="overlay-container">
        <div class="overlay">
            <div class="overlay-panel overlay-left">
                <h1>Hello, friends!</h1>
                <p>If you have an account, login here and have fun.</p>
                <button class="ghost" id="login">Login <i class="lni lni-arrow-left login"></i></button>
            </div>
            <div class="overlay-panel overlay-right">
                <h1>Start your journey now</h1>
                <p>If you don't have an account yet, join us and start your journey.</p>
                <button class="ghost" id="register">Register <i class="lni lni-arrow-right register"></i></button>
            </div>
        </div>
    </div>
</div>

<script src="script.js"></script>
</body>
</html>