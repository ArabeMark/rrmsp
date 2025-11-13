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
    <title>Contact Us</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        * {
            --primary-color: #cd8c5f;
            --secondary-color: #ffffff;
            --text-color: #000000;
            --light-bg: #f5f5f5;
        }

        body {
            font-family: sans-serif;
            background-color: #E8E1D9;
            color: var(--text-color);
            line-height: 1.6;
            margin: 0px; 
            padding: 0px;
            overflow-x: hidden; 
            overflow-y: hidden;
        }

        .contact-section {
            max-width: 1000px;
            margin: 100px auto;
            padding: 30px;
            background-color: var(--light-bg);
            border-radius: 12px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
        }

        .section-title {
            text-align: center;
            color: var(--primary-color);
            font-size: 2.1em;
            margin-bottom: 30px;
            border-bottom: 3px solid var(--primary-color);
            padding-bottom: 10px;
        }

        .contact-content {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
            justify-content: space-between;
        }

        .contact-info, .map-container {
            flex: 1;
            min-width: 300px;
        }
        
        .info-group {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-top: 10px;
            padding-bottom: 10px;
            padding-left: 25px; 
            
            border-left: 5px solid var(--primary-color);
            background-color: var(--secondary-color);
            border-radius: 5px;
        }

        .info-icon {
            font-size: 1.3em;
            color: var(--primary-color);
            margin-right: 30px;
        }

        .info-details p {
            margin: 0;
            font-weight: 500;
        }

        .info-details strong {
            display: block;
            font-size: 1em;
            color: var(--text-color);
            margin-top: 3px;
            word-wrap: break-word;
        }
        
        /* Map Styling */
        .map-container {
            padding-left: 20px;
            border-left: 1px solid #ccc;
        }

        .map-container iframe {
            width: 100%;
            height: 400px;
            border: 5px solid var(--primary-color);
            border-radius: 8px;
            box-sizing: border-box; 
        }

        .map-container h3 {
            color: var(--primary-color);
            margin-top: 0;
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 5px;
            margin-bottom: 20px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .contact-content {
                flex-direction: column;
            }

            .map-container {
                padding-left: 0;
                border-left: none;
                padding-top: 20px;
                border-top: 1px solid #ccc; 
            }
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
 width: 85%;
 background-color: #fff;
 box-shadow: 0px 0px 10px;
 position: fixed;
 left: 80px;
 display: flex;
 justify-content:space-between;
 align-items: center;
 border-radius: 0px 0px 5px 5px;
 z-index: 2;
 top: 0px;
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
.Home_span{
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
.container_txt{
  position: relative;
  height: 600px;
  width: 100%;
  display: flex;
  justify-content: center;
  align-items: center;
  flex-direction: column;
}

.title{
   color: #fff;
   font-family: "Roboto", sans-serif;
   font-weight: 400px;
   font-size: 40px;
   position: absolute;
   width:650px;
   display: flex;
   text-align: center;
   opacity: 1;
}

 .button_container{
   position: absolute;
   top: 400px;
   left:41%;
   width: 500px;
   display: flex;
   text-align: center;
 }

 .bt_Adopt,.bt_Rehome{
  margin: 0px 5px;
  padding: 5px 25px;
  border: none;
  border-radius: 5px;
  color: #fff;
  cursor: pointer;
 }
 
 .bt_Adopt{
  border: 1px solid #fff;
  background: transparent;
  transition: 0.2s ease-in-out  ;
 }
 .bt_Adopt:hover{
  background-color: #fff;
  color: #000;
 }
 
 .bt_Adopt:active{
  opacity: 0.7;
 }

 .bt_Rehome{
  background-color: #CD8C5F;
  transition: 0.2s ease-in-out;
 }
 .bt_Rehome .Rehome_txt {
  color: #fff;
 }

 /**/

 section{
  width: 100%;
  display: flex;
  justify-content: space-around;
  align-items:center;
 }

  .p_txt{
  width: 400PX;
  animation: appear linear;
  animation-timeline: view(5%);
 }

 .Discription{
  height: 500px;
 }
.dcpt{
  height: 500px;
  clip-path: polygon(0 70%, 0 24%, 100% 0, 100% 81%);
}

.dcpt_image{
  position:static;
  z-index: 1;
}

.create_Container{
  background-color: #CD8C5F;
  background-position: center;
  background-size: cover;
  height: 100vh;
  width: 100%;
  clip-path: polygon(100% 0, 100% 70%, 50% 100%, 0 70%, 0 0); 
  position:absolute;
  opacity: 0.2;
}

 /*This is Our Table for creat free acount*/
 
 .Create_acc_container{
  height: 300px;
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-direction: column;
  background-image: url(../img/Other_pets_image.jpg);
  background-position: center;
  background-size: cover;
  clip-path: polygon(50% 0, 100% 50%, 100% 100%, 0 100%, 0 50%);
 }

 .cover_Creat_acc_container{
  background-color: #CD8C5F;
  background-position: center;
  background-size: cover;
  height: 100vh;
  width: 100%;
  clip-path: polygon(50% 0, 100% 50%, 100% 100%, 0 100%, 0 50%);
  position:absolute;
  opacity: 0.2;
  z-index: 0;
 }

 .Creat_acc{
  width:400px;
 }

 .Create_title,
 .Create_par,
 .Creat_par2,
 .Rgt_btn,
 .Register_btn{
  z-index: 1;
 }

 .Create_title{
  color: #fff;
  font-family: sans-serif;
  font-weight: bold;
  font-size: 25px;
 }

 .Create_par{
  color:#fff;
  margin-top: 20px;
 }

 .Creat_par2{
  color: #fff;
 }
.Par_cont{
  display: flex;
  justify-content: center;
  align-items: center;
  flex-direction: column;
  width:800px;
}
 .Rgt_btn{
  padding: 5px 20px;
  border: none;
  background-color: #CD8C5F;
  border-radius: 5px;
  cursor: pointer;
  transition: 0.2s ease-in-out;
  margin-top: 10px;
 }

.Rgt_btn:hover{
  background-color: #c77a3b;
}

 .Rgt_btn_st{
  color: #fff;
  font-size:15px;
  text-decoration: none;
 }
 
 .Rgt_btn_st:hover{
  color: #fff;
  background-color:#c77a3b;
 }


 /* Container_for_information*/

 .Container_for_information{
  height: 300px;
  width: 100%;
  background-color: #FFF;
  display: grid;
  grid-template-columns: 2.5fr 50px 2fr;
  grid-template-rows: 300px 300px 300px ;
  place-items:center;
 }

 .info_N_Add{
  height: 200px;
  width: 400px;
 }

 .Image_logo{
  border-radius: 50%;
  height: 60px;
  width: 60px;
 }

 .empty_box2{
  height: 260px;
  width: 3px;
  background-color: #6e6767;
 }

 .PhoneNum{
  margin-top: 20px;
  font-size:15px;
  color: #000;
 }

 .Address{
  margin-top: 5px;
  font-size:15px;
  font-weight:200px;
  color: #000;
 }

 .Link_address{
  text-decoration: none;
  color: #000;
  font-size:13px;
 }

 .Link_address:hover{
  color: rgb(122, 115, 115);
  text-decoration: underline;
 }

 /*This is our container for Time Opening*/

 .Time_title{
  color: #7a7777;
  font-size:30px;
 }

 .time{
  color: #000;
  font-size: 20px;
  padding: 20px 50px;
 }

 .text1,
 .text2{
  padding: 5px 0px;
 }

 .Adop_txt{
   color: #fff;
   padding: 2px 5px;
 }

.Adop_txt:hover{
   color: #000;
   background-color:#fff ;
  }
.Rehome_txt{
  color: #fff;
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
  color: #e06d33;
  cursor: pointer;
}

.dropdown-box .logout:hover {
  background: #f9f6f0;
}

    /* Flex layout for header to space elements properly */
    header .container {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0 30px;
    }

    /* Profile Dropdown Styling */
    .profile-menu {
      margin-left: 20px;
      margin-right: 15px;
      display: flex;
      align-items: center;
      position: relative;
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
      margin-left: 10px;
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
      z-index: 1;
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

    /* Popup Overlay for Logout Confirmation */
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
            <select class="How_to_help_selector" onchange="navigateToPage(this.value)">
              <option value="">How to help</option>
              <option value="../DonationFile/donation.php">Donation</option>
              <option value="../AdminFile/volunteer.php">Volunteer</option>
            </select>
          </li>
          <li><a href="../contact/contact.php"><span class="Home_span">Contact</span></a></li>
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

        

    <div class="contact-section">
        <h1 class="section-title">Contact Us</h1>
        <div class="contact-content">
            <div class="contact-info">
                <h2>Contact Information</h2>
                <div class="info-group">
                    <i class="fas fa-phone info-icon"></i>
                    <div class="info-details">
                        <p>Phone Number:</p>
                        <strong>09954274925</strong>
                    </div>
                </div>

                <div class="info-group">
                    <i class="fas fa-envelope info-icon"></i>
                    <div class="info-details">
                        <p>Email:</p>
                        <strong><a href="mailto:gjprias0618@gmail.com" style="color: var(--text-color); text-decoration: none;">gjprias0618@gmail.com</a></strong>
                    </div>
                </div>

                <div class="info-group">
                    <i class="fas fa-map-marker-alt info-icon"></i>
                    <div class="info-details">
                        <p>Address:</p>
                        <strong>11 Pacencia st, Tugatog Malabon City</strong>
                    </div>
                </div>

                <div class="info-group">
                    <i class="fas fa-clock info-icon"></i>
                    <div class="info-details">
                        <p>Opening Hours:</p>
                        <strong>10:00 AM - 4:00 PM</strong>
                        <p>Monday - Saturday</p>
                    </div>
                </div>

            </div>

            <div class="map-container">
                <h3>Find Us on the Map</h3>
                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3859.895043306621!2d120.96959627542!3d14.66189728583178!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3397b430e846f0f7%3A0x2fac92629386191a!2s11%20Pacencia%2C%20Manila%2C%20Metro%20Manila!5e0!3m2!1sen!2sph!4v1760189063789!5m2!1sen!2sph" 
                    width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                </iframe>
                <p style="text-align: center; color: #555;">Click the map for directions.</p>
            </div>
        </div>
    </div>
</body>
<script>
    const profileIcon = document.getElementById('profileIcon');
    const dropdownBox = document.getElementById('dropdownBox');
    const logoutBtn = document.getElementById('logoutBtn');
    const logoutPopup = document.getElementById('logoutPopup');
    const confirmLogout = document.getElementById('confirmLogout');
    const cancelLogout = document.getElementById('cancelLogout');

    if (profileIcon && dropdownBox) {
      profileIcon.addEventListener('click', (e) => {
        e.stopPropagation();
        dropdownBox.style.display = dropdownBox.style.display === 'block' ? 'none' : 'block';
      });
      document.addEventListener('click', (e) => {
        if (!e.target.closest('.profile-menu')) dropdownBox.style.display = 'none';
      });
    }

    if (logoutBtn) logoutBtn.addEventListener('click', () => logoutPopup.style.display = 'flex');
    if (confirmLogout) confirmLogout.addEventListener('click', () => window.location.href = "../loginFile/logout.php");
    if (cancelLogout) cancelLogout.addEventListener('click', () => logoutPopup.style.display = 'none');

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

        // For "How to help" dropdown
    function navigateToPage(value) {
      if (value) window.location.href = value;
    }
</script>
</html>