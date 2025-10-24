<?php
$message = '';
if (isset($_GET['message'])) {
    switch ($_GET['message']) {
        case 'sent':
            $message = ' Message sent, please check your inbox.';
            break;
        case 'not_found':
            $message = '❌ No user found with that email.';
            break;
        case 'missing':
            $message = '⚠️ Please enter your email.';
            break;
        case 'db_error':
            $message = '⚠️ Database connection failed.';
            break;
        case 'stmt_error':
            $message = '⚠️ Failed to prepare SQL statement.';
            break;
        case 'mail_error':
            $message = '❌ Message could not be sent. Please try again later.';
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recovery Password</title>
    <link href="https://cdn.lineicons.com/4.0/lineicons.css" rel="stylesheet" />
    <link rel="stylesheet" href="login.css">
</head>
<body>

    <div class="reset-container">
        <div class="reset-left">
            <h1 class="reset-title">Reset Password</h1>

            <?php if (!empty($message)): ?>
                <p style="color: <?php echo (str_contains($message, 'sent')) ? 'green' : 'red'; ?>; 
                          font-weight: bold;">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endif; ?>

            <form action="send-password-reset.php" method="POST">
                <div class="input-field-reset">
                    <i class="lni lni-envelope"></i>
                    <input type="email" name="email" placeholder="Input your email" required>
                </div>
                <button type="submit" class="reset-btn">Send Reset Code</button>
            </form> 
            <p style="margin-top: 15px;"><a href="login.php">Back to Login</a></p>
        </div>
        <div class="reset-right">
            <img src="../img/bg.jpg" alt="Pet paw in hand">
        </div>
    </div>
    
</body>
</html>