<?php
session_start();
require_once "../loginFile/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../loginFile/login.php");
    exit();
}

$isLoggedIn = true; 

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT username, email, role, desired_role, time_login, time_logout, created_at FROM user_access_db WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$username   = $user['username'] ?? '';
$email      = $user['email'] ?? '';
$role       = $user['role'] ?? ''; // Added to check for role
$time_login = $user['time_login'] ?? '';
$time_logout= $user['time_logout'] ?? '';
$created_at = $user['created_at'] ?? '';
$desired_role = $user['desired_role'] ?? '';


// Handle logout
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: ../HomeFile/Homepage.php");
    exit();
}

// Check if user is logged in
// Re-assign session values to be used in header logic for consistency
$isLoggedIn = isset($_SESSION['user_id']);
$session_username = $isLoggedIn ? htmlspecialchars($_SESSION['username']) : '';
$session_email = $isLoggedIn && isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : '';
$session_role = $isLoggedIn && isset($_SESSION['role']) ? $_SESSION['role'] : '';

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($username) ?>’s Account</title>
  <link rel="stylesheet" href="profiles.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
          <li><a href="../OurMissionFile/OurMission.php"><span class="Ourmission_span">Our Mission</span></a></li>
          <li><a href="../AdoptFile/Adopt.php">Adopt</a></li>
          <li><a href="../RehomeFile/Rehome.php">Rehome</a></li>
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
      <strong><?= $session_username ?></strong><br>
      <small><?= $session_email ?></small>
    </div>
    
    <?php if ($session_role === 'admin'): ?>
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

  <div class="popup-overlay" id="logoutPopup">
    <div class="popup">
      <h3>Are you sure you want to log out?</h3>
      <button class="confirm" id="confirmLogout">Yes</button>
      <button class="cancel" id="cancelLogout">Cancel</button>
    </div>
  </div>

  </header>

  <div class="container_profile">
<div class="profile-card">
  <h2><?= htmlspecialchars($username) ?>’s Account</h2>

  <div class="tabs">
    <span class="tab active">Profile</span>
  </div>

  <h3 class="PerInCard">Personal Information</h3>

  <div class="info-grid">
    <div class="info-item">
      <span class="info-label">Name</span>
      <?= htmlspecialchars($username) ?>
    </div>
    <div class="info-item">
      <span class="info-label">Email</span>
      <?= htmlspecialchars($email) ?>
    </div>
    <div class="info-item">
      <span class="info-label">Role</span>
      <?= htmlspecialchars($desired_role) ?>
    </div>
    <div class="info-item">
      <span class="info-label">Last Login</span>
      <?= htmlspecialchars($time_login) ?>
    </div>
    <div class="info-item">
      <span class="info-label">Last Logout</span>
      <?= htmlspecialchars($time_logout) ?>
    </div>
    <div class="info-item">
      <span class="info-label">Account Created</span>
      <?= htmlspecialchars($created_at) ?>
    </div>
  </div>
</div>
  </div>
</body>
  <script>
// Initialize AOS if present
if (typeof AOS !== "undefined") {
  AOS.init();
}

// Element references
const profileIcon = document.getElementById("profileIcon");
const dropdownBox = document.getElementById("dropdownBox");
const logoutBtn = document.getElementById("logoutBtn");
const logoutPopup = document.getElementById("logoutPopup");
const confirmLogout = document.getElementById("confirmLogout");
const cancelLogout = document.getElementById("cancelLogout");

// Toggle dropdown visibility
if (profileIcon && dropdownBox) {
  profileIcon.addEventListener("click", (e) => {
    e.stopPropagation();

    // Toggle dropdown open/close
    const isVisible = dropdownBox.style.display === "block";
    dropdownBox.style.display = isVisible ? "none" : "block";
  });

  // Close dropdown if clicked outside
  document.addEventListener("click", (e) => {
    if (!dropdownBox.contains(e.target) && !profileIcon.contains(e.target)) {
      dropdownBox.style.display = "none";
    }
  });
}

// Logout popup handling
if (logoutBtn && logoutPopup) {
  logoutBtn.addEventListener("click", (e) => {
    e.preventDefault();
    dropdownBox.style.display = "none"; // Hide dropdown before popup
    logoutPopup.style.display = "flex";
  });
}

if (confirmLogout) {
  confirmLogout.addEventListener("click", () => {
    window.location.href = "../loginFile/logout.php";
  });
}

if (cancelLogout && logoutPopup) {
  cancelLogout.addEventListener("click", () => {
    logoutPopup.style.display = "none";
  });
}

    // For "How to help" dropdown
    function navigateToPage(value) {
      if (value) window.location.href = value;
    }

  </script>
</html>