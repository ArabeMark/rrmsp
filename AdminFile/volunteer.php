<?php
session_start();


// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? htmlspecialchars($_SESSION['username']) : '';
$email = $isLoggedIn && isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : '';
$role = $isLoggedIn && isset($_SESSION['role']) ? $_SESSION['role'] : '';

// --- Database Connection and Submission Logic ---
// 🚨 IMPORTANT: Replace these with your actual database credentials
$servername = "localhost"; // Your server name
$db_username = "root"; // Your database username (e.g., 'root')
$db_password = ""; // Your database password
$dbname = "rrmsp_db"; // ✅ Database name

// Variable to hold submission status ('', 'success', or 'error')
$submission_status = '';
$error_message_content = ''; // ✅ Variable for specific error messages

// Check if the form was submitted
// ✅ ADDED $isLoggedIn CHECK
if ($_SERVER["REQUEST_METHOD"] == "POST" && $isLoggedIn) {
    
    // 1. Establish database connection
    $conn = new mysqli($servername, $db_username, $db_password, $dbname);
    
    // Check connection
    if ($conn->connect_error) {
        $submission_status = 'error';
        $error_message_content = "Database connection failed. Please try again later.";
        error_log("Connection failed: " . $conn->connect_error);
    } else {

        // 2. Collect and sanitize input data
        $firstName = $conn->real_escape_string($_POST['firstName']);
        $lastName = $conn->real_escape_string($_POST['lastName']);
        $email = $conn->real_escape_string($_POST['email']);
        $mobileNumber = $conn->real_escape_string($_POST['mobileNumber']);
        $birthday = $conn->real_escape_string($_POST['birthday']);
        $sex = $conn->real_escape_string($_POST['sex']);
        $age = isset($_POST['age']) ? (int)$_POST['age'] : 0;
        $streetAddress = $conn->real_escape_string($_POST['streetAddress']);
        $city = $conn->real_escape_string($_POST['city']);
        $province = $conn->real_escape_string($_POST['province']);
        $work = $conn->real_escape_string($_POST['work']);
        $workplace = $conn->real_escape_string($_POST['workplace']);
        $communityServiceInterest = $conn->real_escape_string($_POST['communityServiceInterest']);
        $volunteerReason = $conn->real_escape_string($_POST['volunteerInterest']);
        $petExperience = $conn->real_escape_string($_POST['petExperience']);
        $specialSkills = $conn->real_escape_string($_POST['specialSkills']);
        $volunteerFrequency = $conn->real_escape_string($_POST['volunteerFrequency']);

        // Handle checkboxes for availability
        $availability = isset($_POST['availability']) ? $_POST['availability'] : [];
        $weekdays = in_array('Weekdays', $availability) ? 1 : 0;
        $evenings = in_array('Evenings', $availability) ? 1 : 0;
        $weekends = in_array('Weekends', $availability) ? 1 : 0;

        // 3. Prepare the SQL INSERT statement
        $sql = "INSERT INTO volunteer_info (
            first_name, last_name, email, phone_number, birthday, sex, age, street_address, city, province, 
            work, workplace_school, community_service_interest, volunteer_reason, pet_experience, special_skills, 
            availability_frequency, availability_weekdays, availability_evenings, availability_weekends, approval_status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            // Bind parameters (s=string, i=integer) - Total 17 strings and 3 integers
            $stmt->bind_param("ssssssissssssssssiii", 
                $firstName, $lastName, $email, $mobileNumber, $birthday, $sex, $age, $streetAddress, $city, $province,
                $work, $workplace, $communityServiceInterest, $volunteerReason, $petExperience, $specialSkills,
                $volunteerFrequency, $weekdays, $evenings, $weekends
            );

            // 4. Execute the statement
            if ($stmt->execute()) {
                $submission_status = 'success';
            } else {
                $submission_status = 'error';
                $error_message_content = "There was an error submitting your form. Please check your data.";
                error_log("SQL Execute Error: " . $stmt->error); 
            }

            $stmt->close();
        } else {
             $submission_status = 'error';
             $error_message_content = "An error occurred. Please try again later.";
             error_log("SQL Prepare Error: " . $conn->error);
        }
        $conn->close();
    }
} elseif ($_SERVER["REQUEST_METHOD"] == "POST" && !$isLoggedIn) { // ✅ Handle non-logged-in submission
    $submission_status = 'error';
    $error_message_content = "You must be logged in to submit an application.";
}
// --- End Database Connection and Submission Logic ---

// ===========================================
// Check for user login or guest access
// ===========================================

// Handle logout (clears all session data, including guest status)
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: ../HomeFile/Homepage.php");
    exit();
}

// Check if user is logged in or is a guest
// $isLoggedIn is already set at the top
$isGuest = isset($_SESSION['is_guest']) && $_SESSION['is_guest']; 

$isSessionActive = $isLoggedIn || $isGuest; // If a user or a guest session is active

// $username, $email, $role are already set at the top
if ($isLoggedIn) {
    // values already set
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
  <title>Volunteer Application Form</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* ... (CSS remains the same) ... */
    header {
        position: relative;
    }

    .container {
        height: 70px;
        width: 86%;
        background-color: #fff;
        box-shadow: 0px 0px 10px;
        position: fixed;
        left: 5%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-radius: 0px 0px 5px 5px;
        z-index: 2;
        padding: 0 30px; 
        top: 0px;
    }

    /* Logo */
    .container_logo {
        padding: 0px 15px;
    }

    .Logo_img {
        border-radius: 50%;
        height: 60px;
        width: 60px;
        margin-left:4px;
    }

    /* Navigation */
    nav ul, li {
        gap: 0px 30px;
        list-style: none;
        display: flex;
        justify-content: center;
        align-items: center;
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

    .Volunteer_span {
        background-color: #CD8C5F;
        padding: 5px 10px;
        border-radius: 3px;
        color: #fff;
        transition: 0.2s ease-in-out;
    }

    .How_to_help_selector {
        border: none;
        background: none;
        font-size: 15px;
        font-family: "Poppins", sans-serif;
        cursor: pointer;
    }
    
    .How_to_help_selector:focus {
        outline: none;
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
        color: #fff;
    }

    /* Profile Dropdown */
    .profile-menu {
        position: relative;
        display: inline-block;
        margin-left: 20px;
        margin-right: 15px;
    }

    .profile-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        color:#CD8C5F;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 35px;
        transition: background 0.2s ease;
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
        color: #e06d33;
        cursor: pointer;
    }

    .dropdown-box .logout:hover {
        background: #f9f6f0;
    }

    .popup-overlay {
        display: none;
        position: fixed;
        top: 0; left: 0;
        width: 100%; height: 100%;
        background: rgba(0,0,0,0.5);
        justify-content: center;
        align-items: center;
        z-index: 11000; /* ✅ Fixed z-index */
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

    /* ✅ Added styles for login modal */
    #loginRegisterPopup .popup {
      width: 340px;
    }

    body {
      font-family: Arial, sans-serif;
      background-color: #e8e1d9;
      margin: 0;
      padding-top: 90px; 
    }

    .form-container {
      background: white;
      max-width: 900px;
      margin: 20px auto;
      padding: 40px 30px;
      border-radius: 10px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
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

    #errorMessage {
        display: none;
        background-color: #f2dede;
        border: 1px solid #ebccd1;
        color: #a94442;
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

    .form-group1 {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
      margin-bottom: 20px;
    }

    .form-group2 {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
      margin-bottom: 20px;
    }

    .form-group2 label {
      display: flex;
      flex: 1 1 45%;
      font-weight: bold;
      margin-bottom: 5px;
    }

    .form-group2 input {
      flex: 1 1 45%;
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 14px;
      box-sizing: border-box;
    }

.form-group {
  display: flex;
  flex-wrap: wrap;
  gap: 20px;
  margin-bottom: 20px;
}

.form-field {
  display: flex;
  flex-direction: column;
  flex-basis: calc(33.33% - 14px);
  min-width: 100px;
}

.form-field label {
  font-weight: bold;
  color: #3c2f25;
  margin-bottom: 5px;
}

.form-field input, .form-field select {
  padding: 10px;
  border: 1px solid #ccc;
  border-radius: 6px;
  font-size: 14px;
}

    .form-group1 label {
      display: flex;
      flex: 1 1 45%;
      font-weight: bold;
      margin-bottom: 5px;
    }

    .form-group label {
      display: flex;
      flex: 2 1 100%;
      font-weight: bold;
      margin-bottom: 5px;
    }

    .form-group1 input {
      flex: 1 1 45%;
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 14px;
      box-sizing: border-box;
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

    
    .form-row-single {
      display: flex;
      flex-direction: column;
      margin-bottom: 20px;
    }

    .form-row-single label {
      font-weight: bold;
      margin-bottom: 5px;
      color: #3c2f25;
    }

    .form-row-single textarea {
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 14px;
      box-sizing: border-box;
      width: 100%;
      height: 100px;
    }

    .checkbox-group {
      display: flex;
      justify-content: space-between;
      width: 100%;
      margin-top: 8px;
    }

    .checkbox-item {
      flex: 1;
      text-align: center;
    }

    .back-button {
      display: inline-block;
      background-color: #cd8c5f;
      color: white;
      padding: 10px 20px;
      text-decoration: none;
      border-radius: 6px;
      font-size: 16px;
      margin-top: 20px;
      text-align: center;
      transition: background-color 0.3s;
    }

    .back-button:hover {
      background-color: #a36f46;
    }
  </style>
</head>
<body>
  <header>
    <div class="container">
      <div class="container_logo" onclick="goToDashboard()" style="cursor:pointer;">
        <img class="Logo_img" src="../img/logo.jpeg" alt="Supremo ForBabies logo">
      </div>

      <nav>
        <ul>
          <li><a href="../HomeFile/Homepage.php">Home</a></li>
          <li><a href="../OurMissionFile/OurMission.php">Our Mission</a></li>
          <li><a href="../AdoptFile/Adopt.php">Adopt</a></li>
          <li><a href="../RehomeFile/Rehome.php">Rehome</a></li>
          <li>
            <select class="Volunteer_span" class="How_to_help_selector" onchange="navigateToPage(this.value)">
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
              <small><?= $email ?></small>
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
        <div class="container_login" id="loginButtonContainer">
          <button class="btn_login">
            <a href="../loginFile/login.php"><span class="Log_span">Log In</span></a>
          </button>
        </div>
      <?php endif; ?>

    <div class="popup-overlay" id="logoutPopup">
      <div class="popup">
        <h3>Are you sure you want to log out?</h3>
        <button class="confirm" id="confirmLogout">Yes</button>
        <button class="cancel" id="cancelLogout">Cancel</button>
      </div>
    </div>

    <div class="popup-overlay" id="loginRegisterPopup">
      <div class="popup">
        <h3 style="font-size: 18px;">Login Required</h3>
        <p style="margin: 15px 0; font-size: 14px; color: #555;">
          You must be logged in to submit a volunteer application.
        </p>
        <button class="confirm" id="popupLoginBtn" style="width: 120px; margin-right: 10px; font-weight: bold;">Log In</button>
        <button class="confirm" id="popupRegisterBtn" style="width: 120px; background-color: #a36f46; font-weight: bold;">Register</button>
        <button class="cancel" id="popupCancelBtn" style="margin-top: 15px; background: none; color: #888; width: 100%; padding: 5px;">Go to Homepage</button>
      </div>
    </div>
    </header>

  <div class="form-container">
    <?php if ($submission_status === 'success' && $isLoggedIn): // ✅ Show success only if logged in ?>
      <div id="thankYouMessage" style="display: block;">
        <h3>Thank you for submitting your application!</h3>
        <p>Your request has been received, and we will contact you soon for updates. Please wait for further information.</p>
      </div>
      <div id="submittedData">
          <h4>Submitted Details (for demonstration):</h4>
          <p><b>Applicant Name:</b> <?= htmlspecialchars($firstName) . ' ' . htmlspecialchars($lastName) ?></p>
          <p><b>Email:</b> <?= htmlspecialchars($email) ?></p>
          <p><b>Phone Number:</b> <?= htmlspecialchars($mobileNumber) ?></p>
          <p><b>Birthday:</b> <?= htmlspecialchars($birthday) ?></p>
          <p><b>Sex:</b> <?= htmlspecialchars($sex) ?></p>
          <p><b>Age:</b> <?= $age ?></p>
          <p><b>Address:</b> <?= htmlspecialchars($streetAddress) ?></p>
          <p><b>City:</b> <?= htmlspecialchars($city) ?></p>
          <p><b>Province / Region:</b> <?= htmlspecialchars($province) ?></p>
          <p><b>Work:</b> <?= htmlspecialchars($work) ?></p>
          <p><b>Workplace / School:</b> <?= htmlspecialchars($workplace) ?></p>
          <p><b>Community Service Interest:</b> <?= htmlspecialchars($communityServiceInterest) ?></p>
          <p><b>Why Interested in Volunteering:</b> <?= htmlspecialchars($volunteerReason) ?></p>
          <p><b>Previous Experience with Pets:</b> <?= htmlspecialchars($petExperience) ?></p>
          <p><b>Special Skills:</b> <?= htmlspecialchars($specialSkills) ?></p>
          <p><b>How often to Volunteer:</b> <?= htmlspecialchars($volunteerFrequency) ?></p>
          <p><b>When to Volunteer:</b> 
            <?php 
                $avail_list = [];
                if($weekdays) $avail_list[] = 'WEEKDAYS';
                if($evenings) $avail_list[] = 'EVENINGS';
                if($weekends) $avail_list[] = 'WEEKENDS';
                echo empty($avail_list) ? 'N/A' : implode(', ', $avail_list);
            ?>
          </p>
      </div>
    <?php elseif ($submission_status === 'error'): // ✅ Show any error ?>
        <div id="errorMessage" style="display: block;">
          <h3>Submission Error!</h3>
          <p>
            <?php 
              if (!empty($error_message_content)) {
                echo htmlspecialchars($error_message_content);
              } else {
                echo "There was an error processing your application. Please check your form data or contact support.";
              }
            ?>
          </p>
        </div>
        <?php if ($isLoggedIn): ?>
            <form id="volunteerForm" method="POST" action="volunteer.php">
        <?php endif; ?>
    <?php else: ?>
        <?php if ($isLoggedIn): ?>
            <form id="volunteerForm" method="POST" action="volunteer.php">
        <?php endif; ?>
    <?php endif; ?>
    
    <?php if ($submission_status !== 'success' && $isLoggedIn): // ✅ Only show form if not successful AND logged in ?>
      
      <h2>Volunteer Application Form</h2>

      <h3>APPLICANT INFORMATION</h3>
      <div class="form-group">
        <label>Applicant name* </label>
        <input type="text" name="firstName" placeholder="First name" required>
        <input type="text" name="lastName" placeholder="Last name" required>
      </div>
      <div class="form-group2">
        <label>Email *</label>
        <label>Phone Number</label>
        <input type="email" name="email" required>
        <input type="text" name="mobileNumber" required>
      </div>
<div class="form-group">
  <div class="form-field">
    <label for="birthday">Birthday <span class="asterisk">*</span></label>
    <input type="date" id="birthday" name="birthday" required>
  </div>
  <div class="form-field">
    <label for="sex">Sex <span class="asterisk">*</span></label>
    <select id="sex" name="sex" required>
      <option value="" disabled selected>Sex</option>
      <option value="Male">Male</option>
      <option value="Female">Female</option>
      <option value="Other">Other</option>
    </select>
  </div>
  <div class="form-field">
    <label for="age">Age <span class="asterisk">*</span></label>
    <input type="number" id="age" name="age" min="0"  required>
  </div>
</div>
      <div class="form-group">
        <label>Street Address *</label>
        <input type="text" name="streetAddress" placeholder="Street Address" required>
      </div>

        <div class="form-group1">
        <label>City</label>
        <label>Province / Region</label>
        <input type="text" name="city" required>
        <input type="text" name="province" required>
      </div>

      <div class="form-group1">
        <label>Work </label>
        <label>Workplace / School</label>
        <input type="text" name="work" required>
        <input type="text" name="workplace" required>
      </div>
<p style="text-align:center; border-bottom:1px solid #ccc; line-height:0.1em; margin:50px 0;">
  <span style="background:#fff; padding:0 10px;"> REQUIREMENTS </span>
</p>


    <div class="form-row-single">
        <label>Are you interested in volunteering to satisfy a community service requirement? *</label>
        <textarea id="communityService" name="communityServiceInterest" placeholder="Describe why you are interested"></textarea>
    </div>
    <p style="text-align:center; border-bottom:1px solid #ccc; line-height:0.1em; margin:50px 0;">
  <span style="background:#fff; padding:0 10px;"> BACKROUND INTERESTS </span>
</p>
    <div class="form-row-single">
        <label>Why are you interested in becoming an volunteer?</label>
        <textarea id="volunteerInterest" name="volunteerInterest" placeholder="Describe why you are interested"></textarea>
    </div>
      <div class="form-row-single">
        <label>Describe any previous experience working with pets</label>
        <textarea id="petExperience" name="petExperience" placeholder="Describe your experience with pets" required></textarea>
    </div>
    <div class="form-row-single">
        <label>Special skills, training, interests, or hobbies</label>
        <textarea id="specialSkills" name="specialSkills" placeholder="Describe any special skills, training, interests, or hobby that you can provide" required></textarea>
    </div>
    <p style="text-align:center; border-bottom:1px solid #ccc; line-height:0.1em; margin:50px 0;">
  <span style="background:#fff; padding:0 10px;"> AVAILABILITY </span>
</p>
    <div class="form-row-single">
        <label>How often are you looking to volunteer?* </label>
        <textarea id="volunteerFrequency" name="volunteerFrequency" required></textarea>
<div class="form-group0">
  <div class="form-field full-width0">
    <label>When are you typically looking to volunteer? Check all that apply</label>
    <div class="checkbox-group">
      <label class="checkbox-item"><input type="checkbox" name="availability[]" value="Weekdays" />WEEKDAYS</label>
      <label class="checkbox-item"><input type="checkbox" name="availability[]" value="Evenings" />EVENINGS</label>
      <label class="checkbox-item"><input type="checkbox" name="availability[]" value="Weekends" />WEEKENDS</label>
    </div>
  </div>
</div>

      <button type="submit" class="submit-btn">Submit</button>
    </form>
    <?php elseif (!$isLoggedIn && $submission_status !== 'error'): // ✅ Show message if not logged in and no error yet ?>
        <p style="text-align: center; padding: 50px 0; font-size: 16px;">Please log in to access the volunteer application.</p>
    <?php endif; ?>

  </div>

  <script>
    // ... (JavaScript remains the same) ...
    const profileIcon = document.getElementById('profileIcon');
    const dropdownBox = document.getElementById('dropdownBox');
    const logoutBtn = document.getElementById('logoutBtn');
    const logoutPopup = document.getElementById('logoutPopup');
    const confirmLogout = document.getElementById('confirmLogout');
    const cancelLogout = document.getElementById('cancelLogout');
    const isLoggedIn = <?php echo json_encode($isLoggedIn); ?>; 
    
    // Toggle dropdown
    if (profileIcon && dropdownBox) {
      profileIcon.addEventListener('click', (e) => {
        e.stopPropagation();
        dropdownBox.style.display = dropdownBox.style.display === 'block' ? 'none' : 'block';
      });
      document.addEventListener('click', (e) => {
        if (dropdownBox && !e.target.closest('.profile-menu')) dropdownBox.style.display = 'none';
      });
    }

    // Logout popup
    if (logoutBtn) logoutBtn.addEventListener('click', () => {
        if (logoutPopup) logoutPopup.style.display = 'flex';
    });
    // This sends a POST request with the 'logout' parameter to log out
    if (confirmLogout) confirmLogout.addEventListener('click', () => {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'volunteer.php'; // Post to the current page
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'logout';
        input.value = '1';
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    });
    if (cancelLogout) cancelLogout.addEventListener('click', () => {
        if (logoutPopup) logoutPopup.style.display = 'none';
    });

    // Redirect based on role
    function goToDashboard() {
      const userRole = "<?= $role ?>";

      if (userRole === "admin") {
        window.location.href = "../AdminFile/admin.php";
      } else if (userRole === "volunteer") {
        window.location.href = "../VolunteerDashboard/volunteer_dashboard.php";
      } else {
        // If not logged in, go to homepage
        window.location.href = "../HomeFile/Homepage.php";
      }
    }
    
    // Ensure the thank you message hides the form
    const thankYouMessage = document.getElementById('thankYouMessage');
    const volunteerForm = document.getElementById('volunteerForm');
    
    if (volunteerForm && thankYouMessage && volunteerForm.getAttribute('method') === 'POST' && thankYouMessage.style.display === 'block') {
        volunteerForm.style.display = 'none';
    }

    // ✅ START: NEW SCRIPT FOR LOGIN MODAL
    document.addEventListener('DOMContentLoaded', () => {
        // isLoggedIn variable is already defined above

        if (!isLoggedIn) {
            // Get the modal elements
            const loginRegisterPopup = document.getElementById('loginRegisterPopup');
            const popupLoginBtn = document.getElementById('popupLoginBtn');
            const popupRegisterBtn = document.getElementById('popupRegisterBtn');
            const popupCancelBtn = document.getElementById('popupCancelBtn');

            // Show the modal
            if (loginRegisterPopup) {
                loginRegisterPopup.style.display = 'flex';
            }

            // Add button listeners
            if (popupLoginBtn) {
                popupLoginBtn.addEventListener('click', () => {
                    window.location.href = '../loginFile/login.php';
                });
            }
            if (popupRegisterBtn) {
                popupRegisterBtn.addEventListener('click', () => {
                    window.location.href = '../loginFile/register-process.php';
                });
            }
            if (popupCancelBtn) {
                popupCancelBtn.addEventListener('click', () => {
                    // Redirect to homepage, as they can't use this page
                    window.location.href = '../HomeFile/Homepage.php';
                });
            }
        }
    });
    // ✅ END: NEW SCRIPT
  </script>
  </body>
</html>