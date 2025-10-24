<?php

// Check if the token is present in the URL
if (!isset($_GET["token"])) {
    die("Token missing from URL");
}

$token = $_GET["token"];
$token_hash = hash("sha256", $token);

// Connect to database
$mysqli = require __DIR__ . "/db.php";

// Query to find the user by the token hash
$sql = "SELECT * FROM user_access_db WHERE reset_token_hash = ?";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $token_hash);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Check if token exists
if (!$user) {
    die("Token not found");
}

// Check if token has expired
if (strtotime($user["reset_token_expires_at"]) <= time()) {
    die("Token has expired");
}

// Display error messages if redirected from process-reset-password.php
$reset_error = $_GET['error'] ?? null;
// Removed $reset_success since the final redirect is to login.php

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link href="https://cdn.lineicons.com/4.0/lineicons.css" rel="stylesheet" />
    <link rel="stylesheet" href="login.css">
    <style>
        .reset-left form {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 1px 45px 12px 45px;
        }
        
        .reset-left .input-field-reset {
            width: 80%;
            margin-bottom: 12px; 
            margin-top: 0;
        }

        .reset-left > p:first-of-type { 
            margin-bottom: 10px !important; 
        }

        .reset-btn {
            margin-top: 20px; 
            margin-bottom: 25px;
        }
        .reset-left .input-field-reset input {
            height: 80%
        }
        
        .reset-title-reset {
            margin-top: 30px; 
            margin-bottom: 50px; 
        }

        .reset-left p:last-child {
            margin-top: 0px !important;
            margin-bottom: 40px; 
        }
    </style>
</head>
<body>

    <div class="reset-container">
        <div class="reset-left">
            <h1 class="reset-title-reset">New Password</h1>

            <?php if ($reset_error): ?>
                <p style="color: red; margin-bottom: 15px; text-align: center; font-size: 14px;"><?= htmlspecialchars($reset_error) ?></p>
            <?php endif; ?>

            <form method="post" action="process-reset-password.php">

                <input type="hidden" name="token" value="<?= htmlspecialchars ($token)?>">

                <div class="input-field-reset">
                    <i class="lni lni-lock-alt"></i>
                    <input type="password" id="reset-password" name="password" placeholder="New Password" required>
                    <i class="lni lni-eye-alt toggle-password" data-target="reset-password"></i> 
                </div>
                
                <div class="input-field-reset">
                    <i class="lni lni-lock-alt"></i>
                    <input type="password" id="confirm-reset-password" name="password_confirmation" placeholder="Repeat Password" required>
                    <i class="lni lni-eye-alt toggle-password" data-target="confirm-reset-password"></i>
                </div>

                <button type="submit" class="reset-btn">Reset Password</button>
            </form>
            <p style="margin-top: 15px;"><a href="login.php">Back to Login</a></p>
        </div>
        <div class="reset-right">
            <img src="../img/bg.jpg" alt="Pet paw in hand">
        </div>
    </div>
    
<script src="script.js"></script>
</body>
</html>