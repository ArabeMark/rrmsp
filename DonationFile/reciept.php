<?php
session_start();

// Check if donation data exists
if (!isset($_SESSION['donation'])) {
    // Redirect to donation form if session is missing
    header("Location: donation.php");
    exit();
}

$donation = $_SESSION['donation'];

// Safely extract variables with fallbacks
$fname = htmlspecialchars($donation['fname'] ?? '');
$lname = htmlspecialchars($donation['lname'] ?? '');
$expenses = htmlspecialchars($donation['expenses'] ?? '');
$mobile = htmlspecialchars($donation['mobile'] ?? '');
$amount = htmlspecialchars($donation['amount'] ?? 0);
$date = htmlspecialchars(date("F d, Y h:i A"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Donation Receipt</title>
  <style>
    body {
      font-family: "Courier New", monospace;
      background: #f3f0eb;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
    }
    .receipt {
      background: white;
      width: 350px;
      padding: 20px;
      border: 1px solid #ddd;
      box-shadow: 0px 2px 6px rgba(0,0,0,0.15);
      border-radius: 8px;
    }
    .receipt-header {
      text-align: center;
      border-bottom: 1px dashed #999;
      margin-bottom: 10px;
      padding-bottom: 10px;
    }
    .receipt-header img {
      width: 60px;
      height: 60px;
      border-radius: 50%;
      object-fit: cover;
      margin-bottom: 5px;
    }
    .receipt-header h2 {
      margin: 0;
      font-size: 20px;
    }
    .receipt-body p {
      margin: 4px 0;
      font-size: 14px;
    }
    .amount {
      font-size: 18px;
      font-weight: bold;
      text-align: right;
      margin-top: 10px;
      border-top: 1px dashed #999;
      padding-top: 5px;
    }
    .receipt-footer {
      text-align: center;
      font-size: 12px;
      color: #555;
      margin-top: 15px;
      border-top: 1px dashed #999;
      padding-top: 5px;
    }
    .btn-container {
      text-align: center;
      margin-top: 15px;
    }
    .btn {
      display: inline-block;
      margin: 5px;
      background: #4CAF50;
      color: white;
      border: none;
      padding: 8px 15px;
      cursor: pointer;
      border-radius: 5px;
      text-decoration: none;
    }
    .btn:hover {
      background: #45a049;
    }
    .btn-back {
      background: #007BFF;
    }
    .btn-back:hover {
      background: #0056b3;
    }
  </style>
</head>
<body>
  <div class="receipt" id="receipt">
    <div class="receipt-header">
      <!-- Replace 🐾 with your logo -->
      <img src="../img/logo.jpeg" alt="Animal Shelter Logo">
      <h2>Animal Shelter</h2>
      <p>Official Donation Receipt</p>
    </div>

    <div class="receipt-body">
      <p><b>Donor:</b> <?= $fname ?> <?= $lname ?></p>
      <p><b>Expenses:</b> <?= $expenses ?></p>
      <p><b>Mobile:</b> <?= $mobile ?></p>
      <p><b>Date:</b> <?= $date ?></p>
      <p class="amount">₱<?= number_format((float)$amount, 2) ?></p>
    </div>

    <div class="receipt-footer">
      ✅ Thank you for supporting our cause!<br>
      This serves as an official proof of donation.
    </div>

    <div class="btn-container">
      <button class="btn" onclick="window.print()">🖨 Print Receipt</button>
      <a href="donation.php" class="btn btn-back">⬅ Back to Donate</a>
    </div>
  </div>
</body>
</html>
