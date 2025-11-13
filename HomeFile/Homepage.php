<?php
session_start();

// ===========================================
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
  <title>Rescue And Rehome Management System</title>  
  <link rel="stylesheet" href="home.css">
  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
  <header>
    <div class="container">
      <div class="container_logo" onclick="goToDashboard()" style="cursor:pointer;">
        <img class="Logo_img" src="../img/logo.jpeg" alt="Supremo ForBabies logo">
      </div>

      <nav>
        <ul>
          <li><a href="../HomeFile/Homepage.php"><span class="Home_span">Home</span></a></li>
          <li><a href="../OurMissionFile/OurMission.php">Our Mission</a></li>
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

      <?php if ($isSessionActive): ?>
        <div class="profile-menu">
          <div class="profile-icon" id="profileIcon"> <i class="fa-solid fa-user-circle"></i></div>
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
                <a href="../loginFile/login.php?guest=true">Full Access<span>Register to access all features</span></a>
            <?php else: ?>
                <a href="../HomeFile/profile.php">View Profile<span>See your public profile</span></a>
            <?php endif; ?>

            <?php if (!$isGuest): ?>
              <button type="button" class="logout" id="logoutBtn">Log out</button>
            <?php else: ?>
              <button type="button" class="logout" id="logoutBtn" style="color: none;">Exit Guest Mode</button>
            <?php endif; ?>
          </div>
        </div>
      <?php else: ?>
        <div class="container_login">
          <button class="btn_login">
            <a href="../loginFile/login.php"><span class="Log_span">Log In</span></a>
          </button>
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

  <div class="Bg_home">
    <div class="cover"></div>
    <div data-aos="zoom-out" data-aos-duration="1000" class="home">
      <div class="container_txt">
        <h1 class="title">Rescue and Rehome Management System for Pets</h1>
        <div class="button_container">
          <button class="bt_Adopt"><a href="../AdoptFile/Adopt.php">Adopt</a></button>
          <button class="bt_Rehome"><a href="../RehomeFile/Rehome.php">Rehome</a></button>
        </div>
      </div>
    </div>
  </div>

  <footer>
    <section class="Discription" data-aos="zoom-in" data-aos-duration="1500">
      <div class="p_txt">
        <div class="Our_Mission_and_Adoption_Process">
          We need your help to support our adopted dogs and cats. Your donation can make a world of difference in their lives.
        </div><br>
        <div class="P2">
          Join us in our mission to rescue, care for, and find forever homes for these furry friends.
        </div><br>
        <div class="P3">
          Please consider donating today and be a part of something truly special. Together, we can make a paw-sitive impact!
        </div>
      </div>
      <div class="dcpt_image">
        <img class="dcpt" src="../img/Feed_pic.jpg" alt="Petspic" height="400px" width="300px">
      </div>
    </section>

    <footer>
      <div class="container_for_creat_acc">
    <div class="Create_acc_container" data-aos="fade-up"  data-aos-duration="1500">
      <div class="cover_Creat_acc_container"></div>
      <h1 class="Create_title">Create Your Free Account Now</h1>
      <p class="Create_par">Helping pets find loving homes before they enter the shelter system is the best way to make a difference.</p>
      <div class="Register_btn">
        <button class="Rgt_btn"><a class="Rgt_btn_st" href="../loginfile/login.php">Register</a></button>
      </div>
    </div>
        <div class="Container_for_information">
            <div class="info_N_Add">
              <img data-aos="fade-right"data-aos-duration="2000" class="Image_logo" src="../img/logo.jpeg" alt="Logo Image">
              <h3 data-aos="fade-right"  data-aos-duration="500" class="PhoneNum">Phone Number : 09954274925</h3>
              <p  data-aos="fade-right"  data-aos-duration="500" class="Address"><b>Address :</b><a class="Link_address" href="https://www.google.com/maps/@14.6621572,120.9724677,3a,75y,90t/data=!3m7!1e1!3m5!1sVeALMwejtjVc-NsW3DjbIw!2e0!6shttps:%2F%2Fstreetviewpixels-pa.googleapis.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D0%26panoid%3DVeALMwejtjVc-NsW3DjbIw%26yaw%3D0!7i16384!8i8192?entry=ttu&g_ep=EgoyMDI1MDgyNS4wIKXMDSoASAFQAw%3D%3D">11 pacencia st Tugatog Malabon City</a></p>
            </div>

            <div class="empty_box2"></div>

            <div class="time_oppening_container" data-aos="fade-right" data-aos-duration="1000">
                <h4 class="Time_title">Opening Hours</h4>
                <div class="time">
                <h6 class="text1" data-aos="fade-right"  data-aos-duration="500">10:00 AM - 4:00 PM</h6>
                <h6 class="text2" data-aos="fade-right"  data-aos-duration="500">Monday - Saturday</h6>
            </div>
          </div>
        </div>
      </div>
    </footer>
  </footer>
  <script src="homepage.js"></script>
</body>
</html>