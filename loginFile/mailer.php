<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . "/../vendor/autoload.php"; // fixed path

$mail = new PHPMailer(true);

$mail->isSMTP();
$mail->SMTPAuth = true;

//$mail->SMTPDebug = SMTP::DEBUG_SERVER;

$mail->Host = "smtp.gmail.com";
$mail->SMTPAuth = true;
$mail->Username = "supremofurbabies00@gmail.com";        // your Gmail address
$mail->Password = "uwkt wizs jjry gfpn";           // Gmail App Password
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port = 587;

$mail->isHTML(true);

return $mail;
