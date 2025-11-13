<?php
session_start();

// ✅ FIXED include path — choose the one that matches your actual db.php location

// --- If db.php is inside rrms\Database folder ---
require_once __DIR__ . '/db.php';


// --- OR if db.php is directly inside htdocs ---
// require_once dirname(__DIR__, 2) . '/db.php';

// ✅ Check database connection
if (!isset($conn) || !$conn) {
    die("Database connection not found. Check include path to db.php.");
}

// ✅ Handle logout
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: ../HomeFile/Homepage.php");
    exit();
}

// ✅ Handle donation form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fname'], $_POST['mobile'], $_POST['amount'], $_POST['expenses'])) {

    
    // --- ✅ Server-Side Validation ---
    
    $mobile_raw = trim($_POST['mobile']);
    $amount = trim($_POST['amount']);
    $validation_error = '';

    // Step 1: Strip spaces from the raw mobile input for server validation and storage
    $mobile = str_replace(' ', '', $mobile_raw); 

    // Validate Mobile Number: Must be exactly 11 digits and numeric
    if (!preg_match("/^\d{11}$/", $mobile)) { // Checks the stripped 11-digit version
        $validation_error = 'Invalid Contact Number. It must be exactly 11 digits in the format 0000 000 0000.';
    }
    
    // Validate Donation Amount: Must be a positive integer (stripping non-digits already handled by client JS)
    $amount_validated = filter_var($amount, FILTER_VALIDATE_INT, array("options" => array("min_range" => 1)));
    
    if ($validation_error === '' && $amount_validated === false) {
        $validation_error = 'Invalid Donation Amount. It must be a whole number greater than 0.';
    }

    if ($validation_error === '') {
        // Validation passed, proceed with temporary session storage
        $fname_raw = trim($_POST['fname']);
        $fname = ucfirst(strtolower($fname_raw)); // Prepare name for storage
        
        $mobile_for_session = $mobile; // Store the stripped 11-digit mobile number
        $amount_for_session = $amount; 
        $expenses = trim($_POST['expenses']);

        // ✅ STORE data in session instead of inserting into DB
        $_SESSION['pending_donation'] = [
            'fname' => $fname,
            'mobile' => $mobile_for_session, // 11 digits
            'amount' => $amount_for_session,
            'expenses' => $expenses,
        ];
        
        // Redirect to qrcode.php to finalize payment
        header("Location: ../DonationFile/qrcode.php");
        exit();
        
    } else {
        // Display validation error
        echo "<script>alert('$validation_error');</script>";
    }
}

// ✅ MODIFIED: Check for user login or guest access
// ===========================================

// Handle logout (clears all session data, including guest status)
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: ../HomeFile/Homepage.php");
    exit();
}

// Check if user is logged in or is a guest
$isLoggedIn = isset($_SESSION['user_id']);
$isGuest = isset($_SESSION['is_guest']) && $_SESSION['is_guest']; 

$isSessionActive = $isLoggedIn || $isGuest; // If a user or a guest session is active

$username = '';
$email = '';
$role = '';

if ($isLoggedIn) {
    $username = htmlspecialchars($_SESSION['username']);
    $email = isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : '';
    $role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
} elseif ($isGuest) {
    // Guest details
    $username = 'Guest User';
    $email = 'guest@reram.com'; // Dummy email for display
    $role = 'guest';
}

// ===========================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Donation Page</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
/* Header Container */
.container {
  height: 70px;
  width: 90%;
  background-color: #fff;
  box-shadow: 0px 0px 10px;
  position: fixed;
  left: 5%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-radius: 0px 0px 5px 5px;
  z-index: 1000;
}

.container_logo {
  padding: 0px 15px;
}

.Logo_img {
  border-radius: 50%;
  height: 60px;
  width: 60px;
  margin-left:30px;
}

nav, ul, li {
  display: flex;
  gap: 0px 20px;
  list-style: none;
  flex-wrap: wrap;
}

a {
  color: #000;
  text-decoration: none;
  cursor: pointer;
  font-size: 15px;
}

a:hover {
  color: #c77a3b;
}

.Donation_span {
  background-color: #CD8C5F;
  padding: 5px 10px;
  border-radius: 3px;
  color: #fff;
  transition: 0.2s ease-in-out;
}

/* Login Button */
.container_login {
  padding: 0px 15px;
}

.Log_span {
  color: #fff;
}

.btn_login {
  padding: 5px 20px;
  border: none;
  background-color: #CD8C5F;
  border-radius: 5px;
  color: #fff;
}

.btn_login:hover {
  background: #a8622f;
}

/* Profile Dropdown */
.profile-menu {
  position: relative;
  display: inline-block;
}

.profile-icon {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  color:#CD8C5F;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 35px;
  margin-right:44px;
}

.dropdown-box {
  display: none;
  position: absolute;
  top: 46px;
  right: 0;
  background: #fff;
  border: 1px solid #ddd;
  border-radius: 8px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.15);
  width: 260px;
  z-index: 2000;
  overflow: hidden;
}

.dropdown-box.active {
  display: block;
}

.dropdown-header {
  padding: 12px;
  border-bottom: 1px solid #eee;
  text-align: left;
}

.dropdown-header strong {
  display: block;
  font-size: 14px;
}

.dropdown-header small {
  font-size: 12px;
  color: #666;
}

.dropdown-box a {
  display: block;
  padding: 12px;
  font-size: 14px;
  text-decoration: none;
  color: #333;
  border-bottom: 1px solid #eee;
}

.dropdown-box a span {
  display: block;
  font-size: 12px;
  color: #777;
  margin-top: 4px;
}

.dropdown-box a:hover {
  background: #f9f6f0;
}

.dropdown-box .logout {
  display: block;
  width: 100%;
  text-align: center;
  padding: 12px;
  border: none;
  background: none;
  font-size: 14px;
  font-weight: bold;
  color: #e06d33;
  cursor: pointer;
}

.dropdown-box .logout:hover {
  background: #f9f6f0;
}

/* Logout Popup */
/* Popup Overlay for Logout Confirmation */
    .popup-overlay {
      display: none;
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0,0,0,0.5);
      justify-content: center;
      align-items: center;
      z-index: 1000;
    }

    .popup {
      background: #fff;
      padding: 20px;
      border-radius: 8px;
      text-align: center;
      width: 320px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }

    .popup h3 {
      margin: 0 0 12px;
      font-size: 16px;
      font-weight: normal;
      color: #333;
    }

    .popup button {
      margin: 8px;
      padding: 8px 16px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-weight: normal;
    }

    .popup .confirm {
     background: #cd8c5f;
        border: none;
        color: white;
        padding: 8px 24px;
        border-radius: 5px;
        cursor: pointer;   
    }

    .popup .cancel {
       background: #ccc;
        border: none;
        padding: 8px 14px;
        border-radius: 5px;
        cursor: pointer;
    }
    

/* Main Page Content */
html, body {
  height: 100%;
  overflow: hidden;
  margin: 0;
  font-family: "Segoe UI", Tahoma, sans-serif;
  background-color: #f3f0eb;
}

.container_images {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 40px;
  height: calc(100% - 60px);
  padding: 20px;
  box-sizing: border-box;
  margin-top: 80px;
}

.left-images {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  grid-gap: 50px;
  margin-left: 10px;
}

.left-images img {
  object-fit: cover;
  border-radius: 12px;
}

.dog-image-1 { margin-top: 70px; width: 220px; height: 170px; }
.cat-image-1 { width: 230px; height: 220px; }
.cat-image-2 { margin-top: 20px; width: 220px; height: 170px; }
.dog-image-2 { width: 230px; height: 230px; }

.donation-box {
  background-color: #cd8c5f;
  margin-left: 50px;
  padding: 30px 35px;
  border-radius: 15px;
  width: 460px;
  text-align: left;
  box-shadow: 0px 4px 12px rgba(255, 255, 255, 0.1);
}

.donation-box h2 {
  margin: 0 0 15px;
  font-size: 26px;
  color: #ffffff;
  text-align: center;
}

.donation-box p {
  font-size: 14px;
  margin-bottom: 25px;
  line-height: 1.5;
  text-align: center;
  color: #ffffff;
}

.form-group {
  margin-bottom: 18px;
  margin-right: 30px;
}

.form-group label {
  display: block;
  font-weight: 600;
  margin-bottom: 6px;
  font-size: 14px;
  color: #ffffff;
}

.form-group input {
  width: 100%;
  padding: 12px;
  border-radius: 6px;
  border: 1px solid #ccc;
  font-size: 15px;
}

.donate-btn {
  width: auto;
  background-color: #ffffff;
  color: #cd8c5f;
  border: 1px solid #cd8c5f;
  padding: 10px 25px;
  border-radius: 20px;
  cursor: pointer;
  font-weight: bold;
  font-size: 14px;
  transition: 0.3s;
  margin: 0 auto;
  display: block;
}

.donate-btn:hover {
  background-color: #f3f0eb;
}
  </style>
</head>
<body>
  <header>
    <div class="container">
      <div class="container_logo">
        <img class="Logo_img" src="../img/logo.jpeg" alt="Supremo ForBabies logo">
      </div>

      <nav>
        <ul>
          <li><a href="../HomeFile/Homepage.php">Home</a></li>
          <li><a href="../OurMissionFile/OurMission.php">Our Mission</a></li>
          <li><a href="../AdoptFile/Adopt.php">Adopt</a></li>
          <li><a href="../RehomeFile/Rehome.php">Rehome</a></li>
          <li>
              <select class="Donation_span" id="helpSelect">
                <option value="">How to help</option>
                <option value="../DonationFile/donation.php">Donation</option>
                <option value="../AdminFile/volunteer.php">Volunteer</option>
              </select>
          </li>
          <li><a href="../contact/contact.php">Contact</a></li>
        </ul>
      </nav>

      <?php if ($isSessionActive): ?>
        <div class="profile-menu">
          <div class="profile-icon" id="profileIcon"><i class="fa-solid fa-user-circle"></i></div>
          <div class="dropdown-box" id="dropdownBox">
            <div class="dropdown-header">
              <strong><?= $username ?></strong>
              <small><?= $expenses ?></small>
            </div>
             <?php if ($role === 'admin'): ?>
                <a href="../AdminFile/admin.php">View Dashboard<span>Go to Admin control panel</span></a>
            <?php elseif ($role === 'volunteer'): ?>
                <a href="../volunteer-dashboard/volunteer-dashboard.php">View Dashboard<span>Go to Volunteer control panel</span></a>
            <?php elseif ($role === 'caretaker'): ?>
                <a href="../caretaking_dashboard/main.php">View Dashboard<span>Go to Caretaker control panel</span></a>
            <?php elseif ($isGuest): ?>
                <a href="../loginFile/login.php">Full Access<span>Log in to access all features</span></a>
            <?php else: ?>
                <a href="../HomeFile/profile.php">View Profile<span>See your public profile</span></a>
            <?php endif; ?>
            
                <?php if (!$isGuest): ?>
                    <button type="submit" name="logout" class="logout" id="logoutBtn">Log out</button>
                <?php else: ?>
                    <button type="submit" name="logout" class="logout" id="logoutBtn" style="color: none;">Exit Guest Mode</button>
                <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="container_login">
          <button class="btn_login"><a href="../loginFile/login.php"><span class="Log_span">Log In</span></a></button>
        </div>  
      <?php endif; ?>
    </div>
  </header>

  <div class="popup-overlay" id="logoutPopup">
    <div class="popup">
      <h3>Are you sure you want to log out?</h3>
      <form method="POST">
        <button class="confirm" type="submit" name="logout">Yes</button>
        <button type="button" class="cancel" id="cancelLogout">Cancel</button>
      </form>
    </div>
  </div>

  <div class="container_images" id="mainContent">
    <div class="left-images">
      <img src="../img/care.jpg" alt="Dog 1" class="dog-image-1">
      <img src="../img/care1.jpg" alt="Cat 1" class="cat-image-1">
      <img src="../img/care2.jpg" alt="Cat 2" class="cat-image-2">
      <img src="../img/care3.jpg" alt="Dog 2" class="dog-image-2">
    </div>

    <div class="donation-box">
      <h2>Donate</h2>
      <p>Help us and help more animals. The shelter and all our programs are funded solely by donations.</p>

      <form method="POST">
        <div class="form-group">
          <label for="name">Name</label>
          <input type="text" 
                 name="fname" 
                 oninput="this.value = this.value.charAt(0).toUpperCase() + this.value.slice(1);" 
                 required>
        </div>
        
        <div class="form-group">
          <label for="mobile">Contact Number</label>
          <input type="text" 
                 name="mobile" 
                 pattern="\d{4} \d{3} \d{4}" 
                 maxlength="13" 
                 minlength="13" 
                 title="Mobile number must be exactly 11 digits in the format 0000 000 0000." 
                 oninput="formatMobile(this);"
                 required>
        </div>
        
        <div class="form-group">
          <label for="amount">Donation Amount (₱)</label>
          <input type="number" 
                 name="amount" 
                 min="1" 
                 oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                 required>
        </div>
        
        <div class="form-group">
          <label for="expenses">Expenses</label>
          <input type="text" name="expenses" required>
        </div>
        <button type="submit" class="donate-btn">Donate</button>
      </form>
    </div>
  </div>

<script>
// ✅ JAVASCRIPT FUNCTION FOR MOBILE NUMBER FORMATTING
function formatMobile(input) {
  // 1. Remove all non-digit characters
  let value = input.value.replace(/\D/g, '');

  // 2. Apply the 4-3-4 formatting as the user types
  // Check if we have enough digits to insert the first space (at index 4)
  if (value.length > 4) {
    value = value.substring(0, 4) + ' ' + value.substring(4);
  }
  // Check if we have enough digits to insert the second space (at index 8, which is the 9th character)
  if (value.length > 8) { 
    value = value.substring(0, 8) + ' ' + value.substring(8);
  }

  // 3. Limit the total length (11 digits + 2 spaces = 13 characters)
  if (value.length > 13) {
      value = value.substring(0, 13);
  }
    
  // Update the input field
  input.value = value;
}


document.getElementById('helpSelect').addEventListener('change', function() {
  const url = this.value;
  if (url) window.location.href = url;
});

// Dropdown toggle
const profileIcon = document.getElementById('profileIcon');
const dropdownBox = document.getElementById('dropdownBox');
profileIcon?.addEventListener('click', () => {
  dropdownBox.classList.toggle('active');
});

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
  if (!profileIcon.contains(e.target) && !dropdownBox.contains(e.target)) {
    dropdownBox.classList.remove('active');
  }
});

// Logout popup
const logoutBtn = document.getElementById('logoutBtn');
const logoutPopup = document.getElementById('logoutPopup');
const cancelLogout = document.getElementById('cancelLogout');

logoutBtn?.addEventListener('click', () => logoutPopup.style.display = 'flex');
cancelLogout?.addEventListener('click', () => logoutPopup.style.display = 'none');
</script>
</body>
</html>