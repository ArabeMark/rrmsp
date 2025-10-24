<?php
session_start();

// Handle logout
if (isset($_POST['logout'])) {
    session_destroy();
    // Redirect to the homepage after logout
    header("Location: ../HomeFile/Homepage.php");
    exit();
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? htmlspecialchars($_SESSION['username']) : '';
$email = $isLoggedIn && isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : '';
$role = $isLoggedIn && isset($_SESSION['role']) ? $_SESSION['role'] : '';

// 1. DATABASE CONNECTION DETAILS
$servername = "localhost";
$dbusername = "root"; 
$dbpassword = ""; 
$dbname = "rrmsp_db"; // Change if your database name is different

// Create connection
$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

// Check connection
if ($conn->connect_error) {
    // In a production environment, you would log this error and show a user-friendly message.
    die("Connection failed: " . $conn->connect_error);
}

$success_message = "";
$error_message = "";

// 2. Handle Rehome Application Submission
// Note: This block has been modified to use the form field names from the HTML structure below.
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_application'])) {
    // Kukunin at Sanitize ang Form Data
    
    // Pet Info
    $petType = $conn->real_escape_string(implode(', ', $_POST['petType'] ?? [])); // Handles multiple checkboxes
    $petName = $conn->real_escape_string($_POST['petName'] ?? 'N/A'); // Not present in form, defaulting
    $species = $conn->real_escape_string($petType); // Using PetType for Species field
    $breed = $conn->real_escape_string($_POST['breed'] ?? '');
    $petAge = (int)($_POST['petAge'] ?? 0);
    $petSex = $conn->real_escape_string($_POST['gender'] ?? ''); // Mapped 'gender' to PetGender
    $isVaccinated = $conn->real_escape_string($_POST['vaccinated'] ?? '');
    $petHealthIssues = $conn->real_escape_string($_POST['healthIssues'] ?? '');
    $rehomeReason = $conn->real_escape_string($_POST['whyRehome'] ?? '');
    $ownershipDuration = $conn->real_escape_string($_POST['days'] ?? '');
    $keepUntil = $conn->real_escape_string($_POST['keepTime'] ?? '');

    // Owner Info
    $ownerFirstName = $conn->real_escape_string($_POST['firstName'] ?? '');
    $ownerLastName = $conn->real_escape_string($_POST['lastName'] ?? '');
    $applicantName = trim("$ownerFirstName $ownerLastName"); 
    
    $contactEmail = $conn->real_escape_string($_POST['email'] ?? '');
    $contactNumber = $conn->real_escape_string($_POST['mobileNumber'] ?? '');
    
    $ownerBirthday = $conn->real_escape_string($_POST['ownerBirthday'] ?? '');
    $ownerSex = $conn->real_escape_string($_POST['ownerSex'] ?? '');
    $ownerAge = (int)($_POST['ownerAge'] ?? 0);
    
    $ownerAddressLine = $conn->real_escape_string($_POST['address'] ?? ''); // Address
    $ownerStreet = $conn->real_escape_string($_POST['streetAddress2'] ?? ''); // Street Address 2
    $ownerCity = $conn->real_escape_string($_POST['city'] ?? '');
    $ownerProvince = $conn->real_escape_string($_POST['province'] ?? '');
    
    $applicantAddress = trim("$ownerAddressLine, $ownerStreet, $ownerCity, $ownerProvince"); 

    $dateApplied = date("Y-m-d H:i:s");
    $initialStatus = "Pending"; 
    $applicationNotes = ""; // Default empty

    // SQL INSERT statement - Updated to match form fields and database schema provided in the PHP file.
    // Note: Some fields like 'PetName', 'OwnerMiddleName', and 'PostalCode' are missing in the HTML form and are defaulted or ignored.
    // We are inserting '?' for all 25 fields in the original SQL, making sure the order is correct.
    $sql = "INSERT INTO RehomingApplications (
                ApplicantName, Email, MobileNumber, SubmissionDate, Status, PetType, 
                PetBreed, PetAge, PetGender, IsVaccinated, 
                PetHealthIssues, RehomeReason, OwnershipDuration, KeepUntil, OwnerFirstName, OwnerLastName, OwnerBirthday,
                OwnerSex, OwnerAge, OwnerAddress, OwnerStreet, OwnerCity, OwnerProvince, ApplicationNotes, UpdatedAt
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
    $stmt = $conn->prepare($sql);

    // Assuming PetType and Species are the same as per your existing logic
    if ($stmt) {
        $stmt->bind_param("sssssssissssssssssissssss", 
            $applicantName, $contactEmail, $contactNumber, $dateApplied, $initialStatus, $species, // 6
            $breed, $petAge, $petSex, $isVaccinated, // 4
            $petHealthIssues, $rehomeReason, $ownershipDuration, $keepUntil, $ownerFirstName, $ownerLastName, $ownerBirthday, // 7
            $ownerSex, $ownerAge, $ownerAddressLine, $ownerStreet, $ownerCity, $ownerProvince, $applicationNotes, $dateApplied // 8
        );

        if ($stmt->execute()) {
            $success_message = "Thank you for submitting your application! Your request has been received, and we will contact you soon for updates.";
        } else {
            $error_message = "Error submitting application: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "Error preparing statement: " . $conn->error;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rehome</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
  <style>
    *{
      padding: 0;
      margin: 0;
      box-sizing: border-box;
      font-family: "Poppins", sans-serif;
    }

    body{
      background-color: #e8e1d9;
    }

    header{
    position: relative;
    }

    /* This is style for Logo*/
    .container_logo{
     padding:0px 15px
    }

    .Logo_img{
      border-radius: 50%;
      height: 60px;
      width: 60px;
      margin-left: 30px;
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
    .rehome_span{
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
      margin-right: 30px;
      background-color: #CD8C5F;
      border-radius: 5px;
      color: #fff;
    }

    .btn_login:hover{
       background: #a8622f;
    }

    .form-container {
      background: white;
      max-width: 900px;
      padding: 40px 30px;
      border-radius: 10px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
      position: absolute;
      top: 120px;
      left: 50%; /* Center alignment helper */
      transform: translateX(-50%); /* Center alignment helper */
      width: 90%; /* Responsive width */
    }

    /* Styled green success card */
    #thankYouMessage {
      /* This element is now conditionally shown via PHP above, 
         so 'display: none' is removed here to allow PHP to control its visibility. */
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

    h3 { /* Changed from .h3 to h3 */
      border-bottom: 8px solid #d6c5b7;
      padding-bottom: 5px;
      color: #3c2f25;
      margin-top: 30px;
    }

    /* --- FORM LAYOUT START --- */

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
      flex: 1 1 100%; 
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 14px;
      box-sizing: border-box;
    }

    .form-field {
        display: flex;
        flex-direction: column;
        flex: 1 1 25%;
        min-width: 150px;
    }
    .form-field input,
    .form-field select {
        flex: 1 1 100%;
    }

    .form-group.name-group .form-field,
    .form-group.city-province-group .form-field {
        flex: 1 1 45%; 
    }


    .form-row-single {
        margin-bottom: 20px;
    }

    .form-row-single label {
        display: block;
        font-weight: bold;
        margin-bottom: 5px;
    }

    .form-row-single textarea {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 14px;
        box-sizing: border-box;
        min-height: 80px; 
    }

    .owner-info-divider {
        text-align:center; 
        border-bottom:1px solid #ccc; 
        line-height:0.2em; 
        margin:50px 0;
    }
    .owner-info-divider span {
        background:#fff; 
        padding:0 10px; 
        font-weight: bold;
    }


    .form-group input[type="checkbox"] {
      flex: 0;
      margin-right: 10px;
    }

    .checkbox-group {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
      margin-bottom: 20px; 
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

    @media (max-width: 950px) {
        .form-container {
            left: 5%;
            transform: translateX(0%);
            width: 90%;
        }
    }

    @media (max-width: 600px) {
      /* Lahat ng fields full width sa maliit na screen */
      .form-group .form-field,
      .form-group.name-group .form-field,
      .form-group.city-province-group .form-field,
      .checkbox-item {
        flex: 1 1 100% !important; 
      }
    }
    /* --- FORM LAYOUT END --- */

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

    /* Profile Dropdown */
    .profile-menu {
      position: relative;
      display: inline-block;
    }

    .profile-icon {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      color: #CD8C5F;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: 35px;
      margin-right: 47px;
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

    /* Logout Popup */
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
          <li><a href="../RehomeFile/Rehome.php"><span class="rehome_span">Rehome</span></a></li>
          <li>
            <select class="How_to_help_selector" onchange="navigateToPage(this.value)">
              <option value="">How to help</option>
              <option value="../DonationFile/donation.php">Donation</option>
              <option value="../AdminFile/volunteer.php">Volunteer</option>
            </select>
          </li>
          <li><a href="../contact/contact.php">Contact</a></li>
        </ul>
      </nav>

      <?php if ($isLoggedIn): ?>
        <div class="profile-menu">
          <div class="profile-icon" id="profileIcon"><i class="fa-solid fa-user-circle"></i></div>
          <div class="dropdown-box" id="dropdownBox">
            <div class="dropdown-header">
              <strong><?= $username ?></strong>
              <small><?= $email ?></small>
            </div>

           <?php if ($role === 'admin'): ?>
                <a href="../AdminFile/admin.php">View Dashboard<span>Go to Admin control panel</span></a>
            <?php else: ?>
                <a href="../HomeFile/profile.php">View Profile<span>See your public profile</span></a>
            <?php endif; ?>

            <button type="button" class="logout" id="logoutBtn">Log out</button>
          </div>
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
      <button class="confirm" id="confirmLogout">Yes</button>
      <button class="cancel" id="cancelLogout">Cancel</button>
    </div>
  </div>

 <div class="form-container">
  
  <?php if (!empty($success_message)): ?>
    <div id="thankYouMessage" style="display: block;"> 
      <h3>Thank you for submitting your application!</h3>
      <p>Your request has been received, and we will contact you soon for updates. Please wait for further information.</p>
    </div>
  <?php elseif (!empty($error_message)): ?>
    <div id="errorMessage" style="text-align: center; padding: 15px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; margin-bottom: 30px; border-radius: 5px;">
        <?php echo $error_message; ?>
    </div>
  <?php endif; ?>
    
    <?php if (empty($success_message)): ?>
    <form id="adoptionForm" method="POST" action=""> 
      <h2>Rehome Application Form</h2>

      <h3>PET INFORMATION</h3>
      
      <div class="form-group">
        <div class="form-field full-width0">
            <label for="petName">Pet Name</label>
            <input type="text" id="petName" name="petName">
        </div>
      </div>
      
      <div class="form-group0">
        <div class="form-field full-width0">
            <label>Pet Type? Check all that apply <span class="asterisk">*</span></label>
        </div>
      </div>

      <div class="checkbox-group">
        <label class="checkbox-item">
        <input type="checkbox" name="petType[]" value="CAT" />CAT 
        </label>
        <label class="checkbox-item">
        <input type="checkbox" name="petType[]" value="DOG" />DOG
        </label>
      </div>


<div class="form-group">
  <div class="form-field">
    <label for="breed">Breed <span class="asterisk">*</span></label>
    <input type="text" name="breed" required>
  </div>
  <div class="form-field">
    <label for="petAge">Age (in years) <span class="asterisk">*</span></label>
    <input type="number" id="petAge" name="petAge" required>
  </div>
  <div class="form-field">
    <label for="gender">Gender <span class="asterisk">*</span></label> 
    <select id="gender" name="gender" required>
      <option value="" disabled selected></option>
      <option>Male</option>
      <option>Female</option>
      <option>Other</option>
    </select>
  </div>
</div>


<div class="form-group">
        <label for="vaccinated">Is your pet vaccinated? <span class="asterisk">*</span></label>
        <input type="text" name="vaccinated" required> 
      </div>

      <div class="form-group">
        <label for="days">How long have you had this pet? <span class="asterisk">*</span></label>
        <input type="text" name="days" required> 
      </div>

<div class="form-row-single">
          <label for="healthIssues">Does your pet have any health issues or special needs?<span class="asterisk">*</span></label>
          <textarea id="healthIssues" name="healthIssues" required></textarea> 
      </div>
      <div class="form-row-single">
          <label for="whyRehome">Why do you need to rehome your pet?<span class="asterisk">*</span></label>
          <textarea id="whyRehome" name="whyRehome" required></textarea>
      </div>
      <div class="form-row-single">
          <label for="keepTime">How long are you able to keep your pet/s while we help find a suitable new 
            home?<span class="asterisk">*</span></label>
          <textarea id="keepTime" name="keepTime" required></textarea>
      </div>

<p class="owner-info-divider">
  <span> OWNER INFORMATION </span>
</p>


<div class="form-group name-group">
        <div class="form-field">
            <label for="firstName">First Name<span class="asterisk">*</span></label> 
            <input type="text" name="firstName" placeholder="First name" required>
        </div>
        <div class="form-field">
            <label for="lastName">Last Name<span class="asterisk">*</span></label> 
            <input type="text" name="lastName" placeholder="Last name" required>
        </div>
      </div>


<div class="form-group name-group">
        <div class="form-field">
            <label for="email">Email *</label> 
            <input type="email" name="email" required>
        </div>
        <div class="form-field">
            <label for="mobileNumber">Mobile Number</label> 
            <input type="text" name="mobileNumber" required>
        </div>
      </div>


<div class="form-group">
  <div class="form-field">
    <label for="ownerBirthday">Birthday <span class="asterisk">*</span></label>
    <input type="date" id="ownerBirthday" name="ownerBirthday" required>
  </div>
  <div class="form-field">
    <label for="ownerSex">Sex <span class="asterisk">*</span></label>
    <select id="ownerSex" name="ownerSex" required>
      <option value="" disabled selected>Sex</option>
      <option>Male</option>
      <option>Female</option>
      <option>Other</option>
    </select>
  </div>
  <div class="form-field">
    <label for="ownerAge">Age <span class="asterisk">*</span></label>
    <input type="number" id="ownerAge" name="ownerAge" min="0"  required>
  </div>
</div>

<div class="form-group">
        <label for="address">Address (Line 1)<span class="asterisk">*</span></label>
        <input type="text" name="address" required>
      </div>
      <div class="form-group">
        <label for="streetAddress2">Street Address (Line 2) <span class="asterisk">*</span></label>
        <input type="text" name="streetAddress2" required>
      </div>

<div class="form-group city-province-group">
        <div class="form-field">
            <label for="city">City</label>
            <input type="text" name="city" required>
        </div>
        <div class="form-field">
            <label for="province">Province / Region</label>
            <input type="text" name="province" required>
        </div>
      </div>


      <button type="submit" name="submit_application" class="submit-btn">Submit</button>
    </form>
    <?php endif; ?>

    <div id="submittedData"></div>
  </div>

</body>

<script>
    // Function to handle navigation from the 'How to help' selector
    function navigateToPage(value) {
        if (value) {
            window.location.href = value;
        }
    }

    // Get elements for profile and logout handling
    const profileIcon = document.getElementById('profileIcon');
    const dropdownBox = document.getElementById('dropdownBox');
    const logoutBtn = document.getElementById('logoutBtn');
    const logoutPopup = document.getElementById('logoutPopup');
    const cancelLogout = document.getElementById('cancelLogout');

    // Logic for profile dropdown and logout popup
    if (profileIcon) {
      profileIcon.addEventListener('click', (e) => {
        e.stopPropagation();
        // Toggle display
        dropdownBox.style.display = dropdownBox.style.display === 'block' ? 'none' : 'block';
      });

      // Close dropdown when clicking outside
      document.addEventListener('click', (e) => {
        if (!e.target.closest('.profile-menu')) {
          dropdownBox.style.display = 'none';
        }
      });

      // Open logout popup
      logoutBtn.addEventListener('click', () => {
        dropdownBox.style.display = 'none';
        logoutPopup.style.display = 'flex'; // Use 'flex' to center the popup
      });

      // Cancel logout
      cancelLogout.addEventListener('click', () => {
        logoutPopup.style.display = 'none';
      });

      // Handle 'Yes' confirmation for logout
      const confirmLogout = document.getElementById('confirmLogout');
      if (confirmLogout) {
          confirmLogout.addEventListener('click', () => {
              // Create a form element to submit the POST request for logout
              const form = document.createElement('form');
              form.method = 'POST';
              // Submits to the current page (Rehome.php) which handles the 'logout' POST variable
              form.action = ''; 
              
              const input = document.createElement('input');
              input.type = 'hidden';
              input.name = 'logout';
              input.value = 'true';
              
              form.appendChild(input);
              document.body.appendChild(form);
              form.submit();
          });
      }
    }
    
    // Redirect based on role (Note: This function is not currently called in the HTML)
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
        
    // The commented-out form submission logic from the original rehome.js is omitted as the
    // PHP handles the submission and thank you message via a redirect/conditional display.
</script>
</html>