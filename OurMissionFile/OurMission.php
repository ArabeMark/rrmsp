<?php
session_start();
// Handle logout
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: ../HomeFile/Homepage.php");
    exit();
}


// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? htmlspecialchars($_SESSION['username']) : '';
$email = $isLoggedIn && isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : '';
$role = $isLoggedIn && isset($_SESSION['role']) ? $_SESSION['role'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Our Mission</title>
  <link rel="stylesheet" href="Ourmission.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
</head>
<body>
  <header>
    <div class="container">
      <!-- Logo -->
      <div class="container_logo">
        <img class="Logo_img" src="../img/logo.jpeg" alt="Supremo ForBabies logo">
      </div>

      <!-- Navbar (same as homepage) -->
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

  <!-- Popup for logout confirmation -->
  <div class="popup-overlay" id="logoutPopup">
    <div class="popup">
      <h3>Are you sure you want to log out?</h3>
      <button class="confirm" id="confirmLogout">Yes</button>
      <button class="cancel" id="cancelLogout">Cancel</button>
    </div>
  </div>

  <!-- mission section -->
  <div class="container_Mission">
    <div data-aos="fade-right" data-aos-offset="300" data-aos-duration="1000" class="discription">
      <h1 class="ds_title">Compassionate Care <br>for Animals</h1>
      <p class="ds_par">Our mission to provide a safe haven for stray animanls, ensuring they receive the medical attention, love, and forever homes they deserve.</p>
    </div>
    <div class="images_dor_DC_Container">
      <div class="img1"><a href="../img/Feed1_pic.jpg"><img class="Image1" src="../img/Feed1_pic.jpg" alt="image pets"></a></div>
      <div class="img2"><img class="Image2" src="../img/Feed_pic.jpg" alt="image pets"></div>
      <div class="img3"><img class="Image3" src="../img/Feed2.jpg" alt="image pets"></div>
    </div>
  </div>

        <section>
              <div class="container_responding" data-aos="fade-right" data-aos-duration="1000">
                <div class="image_rp">
                  <img class="Image_rp1" src="../img/bg_image.jpg" alt="" height="400px" width="400px">
                  
                </div>
                <div class="empty_box" data-aos="fade-down" data-aos-easing="linear" data-aos-duration="1000"></div>
               <div class="discription_responding" data-aos="fade-left" data-aos-duration="1000">
                 <h1 class="ds_title_pr">Compassionate Care <br>for Animals</h1>
                <p class="ds_rp_par">We are dedicated to responding to urgent situations, saving pets from neglect, abuse, and abandonment, and ensuring they receive the medical attention and love they require. Through our rescue efforts, we strive to make a meaningful impact on the lives of animals, giving them a second chance for a brighter future.</p>
               </div>
              </div>
      </section>

  <!-- Footer same as before -->
<footer>
    <?php if (!$isLoggedIn): ?>
    <!-- Show this only if NOT logged in -->
    <div class="container_for_creat_acc">
        <div class="Create_acc_container" data-aos="fade-right" data-aos-duration="1500">
            <div class="Creat_acc">
                <h1 class="Create_title">Create Your Free Account Now</h1>
                <p class="Create_par">
                    Helping pets find loving homes before they enter the shelter system is the best way to make a difference.
                    Rehoming a dog or cat provides a more caring and personalized adoption experience.
                </p>
            </div>
            <div class="Register_btn">
                <button class="Rgt_btn">
                    <a class="Rgt_btn_st" href="../loginFile/register.php">Register</a>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Always visible (for everyone) -->
    <div class="Container_for_information">
        <div class="info_N_Add">
            <img class="Image_logo" data-aos="fade-right" data-aos-duration="2000" src="../img/logo.jpeg" alt="Logo Image">
            <h3 class="PhoneNum" data-aos="fade-right" data-aos-duration="500">Phone Number : 09954274925</h3>
            <p class="Address" data-aos="fade-right" data-aos-duration="500">
                <b>Address :</b>
                <a class="Link_address"
                    href="https://www.google.com/maps/@14.6621572,120.9724677,3a,75y,90t/data=!3m7!1e1!3m5!1sVeALMwejtjVc-NsW3DjbIw!2e0!6shttps:%2F%2Fstreetviewpixels-pa.googleapis.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D0%26panoid%3DVeALMwejtjVc-NsW3DjbIw%26yaw%3D0!7i16384!8i8192?entry=ttu&g_ep=EgoyMDI1MDgyNS4wIKXMDSoASAFQAw%3D%3D">
                    11 Pacencia St, Tugatog, Malabon City
                </a>
            </p>
        </div>

        <div class="empty_box2"></div>

        <div class="time_oppening_container">
            <h4 class="Time_title" data-aos="fade-right" data-aos-duration="1000">Opening Hours</h4>
            <div class="time">
                <h6 class="text1" data-aos="fade-right" data-aos-duration="500">10:00 AM - 4:00 PM</h6>
                <h6 class="text2" data-aos="fade-right" data-aos-duration="500">Monday - Saturday</h6>
            </div>
        </div>
    </div>
</footer>
</body>
<script>
  AOS.init();
</script>
<script src ="Ourmission.js"></script>
</html>
