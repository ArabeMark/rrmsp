<?php
// --------------------------
// 1. GET EMAIL
// --------------------------
if (!isset($_POST['email']) || empty($_POST['email'])) {
    header("Location: recovery.php?message=missing");
    exit;
}

$email = $_POST['email'];

// --------------------------
// 2. GENERATE TOKEN
// --------------------------
$token = bin2hex(random_bytes(16));
$token_hash = hash("sha256", $token);
$expiry = date("Y-m-d H:i:s", time() + 60 * 30); // 30 mins

// --------------------------
// 3. CONNECT TO DATABASE
// --------------------------
$servername = "localhost";    // usually localhost
$username = "root";           // your DB username
$password = "";               // your DB password
$dbname = "rrmsp_db";         // your DB name

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    header("Location: recovery.php?message=db_error");
    exit;
}

// --------------------------
// 4. UPDATE USER TOKEN
// --------------------------
$sql = "UPDATE user_access_db
        SET reset_token_hash = ?, reset_token_expires_at = ?
        WHERE email = ?";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    header("Location: recovery.php?message=stmt_error");
    exit;
}

$stmt->bind_param("sss", $token_hash, $expiry, $email);
$stmt->execute();

// --------------------------
// 5. SEND EMAIL IF USER EXISTS
// --------------------------
if ($stmt->affected_rows > 0) {
    // Load PHPMailer instance
    $mail = require __DIR__ . "/mailer.php";

    $mail->setFrom("noreply@example.com");
    $mail->addAddress($email);
    $mail->Subject = "Password Reset";
    $mail->isHTML(true);
    $mail->Body = <<<END
Hello,

We received a request to reset your account password.<br>  
If you made this request, please click the link below to reset your password:
<br><br>

Best regards,
<br>
Supremo Furbabies
<br>

<a href="http://localhost/rrmsp/loginFile/reset-password.php?token=$token"
   style="display: inline-block;
          padding: 8px 6px;
          margin: 10px 0;
          font-size: 10px;
          color: #ffffff;
          background-color: #CD8C5F; /* Blue background */
          border-radius: 10px;
          text-decoration: none;
          font-weight: bold;
          border: 1px solid #CD8C5F;">
    RESET PASSWORD
</a>

END;

    try {
        $mail->send();
        header("Location: recovery.php?message=sent");
        exit;
    } catch (Exception $e) {
        header("Location: recovery.php?message=mail_error");
        exit;
    }
} else {
    header("Location: recovery.php?message=not_found");
    exit;
}

// --------------------------
// 6. CLOSE CONNECTION
// --------------------------
$stmt->close();
$conn->close();

