<?php
session_start();
// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? htmlspecialchars($_SESSION['username']) : '';
$email = $isLoggedIn && isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : '';
$role = $isLoggedIn && isset($_SESSION['role']) ? $_SESSION['role'] : '';

// --- START DATABASE CONNECTION & DATA FETCH (Integrated from animal.php) ---
$servername = "localhost";
$db_username = "root"; 
$db_password = ""; 
$dbname = "rrmsp_db"; 

// Create connection
$conn = new mysqli($servername, $db_username, $db_password, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database Connection failed: " . $conn->connect_error);
    $pets_data = []; // Initialize empty array if connection fails
    $db_error = "We are currently experiencing a system issue. Please try again later.";
} else {
    // FETCH DATA FOR PET CARDS (Selecting all needed fields)
    $pets_data = [];
    $sql_pets = "SELECT PetID, PetName, Species, Breed, Gender, Age, CurrentStatus, IntakeDate, PhotoPath FROM Pets";
    $result_pets = $conn->query($sql_pets);

    if ($result_pets && $result_pets->num_rows > 0) {
        while($row = $result_pets->fetch_assoc()) {
            // Placeholders for fields that might be missing in your Pets table
            $row['PetWeight'] = 'N/A'; // Placeholder
            $row['Location'] = 'Shelter'; // Placeholder
            $row['Description'] = 'A lovely pet awaiting a forever home.'; // Placeholder
            
            $pets_data[] = $row;
        }
    }
    // Close connection
    $conn->close();
}
// --- END DATABASE CONNECTION & DATA FETCH ---

// Handle logout (clears all session data, including guest status)
if (isset($_POST['logout'])) {
    session_destroy();
    // Redirect to a clean homepage after destroying session
    header("Location: ../HomeFile/Homepage.php"); 
    exit();
}

// Check if user is logged in or is a guest
$isLoggedIn = isset($_SESSION['user_id']);
$isGuest = isset($_SESSION['is_guest']) && $_SESSION['is_guest']; 

// Use this variable to decide whether to show profile icon or login button
$isSessionActive = $isLoggedIn || $isGuest; 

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
    $role = 'guest'; // Set role to 'guest' for menu logic
}

// ===========================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Pet Adoption</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* Adopt.css combined content starts here */
    *{
      padding: 0;
      margin: 0;
      box-sizing: border-box;
      font-family: "Poppins", sans-serif;
    }

    body{
      background-color: #E8E1D9;

    }
    /* (The rest of your CSS styles remain unchanged...) */
    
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
     z-index: 1;
    }

    nav,ul,li{
      display: flex;
      gap: 0px 20px;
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
      height: 36px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: 35px; /* Added from duplicated section */
      margin-right: 17px; /* Added from duplicated section */
      color: #CD8C5F; /* Added from duplicated section */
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

        /* Popup Overlay for Logout Confirmation */
        .popup-overlay {
          display: none;
          position: fixed;
          top: 0; left: 0;
          width: 100%; height: 100%;
          background: rgba(0,0,0,0.5);
          justify-content: center;
          align-items: center;
          /* ✅ THIS IS THE FIX YOU REQUESTED */
          z-index: 11000; 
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
        
        /* Styles for the new Login/Register modal */
        #loginRegisterPopup .popup {
          width: 340px;
        }
        #loginRegisterPopup .cancel {
          font-weight: normal;
        }
        
        
        /* This is style for Logo*/
        
        .search-box {
          width: 350px;
          margin: 10px auto;
          border-radius: 10px;
          padding: 20px;
          color: #fff;
          position: fixed;
          z-index: 1;
          border: none;
          top: 60px;  
          left:10%;
        }

        .search-box select {
          width: 100%;
          padding: 10px;
          border-radius: 8px;
          font-size: 14px;
          appearance: none;
          background-color: #fff;
          color: #cd8c5f;
          cursor: pointer;
          font-weight: 600;
          transition: all 0.4s ease-in-out;
        }

        .card-grid {
          display: grid;
          grid-template-columns: repeat(4, 1fr);
          gap: 30px;
          max-width: 1200px;
          margin: 0 auto;
          padding: 135px 20px ;
          box-sizing: border-box;
        }

        .pet-card {
          background-color: white;
          border-radius: 15px;
          box-shadow: 0px 4px 12px rgba(0, 0, 0, 0.1);
          text-align: center;
          padding: 0;
          margin-top: 60px;
          width: 250px;
          margin-left: auto;
          margin-right: auto;
          position: relative;
          cursor: pointer;
          transition: transform 0.3s ease;
        }

        .pet-card:hover {
          transform: scale(1.05);
          box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .pet-card img {
          width: 200px;
          height: 180px;
          object-fit: cover;
          border-radius: 8px;
          margin-top: -40px;
          background-color: white;
          box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.1);
          transition: transform 0.3s ease;
        }

        .pet-card img.zoomed {
          transform: scale(1.1);
          box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
        }

        .details-panel {
          position: fixed;
          top: 200px;
          left: 17%;
          width: 820px;
          height: 380px;
          background-color: white;
          border-radius: 20px;
          box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
          padding: 20px;
          z-index: 10000; /* This is why the modal needed a higher z-index */
          display: none;
          flex-direction: row;
          gap: 30px;
        }

        #closeDetails {
          position: absolute;
          top: 15px;
          right: 15px;
          background: #cd8c5f;
          color: white;
          border: none;
          border-radius: 50%;
          width: 30px;
          height: 30px;
          font-size: 20px;
          line-height: 28px;
          cursor: pointer;
          font-weight: bold;
          box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
          transition: background-color 0.3s ease;
          z-index: 10;
        }

        #closeDetails:hover {
          background-color: #a36f46;
        }

        .details-image-container img {
          width: 350px;
          height: 320px;
          margin-left: 20px;
          margin-top: 10px;
          object-fit: cover;
          border-radius: 20px;
          transition: transform 0.3s ease;
          cursor: pointer;
        }

        .details-info {
          color: #504139;
          margin-top: 25px;
          margin-left: 10px;
          flex: 1;
          font-size: 16px;
          min-width: 280px;
        }

        .details-info h2 {
          margin-top: 0;
          color: #cd8c5f;
        }

        .details-info p {
          margin: 8px 0;
          font-weight: 600;
        }
        #detailsDescription {
          margin-top: 20px; 
          margin-bottom: 20px; 
        }

        .details-info .apply-btn {
          padding: 10px 20px;
          font-size: 16px;
          border-radius: 10px;
          display: inline-block;
          margin: 8px auto 0;
          max-width: 1200px;
          background-color: #c48b5f;
          color: white;
          font-weight: 700;
          transition: 0.3s ease;
        }

        .details-info .apply-btn:hover {
          background-color: #a36f46;
        }

        #overlay {
          position: fixed;
          top: 0;
          left: 0;
          width: 100vw;
          height: 100vh;
          justify-content: center;
          backdrop-filter: blur(5px);
          background: rgba(255, 255, 255, 0.3);
          z-index: 9000; /* This is behind the details panel */
          display: none ;
        }

        .container_details-panel{
          height: 100vh;
          width: 100%;
          display: flex;
          justify-content: center;
          align-items: center;
        }

        @media (max-width: 1024px) {
          .card-grid {
            grid-template-columns: repeat(3, 1fr);
          }

          .navbar {
            margin: 0 40px;
            padding: 15px 20px;
          }

          .details-panel {
            flex-direction: column;
            align-items: center;
            gap: 15px;
            right: auto;
            left: 50%;
            transform: translateX(-50%);
            width: 90vw;
          }

          .details-image-container img {
            width: 90vw;
            height: auto;
            margin-left: 0;
            margin-top: 0;
          }

          .details-info {
            min-width: auto;
            width: 90vw;
            text-align: center;
          }
        }

        @media (max-width: 768px) {
        .card-grid {
            grid-template-columns: repeat(2, 1fr);
        }

          .navbar {
            margin: 0 20px;
            flex-wrap: wrap;
            padding: 15px 15px;
            border-radius: 0;
        }

          .nav-center {
            justify-content: center;
            width: 100%;
            gap: 15px;
            margin-top: 10px;
        }

          .nav-right {
            width: 100%;
            justify-content: center;
            margin-top: 10px;
        }
        .nav-left img {
            height: 50px;
            border-radius: 50%;
        }
          .search-box {
            width: 90%;
          }
        }

        @media (max-width: 480px) {
        .card-grid {
            grid-template-columns: 1fr;
            gap: 20px;
            padding: 10px;
        }

        .navbar {
            margin: 0 10px;
        }

        .navbar a,
        .navbar .btn {
            font-size: 14px;
            padding: 8px 10px;
        }

        .nav-center {
            gap: 10px;
        }

        .search-box {
            width: 95%;
            padding: 10px;
          }
        }

    .How_to_help_selector{
      border: none;
    }
    
    /* End of Adopt.css combined content */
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
                <a href="../loginFile/login.php?guest=true">Full Access<span>Register to access all features</span></a> 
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

  <div class="popup-overlay" id="loginRegisterPopup">
    <div class="popup">
      <h3 style="font-size: 18px;">Login Required</h3>
      <p style="margin: 15px 0; font-size: 14px; color: #555;">
        You must be logged in to apply for adoption. Please log in or create an account.
      </p>
      <button class="confirm" id="popupLoginBtn" style="width: 120px; margin-right: 10px; font-weight: bold;">Log In</button>
      <button class="confirm" id="popupRegisterBtn" style="width: 120px; background-color: #a36f46; font-weight: bold;">Register</button>
      <button class="cancel" id="popupCancelBtn" style="margin-top: 15px; background: none; color: #888; width: 100%; padding: 5px;">Cancel</button>
    </div>
  </div>

  </header>
    
  <div class="search-box">
  <select id="categorySelect">
    <option value="all">Select Pet Category</option>
    <option value="dog">Dog</option>
    <option value="cat">Cat</option>
  </select>
  </div>

  <div class="card-grid">
  <?php if (!empty($pets_data)): ?>
    <?php foreach ($pets_data as $pet): 
        // Data mapping
        $category = strtolower($pet['Species']); // used for filtering: dog, cat, other
        $name = htmlspecialchars($pet['PetName']);
        $breed = htmlspecialchars($pet['Breed']);
        $gender = htmlspecialchars($pet['Gender']);
        $age = htmlspecialchars($pet['Age']);
        $location = htmlspecialchars($pet['Location']); // Placeholder data
        $weight = htmlspecialchars($pet['PetWeight']); // Placeholder data
        $intake = htmlspecialchars($pet['IntakeDate']);
        $description = htmlspecialchars($pet['Description']); // Placeholder data
        
        $db_image_path = htmlspecialchars($pet['PhotoPath']); 
        
        // --- IMAGE PATH FIX: CORRECTED FOR 'img/' FOLDER ---
        $image_filename = basename($db_image_path); 
        $image_src = "../img/" . $image_filename; 

        if (!file_exists($image_src) || is_dir($image_src)) {
            $image_src = '../img/default_paw.png'; // Fallback
        }
        // --- END IMAGE PATH FIX ---

        // Determine adoptable status
        $isAdoptable = ($pet['CurrentStatus'] === 'Available for Adoption') ? 'yes' : 'no';
    ?>
        <div class="pet-card" 
            data-pet-id="<?= $pet['PetID'] ?>" data-category="<?= $category ?>" 
            data-name="<?= $name ?>" 
            data-breed="<?= $breed ?>" 
            data-gender="<?= $gender ?>" 
            data-weight="<?= $weight ?>" 
            data-age="<?= $age ?>" 
            data-location="<?= $location ?>" 
            data-intake="<?= $intake ?>" 
            data-description="<?= $description ?>" 
            data-image="<?= $image_src ?>" 
            data-adoptable="<?= $isAdoptable ?>">
            <img src="<?= $image_src ?>" alt="<?= $name ?>" />
            <h3><?= $name ?></h3>
            <p><?= $gender ?> · <?= $age ?></p>
        </div>
    <?php endforeach; ?>
  <?php elseif (isset($db_error)): ?>
    <div style="grid-column: 1 / -1; text-align: center; padding: 50px;">
        <p style="color: red; font-weight: bold;"><?= $db_error ?></p>
    </div>
  <?php else: ?>
    <div style="grid-column: 1 / -1; text-align: center; padding: 50px;">
        <p>No pets are currently available for adoption.</p>
    </div>
  <?php endif; ?>
</div>

  <div id="overlay">

  <div class="container_details-panel">
      <div class="details-panel" id="detailsPanel">
    <button id="closeDetails">&times;</button>
    <div class="details-image-container">
      <img id="detailsImage" src="../img/" alt="Pet" />
    </div>
    <div class="details-info">
      <h2 id="detailsName"></h2>
      <p><strong>Breed:</strong> <span id="detailsBreed"></span></p>
      <p><strong>Gender:</strong> <span id="detailsGender"></span></p>
      <p><strong>Weight:</strong> <span id="detailsWeight"></span></p> 
      <p><strong>Age:</strong> <span id="detailsAge"></span></p>
      <p><strong>Location:</strong> <span id="detailsLocation"></span></p>
      <p><strong>Intake Date:</strong> <span id="detailsIntake"></span></p>
      <p id="detailsDescription"></p>
      
      <div id="adoptionStatusContainer">
          </div>
      
      </div>
  </div>
  </div>
  </div>
</body>
<script>
  // --- Adopt.js combined content starts here ---
  const petCards = document.querySelectorAll('.pet-card');
  const detailsPanel = document.getElementById('detailsPanel');
  const closeDetailsBtn = document.getElementById('closeDetails');
  const overlay = document.getElementById('overlay');
  const detailsImage = document.getElementById('detailsImage');
  const detailsName = document.getElementById('detailsName');
  const detailsBreed = document.getElementById('detailsBreed');
  const detailsGender = document.getElementById('detailsGender');
  const detailsWeight = document.getElementById('detailsWeight'); 
  const detailsAge = document.getElementById('detailsAge');
  const detailsLocation = document.getElementById('detailsLocation');
  const detailsIntake = document.getElementById('detailsIntake');
  const detailsDescription = document.getElementById('detailsDescription');
  const adoptionStatusContainer = document.getElementById('adoptionStatusContainer'); 
  
  // Variables for the new Login/Register Modal
  const loginRegisterPopup = document.getElementById('loginRegisterPopup');
  const popupLoginBtn = document.getElementById('popupLoginBtn');
  const popupRegisterBtn = document.getElementById('popupRegisterBtn');
  const popupCancelBtn = document.getElementById('popupCancelBtn');


  // PHP variable embedded in JS to check login status
  const isLoggedIn = <?= $isLoggedIn ? 'true' : 'false' ?>;

  petCards.forEach(card => {
    card.addEventListener('click', () => {
      detailsPanel.style.display = 'flex';
      overlay.style.display = 'block';

      detailsImage.src = card.dataset.image;
      detailsImage.alt = card.dataset.name;
      detailsName.textContent = card.dataset.name;
      detailsBreed.textContent = card.dataset.breed;
      detailsGender.textContent = card.dataset.gender;
      detailsWeight.textContent = card.dataset.weight; 
      detailsAge.textContent = card.dataset.age;
      detailsLocation.textContent = card.dataset.location;
      detailsIntake.textContent = card.dataset.intake;
      detailsDescription.textContent = card.dataset.description;

      const isAdoptable = card.dataset.adoptable === 'yes';
      const petId = card.dataset.petId; 
      
      if (isAdoptable) {
        let adoptLinkHtml = '';
        
        // Check login status before showing the button
        if (isLoggedIn) {
            // Logged In: Direct link to apply.php with PetID
            adoptLinkHtml = `<a href="apply.php?pet_id=${petId}" class="apply-btn">Apply to Adopt</a>`;
        } else {
            // Guest/Logged Out: Button to trigger JS function
            adoptLinkHtml = `<a href="#" class="apply-btn" id="guestApplyBtn">Apply to Adopt</a>`; 
        }
        adoptionStatusContainer.innerHTML = adoptLinkHtml;
        
        // Add event listener for Guest/Logged Out users
        if (!isLoggedIn) {
            const guestApplyBtn = document.getElementById('guestApplyBtn');
            if (guestApplyBtn) {
                guestApplyBtn.addEventListener('click', (e) => {
                    e.preventDefault(); // Stop page from jumping
                    
                    // Show the Login/Register modal
                    loginRegisterPopup.style.display = 'flex'; 
                });
            }
        }
        
      } else {
        adoptionStatusContainer.innerHTML = '<p style="color: #cd8c5f; font-weight: bold; margin-top: 40px; text-align: left;">This pet is currently not available for adoption.</p>';
      }
    });
  });

  // CLose button functionality
  closeDetailsBtn.addEventListener('click', () => {
    detailsPanel.style.display = 'none';
    overlay.style.display = 'none';
  });

  // Event listeners for the new Login/Register modal buttons
  if(loginRegisterPopup) {
      popupLoginBtn.addEventListener('click', () => {
          window.location.href = '../loginFile/login.php';
      });
      popupRegisterBtn.addEventListener('click', () => {
          // Assuming register.php is in the same folder as login.php
          window.location.href = '../loginFile/register-process.php'; 
      });
      popupCancelBtn.addEventListener('click', () => {
          loginRegisterPopup.style.display = 'none';
      });
  }

  // Redirect based on role
      function goToDashboard() {
        const userRole = "<?= $role ?>";

        if (userRole === "admin") {
          window.location.href = "../AdminFile/admin.php";
        } else if (userRole === "volunteer") {
          window.location.href = "../volunteer-dashboard/volunteer-dashboard.php";
        } else {
          // If not logged in, go to homepage
          window.location.href = "../HomeFile/Homepage.php";
        }
      }

  // --- LOGOUT POPUP ---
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
  
  // --- FILTER BY CATEGORY (from script block in Adopt.php) ---
  const categorySelect = document.getElementById('categorySelect');

  if (categorySelect) {
    const petCards = document.querySelectorAll('.pet-card');

    categorySelect.addEventListener('change', () => {
      const selectedCategory = categorySelect.value.toLowerCase();

      petCards.forEach(card => {
        const cardCategory = card.dataset.category.toLowerCase();

        if (selectedCategory === 'all') {
          card.style.display = 'block';
        } else if (cardCategory === selectedCategory) {
          card.style.display = 'block';
        } else {
          card.style.display = 'none';
        }
      });
    });
  }

  function navigateToPage(value) {
      if (value) {
          window.location.href = value;
      }
  }
  
</script>
</html>