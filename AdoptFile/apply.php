<?php
session_start();

// Database Connection Configuration (Replace with your actual credentials)
// --- IMPORTANT: Store these in a separate, secure config file in a production environment ---
$host = 'localhost'; // Based on the image showing Server: 127.0.0.1
$user = 'root';      // Common default, change if needed
$password = '';      // Common default, change if needed
$dbName = 'rrmsp_db'; // Based on the image showing Database: mmsp_db

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? htmlspecialchars($_SESSION['username']) : '';
$email_from_session = $isLoggedIn && isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : '';
$role = $isLoggedIn && isset($_SESSION['role']) ? $_SESSION['role'] : '';

$submissionSuccess = false; // Flag to show thank you message

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Establish database connection
    $conn = new mysqli($host, $user, $password, $dbName);

    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // 2. Collect and sanitize form data
    $petID = 0; // Assuming the application is not linked to a specific pet ID yet, use a default/placeholder
    // You would typically get this from a hidden field in the form if it was for a specific pet.
    $petName = "Not Specified"; // Placeholder, update if form changes

    // Basic Info
    $applicantFirstName = filter_input(INPUT_POST, 'firstName', FILTER_SANITIZE_STRING);
    $applicantLastName = filter_input(INPUT_POST, 'lastName', FILTER_SANITIZE_STRING);
    $applicantEmail = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $mobileNumber = filter_input(INPUT_POST, 'mobileNumber', FILTER_SANITIZE_STRING);
    $birthday = filter_input(INPUT_POST, 'birthday', FILTER_SANITIZE_STRING);
    $sex = filter_input(INPUT_POST, 'sex', FILTER_SANITIZE_STRING);
    $age = filter_input(INPUT_POST, 'age', FILTER_SANITIZE_NUMBER_INT);

    // Address Info (Concatenating Street/City/Province into `Address` column)
    $streetAddress = filter_input(INPUT_POST, 'streetAddress', FILTER_SANITIZE_STRING);
    $city = filter_input(INPUT_POST, 'city', FILTER_SANITIZE_STRING);
    $province = filter_input(INPUT_POST, 'province', FILTER_SANITIZE_STRING);
    $address = "$streetAddress, $city, $province";

    // Housing Info
    $housingTypeArray = isset($_POST['housingType']) ? $_POST['housingType'] : [];
    $liveIn = implode(', ', $housingTypeArray); // Concatenate selected housing types (maps to LiveIn column)
    $homeOwnershipArray = isset($_POST['homeOwnership']) ? $_POST['homeOwnership'] : [];
    $HomeIs = implode(', ', $homeOwnershipArray); // Concatenate selected home ownership (maps to HomeIs column)
    $landlordInfo = filter_input(INPUT_POST, 'landlordInfo', FILTER_SANITIZE_STRING); // Maps to LandlordAllowsPets column
    $hasAllergies = filter_input(INPUT_POST, 'petAllergies', FILTER_SANITIZE_STRING); // Maps to HasAllergies column

    // Reference Info
    $refFirstName = filter_input(INPUT_POST, 'refFirstName', FILTER_SANITIZE_STRING);
    $refLastName = filter_input(INPUT_POST, 'refLastName', FILTER_SANITIZE_STRING);
    $refEmail = filter_input(INPUT_POST, 'refEmail', FILTER_SANITIZE_EMAIL);
    $refMobile = filter_input(INPUT_POST, 'refMobileNumber', FILTER_SANITIZE_STRING);
    $refRelationship = filter_input(INPUT_POST, 'relationship', FILTER_SANITIZE_STRING);
    $refYearsKnown = filter_input(INPUT_POST, 'yearsKnown', FILTER_SANITIZE_NUMBER_INT);

    // Status/Timestamps
    $status = 'Pending'; // Default status for a new application
    
    // 3. Prepare SQL statement for insertion
    // Ensure the column names and the number of placeholders match the variables being bound.
    $sql = "INSERT INTO adoptionapplications (PetID, PetName, ApplicantFirstName, ApplicantLastName, Email, MobileNumber, Birthday, Sex, Age, Address, Province, LiveIn, HomeIs, LandlordAllowsPets, HasAllergies, RefFirstName, RefLastName, RefEmail, RefMobile, RefRelationship, RefYearsKnown, Status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        die("Prepare failed: " . $conn->error);
    }

    // Bind parameters (i=integer, s=string) - Total 22 parameters
    $stmt->bind_param("iissssssissssssssssssi",
        $petID,
        $petName,
        $applicantFirstName,
        $applicantLastName,
        $applicantEmail,
        $mobileNumber,
        $birthday,
        $sex,
        $age,
        $address,
        $province,
        $liveIn,
        $HomeIs,
        $landlordInfo, 
        $hasAllergies,
        $refFirstName,
        $refLastName,
        $refEmail,
        $refMobile,
        $refRelationship,
        $refYearsKnown,
        $status
    );

    // 4. Execute and close
    if ($stmt->execute()) {
        $submissionSuccess = true;
    } else {
        // Log or handle the error
        error_log("Database error: " . $stmt->error);
        echo "<script>alert('Error submitting application. Please try again.');</script>";
    }

    $stmt->close();
    $conn->close();
}

// ===========================================
// ✅ MODIFIED: Check for user login or guest access
// ===========================================

// Handle logout (clears all session data, including guest status)
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: ../loginFile/login.php");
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
<meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Adoption Application Form</title>
  <style>
    body {
        font-family: Arial, sans-serif;
        background-color: #e8e1d9;
        margin: 0;
        padding:0;
      }

    header{
    position: relative;
    }

    .Bg_home{
      background-image:url(../img/bg_image.jpg);
      background-position: center;
      background-size: cover;
      height: 100vh;
      width: 100%;
      clip-path: polygon(100% 0, 100% 70%, 50% 100%, 0 70%, 0 0);
      position:relative;
    }

    .cover{
      background-color:#CD8C5F;
      background-position: center;
      background-size: cover;
      height: 100vh;
      width: 100%;
      clip-path: polygon(100% 0, 100% 70%, 50% 100%, 0 70%, 0 0);
      position:absolute;
      opacity: 0.2;
    }


    /* This is style for Logo*/
    .container_logo{
    padding:0px 15px
    }

    .Logo_img{
      border-radius: 50%;
      height: 60px;
      width: 60px;
    }

    /*Nav bar style */
    .container{
    height: 70px;
    width: 90%;
    background-color: #fff;
    box-shadow: 0px 0px 10px;
    position: fixed;
    left: 5%;
    display: flex;
    justify-content:space-between;
    align-items: center;
    border-radius: 0px 0px 5px 5px;
    z-index: 2;
    }

    nav,ul,li{
      display: flex;
      gap: 0px 30px;
      list-style: none;
      flex-wrap: wrap;
    }

    a{
      color: #000;
      text-decoration: none;
      cursor: pointer;
      font-size: 15px;
    }

    a:hover{
      color: #c77a3b;
    }
    .Adop_span{
        background-color: #CD8C5F;
        padding: 5px 10px;
        border-radius: 3px;
        color: #fff;
        transition: 0.2s ease-in-out;

    }
    /*Login style*/
    .container_login{
      padding: 0px 15px;
    }

    .Log_span{
      color: #fff;
    }
    .btn_login{
      padding: 5px 20px;
      border: none;
      background-color: #CD8C5F;
      border-radius: 5px;
      color: #fff;
    }

    .btn_login:hover{
      background: #a8622f;
    }

    /* Profile Dropdown */
    .profile-menu {
      position: relative;
      display: inline-block;
    }

    .profile-icon {
      width: 36px;
      margin-right: 20px;
      height: 36px;
      border-radius: 50%;
      background: #ddd;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: 18px;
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
      z-index: 100;
      overflow: hidden;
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
      color: #e06d33; /* Updated color for consistency with popup in PHP file */
      cursor: pointer;
    }

    .dropdown-box .logout:hover {
      background: #f9f6f0;
    }

    .form-container {
      background: white;
      max-width: 900px;
      margin: 0 auto;
      padding: 40px 30px;
      border-radius: 10px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
      position: absolute;
      top: 80px;
      left:15%;
    }

    #thankYouMessage {
      display: none;
      background-color: #dff0d8;
      border: 1px solid #c3e6cb;
      color: #3c763d;
      padding: 20px;
      border-radius: 6px;
      margin-bottom: 30px;
    }

    #thankYouMessage h3 {
      margin: 0 0 10px;
      font-size: 20px;
    }

    h2 {
      text-align: center;
      margin-bottom: 30px;
      color: #3c2f25;
    }

    h3 {
      border-bottom: 1px solid #d6c5b7;
      padding-bottom: 5px;
      color: #3c2f25;
    }

    .form-group {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
      margin-bottom: 20px;
    }

    .form-group label {
      flex: 1 1 100%;
      font-weight: bold;
      margin-bottom: 5px;
    }

    .form-group input,
    .form-group select {
      flex: 1 1 45%;
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 14px;
      box-sizing: border-box;
    }

    .form-group input[type="checkbox"] {
      flex: 0;
      margin-right: 10px;
    }

    .checkbox-group {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
    }

    .checkbox-item {
      flex: 1 1 45%;
      display: flex;
      align-items: center;
    }

    .submit-btn {
      display: block;
      background-color: #c48b5f;
      color: white;
      border: none;
      padding: 12px 24px;
      border-radius: 6px;
      font-size: 16px;
      cursor: pointer;
      margin: 20px auto 0;
      transition: background-color 0.3s;
    }

    .submit-btn:hover {
      background-color: #a36f46;
    }

    @media (max-width: 600px) {
      .form-group input,
      .checkbox-item {
        flex: 1 1 100%;
      }
    }

    #submittedData {
      margin-top: 20px;
      text-align: left;
      font-style: normal;
      font-weight: normal;
      color: #3c2f25;
      max-width: 700px;
      margin-left: auto;
      margin-right: auto;
      border-top: 1px solid #d6c5b7;
      padding-top: 20px;
    }

    #submittedData h4 {
      margin-bottom: 10px;
      color: #3c2f25;
      font-weight: bold;
    }

    #submittedData p {
      margin: 5px 0;
      line-height: 1.3;
    }

    .How_to_help_selector{
      border: none;
    }

    /* Popup Overlay for Logout Confirmation from apply.php */
    .popup-overlay {
      display: none;
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100vh;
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
      font-weight: normal; /* Adjusted from apply.php style */
      color: #333;
    }

    .popup button {
      margin: 8px;
      padding: 8px 16px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-weight: normal; /* Adjusted from apply.php style */
    }

    .popup .confirm {
      background: #cd8c5f; /* Used color from apply.css popup style */
      border: none;
      color: white;
      padding: 8px 24px;
      border-radius: 5px;
      cursor: pointer;
    }

    .popup .cancel {
      background: #ccc; /* Used color from apply.css popup style */
      border: none;
      padding: 8px 14px;
      border-radius: 5px;
      cursor: pointer;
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
          <li><a href="../AdoptFile/Adopt.php"><span class="Adop_span">Adopt</span></a></li>
          <li><a href="../RehomeFile/Rehome.php">Rehome</a></li>
          <li>
            <select class="How_to_help_selector" onchange="navigateToPage(this.value)">
              <option value="">How to help</option>
              <option value="../DonationFile/donation.php">Donation</option>
              <option value="../AdminFile/volunteer.php">Volunteer</option>
            </select>
          </li>
          <li><a href="#Contact">Contact</a></li>
        </ul>
      </nav>

       <?php if ($isSessionActive): ?>
        <div class="profile-menu">
          <div class="profile-icon" id="profileIcon">👤</div>
          <div class="dropdown-box" id="dropdownBox">
            <div class="dropdown-header">
              <strong><?= $username ?></strong>
              <small><?= $email_from_session ?></small>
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
        </div>
      <?php else: ?>
        <div class="container_login">
          <button class="btn_login"><a href="../loginFile/login.php"><span class="Log_span">Log In</span></a></button>
        </div>
      <?php endif; ?>
    </div>

  <div class="popup-overlay" id="logoutPopup">
    <div class="popup">
      <h3>Are you sure you want to log out?</h3>
      <button class="confirm" id="confirmLogout">Yes</button>
      <button class="cancel" id="cancelLogout">Cancel</button>
    </div>
  </div>
  </header>

  <div class="form-container">

    <div id="thankYouMessage" style="display: <?= $submissionSuccess ? 'block' : 'none' ?>;">
      <h3>Thank you for submitting your application!</h3>
      <p>Your request has been received, and we will contact you soon for updates. Please wait for further information.</p>
    </div>

    <form id="adoptionForm" method="POST" action="apply.php" style="display: <?= $submissionSuccess ? 'none' : 'block' ?>;">
      <h2>Adoption Application Form</h2>

      <h3>Basic Information</h3>
      <div class="form-group">
        <label>Full Name *</label>
        <input type="text" name="firstName" placeholder="First name" required>
        <input type="text" name="lastName" placeholder="Last name" required>
      </div>
      <div class="form-group">
        <label>Email *</label>
        <input type="email" name="email" required>
        <input type="text" name="mobileNumber" placeholder="Mobile number" required>
      </div>
      <div class="form-group">
        <label>Birthday / Sex / Age *</label>
        <input type="date" name="birthday" required>
        <select name="sex" required>
          <option value="" disabled selected>Sex</option>
          <option>Male</option>
          <option>Female</option>
          <option>Other</option>
        </select>
        <input type="number" min="0" name="age" placeholder="Age" required>
      </div>
      <div class="form-group">
        <label>Address *</label>
        <input type="text" name="streetAddress" placeholder="Street address" required>
        <input type="text" name="city" placeholder="City" required>
        <input type="text" name="province" placeholder="Province / Region" required>
      </div>

      <h3>Personal Reference</h3>
      <div class="form-group">
        <label>Name *</label>
        <input type="text" name="refFirstName" placeholder="First name" required>
        <input type="text" name="refLastName" placeholder="Last name" required>
      </div>
      <div class="form-group">
        <label>Email *</label>
        <input type="email" name="refEmail" required>
        <input type="text" name="refMobileNumber" placeholder="Mobile number" required>
      </div>
      <div class="form-group">
        <label>Relationship *</label>
        <input type="text" name="relationship" required>
        <input type="number" min="0" name="yearsKnown" placeholder="Years known" required>
      </div>

      <h3>Family and Housing</h3>
      <div class="form-group">
        <label>Do you live in a(n)? *</label>
        <div class="checkbox-group">
          <label class="checkbox-item"><input type="checkbox" name="housingType[]" value="House">House</label>
          <label class="checkbox-item"><input type="checkbox" name="housingType[]" value="Apartment">Apartment</label>
          <label class="checkbox-item"><input type="checkbox" name="housingType[]" value="Townhouse">Townhouse</label>
          <label class="checkbox-item"><input type="checkbox" name="housingType[]" value="Condo">Condo</label>
        </div>
      </div>

      <div class="form-group">
        <label>Your home is:</label>
        <div class="checkbox-group">
          <label class="checkbox-item"><input type="checkbox" name="homeOwnership[]" value="Owned by you or spouse">Owned by you or spouse</label>
          <label class="checkbox-item"><input type="checkbox" name="homeOwnership[]" value="Owned by someone else">Owned by someone else</label>
          <label class="checkbox-item"><input type="checkbox" name="homeOwnership[]" value="Rented directly from owner">Rented directly from owner</label>
          <label class="checkbox-item"><input type="checkbox" name="homeOwnership[]" value="Rented with roommates">Rented with roommates</label>
          <label class="checkbox-item"><input type="checkbox" name="homeOwnership[]" value="Other">Other</label>
        </div>
      </div>

      <div class="form-group">
        <label>If you rent, provide landlord’s name and number *</label>
        <input type="text" name="landlordInfo" required>
      </div>

      <div class="form-group">
        <label>Does anyone in the family have pet allergies? *</label>
        <input type="text" name="petAllergies" required>
      </div>

      <button type="submit" class="submit-btn">Submit</button>
    </form>

    <div id="submittedData"></div>
  </div>

  <script>
    'use strict';

    // The form submission is now handled by the PHP POST request.

    // Profile Menu and Logout
    const profileIcon = document.getElementById('profileIcon');
    const dropdownBox = document.getElementById('dropdownBox');
    const logoutBtn = document.getElementById('logoutBtn');
    const logoutPopup = document.getElementById('logoutPopup');
    const confirmLogout = document.getElementById('confirmLogout');
    const cancelLogout = document.getElementById('cancelLogout');
    
    // Toggle dropdown
    if (profileIcon && dropdownBox) {
      profileIcon.addEventListener('click', (e) => {
        e.stopPropagation();
        dropdownBox.style.display = dropdownBox.style.display === 'block' ? 'none' : 'block';
      });

      document.addEventListener('click', (e) => {
        if (dropdownBox.style.display === 'block' && !e.target.closest('.profile-menu')) {
          dropdownBox.style.display = 'none';
        }
      });
    }

    // Logout popup
    if (logoutBtn) logoutBtn.addEventListener('click', () => {
      if (logoutPopup) logoutPopup.style.display = 'flex';
    });

    if (confirmLogout) confirmLogout.addEventListener('click', () => {
      window.location.href = "../loginFile/logout.php";
    });

    if (cancelLogout) cancelLogout.addEventListener('click', () => {
      if (logoutPopup) logoutPopup.style.display = 'none';
    });

    // For "How to help" dropdown
    function navigateToPage(value) {
      if (value) window.location.href = value;
    }
    
    // Placeholder functions for elements not present in this file:
    const petCards = document.querySelectorAll('.pet-card');
    const detailsPanel = document.getElementById('detailsPanel');
    const closeDetailsBtn = document.getElementById('closeDetails');
    const overlay = document.getElementById('overlay'); 
    const detailsImage = document.getElementById('detailsImage');
    // ... (rest of the pet detail elements)

    // Simplified pet details logic to prevent errors if elements exist on other pages
    if (petCards.length > 0) {
      petCards.forEach(card => {
        card.addEventListener('click', () => {
          if (detailsPanel && overlay) {
              detailsPanel.style.display = 'flex';
              overlay.style.display = 'block';
          }
          // Populate details... (Logic kept for compatibility)
        });
      });
    }

    if (closeDetailsBtn && detailsPanel && overlay) {
      closeDetailsBtn.addEventListener('click', () => {
        detailsPanel.style.display = 'none';
        overlay.style.display = 'none';
      });
    }

  </script>
  </body>
</html>