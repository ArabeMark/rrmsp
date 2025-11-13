<?php
// Tiyakin na simulan ang session sa pinaka-una bago mag-output ng kahit ano
session_start();

// --- DATABASE CONNECTION AND DATA RETRIEVAL ---

// 1. Connection Variables (Update if your XAMPP setup is different)
$servername = "localhost";
$username = "root";       // Default XAMPP MySQL user
$password = "";           // Default XAMPP MySQL password (empty)
$dbname = "rrmsp_db";      // 🚨 VERIFY THIS: Database we created. Must match your MySQL DB name 🚨

// 2. Establish the Connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    // Stop execution and display error if connection fails
    die("Connection failed: " . $conn->connect_error);
}

// 3. Define the Caretaker (Kukuha sa Session ng totoong nakalog-in na user)
if (isset($_SESSION['username'])) {
    $caretakerName = $_SESSION['username'];
} else {
    // 🚨 WALANG NAKALOG-IN: Magtatapos ang script at ire-redirect sana sa login page.
    // Para sa debugging: Ipakita ang error sa dashboard
    $caretakerName = 'NO USER SESSION FOUND'; 
    // Recommended action: header('Location: login.html'); exit;
}

// 4. Fetch Caretaker Profile Data
$profile_sql = "SELECT * FROM user_access_db WHERE username = ?";
$stmt_profile = $conn->prepare($profile_sql);
$stmt_profile->bind_param("s", $caretakerName); 
$stmt_profile->execute();
$profile_result = $stmt_profile->get_result();
$profile = $profile_result->fetch_assoc();

if ($profile) {
    // Escape output for safety (XSS prevention)
    $caretakerName = htmlspecialchars($profile['username']);
    $caretakerEmail = htmlspecialchars($profile['email']);
    $caretakerContact = htmlspecialchars($profile['contact_number']);
    $registrationDate = htmlspecialchars($profile['created_at']);
    // Fallback if the caretaker isn't found sa database
    $approvalDate = 'N/A'; // Assuming 'approvalDate' is not in user_access_db
} else {
    // Fallback if the caretaker isn't found sa database
    $caretakerEmail = 'N/A';
    $caretakerContact = 'N/A';
    $registrationDate = 'N/A';
    $approvalDate = 'N/A';
}

// 5. Fetch Daily Caretaking Data
// Ginamit ang dailycaretaking table at CaretakerAssigned column
$tasks_sql = "SELECT * FROM dailycaretaking WHERE CaretakerAssigned = ? ORDER BY DailyRecordID ASC";
$stmt_tasks = $conn->prepare($tasks_sql);
// Tandaan: Ang username na nasa session ay ginagamit para i-filter ang CaretakerAssigned
$stmt_tasks->bind_param("s", $caretakerName); 
$stmt_tasks->execute();
$tasks_result = $stmt_tasks->get_result();

// Fetch all results into the $tasks array
$tasks = $tasks_result->fetch_all(MYSQLI_ASSOC);

$conn->close();

// 6. PHP helper function to generate the status button HTML (BINAGO DITO: 'status' - lowercase)
function get_status_button_html($task) {
    // BINAGO: Ginamit ang 'status' (lowercase) at 'DailyRecordID'
    $status = $task['status'];
    $taskId = $task['DailyRecordID']; 
    
    if ($status === 'Done') {
        return '<button class="status-button status-done" disabled>Done</button>';
    } else if ($status === 'Working') {
        // Corrected JS call: passes the taskId
        return "<button class=\"status-button status-working\" onclick=\"updateStatus(this, 'Done', {$taskId})\">Working</button>";
    } else { // Not Started
        // Corrected JS call: passes the taskId
        return "<button class=\"status-button status-not-started\" onclick=\"updateStatus(this, 'Working', {$taskId})\">Start</button>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Caretaker Dashboard</title>
    
    <style>
        /* --- CSS STYLES ARE INCLUDED HERE (NO CHANGES) --- */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: Arial, sans-serif;
        }
        
        /* Main Content Area */
        .main {
            display: block;
            background: #f9f7f6;
            min-height: 100vh;  
            padding: 30px;
            padding-top: 10px;
            color: #2f2f2f;
            margin-left: 70px; /* Starting position for collapsed sidebar */
            transition: margin-left 0.4s ease;
        }

        /* Homepage and Section Titles */
        .hp, .section {
            margin-top: 70px;
            padding: 10px;
        }

        .hp h2 {
            text-align: center;
            font-size: 28px;
        }

        /* Navbar */
        .navbar {
            position: fixed;
            top: 0;
            left: 70px;
            right: 0;
            height: 70px;
            background-color: transparent;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 30px;
            z-index: 999;
            transition: left 0.4s ease;
        }

        .profile {
            display: flex;
            font-size: 30px; 
            align-items: center;
            gap: 10px;
            color: #cd8c5f;
            flex-direction: row-reverse;
            margin-left: auto;
            border-radius: 50%;
        }
        .profile span {
            display: flex;
            font-size: 16px;
            color: #2f2f2f;
            align-items: center;
            font-weight: bold; 
        }
        
        /* Sidebar */
        .sidebar {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: fixed; 
            top: 0;
            left: 0;
            width: 260px;
            height: 100vh;
            background-color: #cd8c5f;
            color: white;
            padding: 12px;
            z-index: 1000;
            overflow: hidden;
            transition: all 0.3s ease-in-out;
            transform: translateX(0);
        }    
        .sidebar.collapsed {
            width: 70px; 
        }
        .sidebar.collapsed .label {
            display: none;
            pointer-events: none;
        }

        .sidebar ul {
            list-style: none;
            margin-top: 40px;
            width: 100%;
            display: flex;
            flex-direction: column;
            min-height: calc(100vh - 160px);
        }
        .sidebar ul li {
            margin: 25px 0;
            cursor: pointer;
            padding: 20px 10px;
            min-width: 30px;
            height: 10px;
            border-radius: 6px;
            font-size: 14px;
            color: white; 
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 5px;
            white-space: nowrap;
            padding-left: 13px;
            transition: background-color 0.3s ease;
        }

        .sidebar ul li.active {
            background-color: white;
            color: #cd8c5f;
            border-radius: 6px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            font-weight: bold;
            transition: background-color 0.5s ease, color 0.4s ease;
        }

        .sidebar ul li:hover {
            background-color: white;
            color: #cd8c5f;
            border-radius: 6px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            font-weight: bold;
            transition: background-color 0.5s ease, color 0.4s ease;
        }

        #profileSettingsBtn {
            margin-top: auto; 
            margin-bottom: 0;
        }

        /* Logout */
        .logout-btn-li {
            display: flex;
            margin-top: 0px;
            margin-bottom: 10px; 
            padding: 20px 10px;
            width: 100%;
            background: transparent;
            color: #ffffff;
            gap: 20px;
            border: none;
            cursor: pointer;
            border-radius: 6px;
            font-size: 14px;
            user-select: none;
            text-align: left;
            white-space: nowrap;
            font-weight: normal;
            transition: all 0.3s ease;  
        }

        .logout-btn-li i {
            font-size: 20px; 
            margin-right: 5px;
        }

        .logout-btn-li:hover, .logout-btn-li.active {
            background-color: white;  
            color: #cd8c5f;
            font-weight: bold;
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        /* Logout collapsed style */
        .sidebar.collapsed .logout-btn-li span {
            display: none;
        }

        .sidebar.collapsed .logout-btn-li {
            padding-left: 16px;
            justify-content: center;
        }
        
        .sidebar ul li i {
            font-size: 20px; 
            margin-right: 5px;
            align-items: center;
        }
        .sidebar.collapsed .logo-text,
        .sidebar.collapsed .label,
        .sidebar.collapsed .logout-btn-li span {
            display: none;
        }
        .sidebar-toggle {
            font-size: 20px;     
            cursor: pointer;
            color: white;
            user-select: none;
            margin: 0;
            margin-top: 10px;
            padding: 12px;
            border-radius: 6px;
            transition: transform 0.4s ease;
        }
        .sidebar-toggle:hover {
            background: rgba(198, 198, 198, 0.073);
        }
        
        .sidebar.collapsed .sidebar-toggle {
            transform: translate(-35px, 60px);
        }
        
        .logo-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            margin-bottom: 10px;
            margin-top: 5px;
            padding-bottom: 5px;
            white-space: nowrap;
        }
        
        .sidebar:not(.collapsed) .logo-header {
            border-bottom: 2px solid rgba(255, 255, 255, 0.4);
        }

        /* Logo */
        .logo-box {
            display: flex;
            align-items: center;
            width: 100%;
        }
        .logo-box img {
            width: 30px;
            height: 30px;
            object-fit: contain;
            margin-left: 8px;
            margin-top: 4px;
            border-radius: 50%;
        }
        .logo-text h2 {
            color: rgba(255, 255, 255, 0.7);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            flex-direction: column;
            margin-top: 6px;
            margin-right: 0; 
            margin-left: 15px;
            text-shadow: 2px 2px 3px rgba(0, 0, 0, 0.3);
            white-space: nowrap;
        }
        .supremo { font-weight: bold; }
        .furbabies { font-weight: 300; letter-spacing: 1px; }
        
        /* Modal styles (Logout Modal only) */
        .modal {
            display: none;                  
            position: fixed;
            z-index: 2000;                  
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4); 
            padding-top: 80px;              
        }

        .modal-content {
            background: #fff;
            margin: auto;
            padding: 15px;
            border-radius: 12px;
            width: 90%;
            max-width: 420px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
        }

        .modal-header {
            font-size: 18px;
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 10px;
        }

        .modal-content p {
            margin-bottom: 20px;
            font-size: 14px;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;  
        }

        .btn-cancel {
            background: #ccc;
            border: none;
            padding: 8px 14px;
            border-radius: 5px;
            cursor: pointer;
        }

        .btn-confirm {
            background: #cd8c5f;
            border: none;
            color: white;
            padding: 8px 14px;
            border-radius: 5px;
            cursor: pointer;              
        }
        
        /* New & Modified Styles for the Caretaking Section (Table View) */
        
        .dashboard-header {
            font-size: 28px;
            margin-bottom: 20px;
            font-weight: bold;
            color: #333;
        }

        /* Top Row - Search, Tabs, and Button Container */
        .controls-container {
            display: flex;
            justify-content: flex-start;
            align-items: flex-end;
            margin-bottom: 20px;
            flex-wrap: wrap; 
        }

        /* Search and Dropdown Group - COMBINED BOX STYLING */
        .search-filter-group {
            display: flex;
            flex-grow: 1; 
            max-width: 550px;
            margin-bottom: 10px;
        }

        .search-filter-group input[type="search"] {
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-right: none;
            border-radius: 4px 0 0 4px;
            font-size: 14px;
            height: 38px;
            flex-grow: 1;
        }
        
        .search-filter-group select {
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 0 4px 4px 0;
            font-size: 14px;
            height: 38px;
            min-width: 150px;
            background-color: #f0f0f0;
        }
        
        /* Table Styles */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .data-table th, .data-table td {
            padding: 12px 10px;
            text-align: center;
            border: 1px solid #e0e0e0;
            font-size: 14px;
        }
        
        .data-table th {
            background-color: #cd8c5f; 
            color: white;
            letter-spacing: 0.5px;
            font-weight: bold;
        }
        
        /* Style for Time Header Rows */
        .time-header th {
            background-color: #f0e0d5; 
            color: #5d4037;
            text-align: left;
            padding-left: 20px;
            font-size: 16px;
        }
        
        .data-table tr:nth-child(even) {
            background-color: #f7f7f7; 
        }
        
        /* The header rows should not change background based on odd/even index */
        .data-table tr.time-header:nth-child(even) {
            background-color: #f0e0d5; 
        }

        .data-table tr.time-header:hover,
        .data-table tr:hover {
            background-color: #f0f0f0;
        }
        
        /* Status Cell and Buttons */
        .status-cell {
            white-space: nowrap;
        }
        
        .status-button {
            border: none;
            padding: 5px 10px;
            margin: 2px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            font-size: 12px;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* Status colors */
        .status-not-started {
            background-color: #f0ad4e; /* Orange/Warning */
            color: white;
        }
        .status-working {
            background-color: #337ab7; /* Blue/Primary */
            color: white;
        }
        .status-done {
            background-color: #5cb85c; /* Green/Success */
            color: white;
        } 

        .status-button:hover {
            opacity: 0.8;
        }
        
        /* Profile Section Styles */
        .profile-form-group {
            margin-bottom: 20px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-top: 20px;
            background-color: white;
        }
        
        .profile-form-group > label { 
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
            color: #cd8c5f;
        }
        
        .contact-details-group label {
            display: block;
            font-weight: normal;
            margin-bottom: 3px;
            color: #555;
            font-size: 14px;
        }
        
        .profile-form-group input[type="text"],
        .profile-form-group input[type="password"],
        .profile-form-group input[type="email"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 16px;
            margin-top: 5px;
        }

        .profile-form-group input[readonly] {
            background-color: #eee; 
            border-color: #ddd; 
            cursor: default;
            color: #777;
        }
        
        .profile-form-group .date-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 0;
            font-size: 14px;
            color: #555;
        }
        
        .profile-form-group .date-info i {
            color: #cd8c5f;
        }

        /* Responsive */
        @media (max-width: 768px) {
            
            .sidebar:not(.collapsed) {
                width: 70px;
                transform: translateX(0); 
            }
            .sidebar:not(.collapsed) .label {
                display: none;
                pointer-events: none;
            }
            .sidebar:not(.collapsed) .logo-text,
            .sidebar:not(.collapsed) .logout-btn-li span { 
                display: none;
            }
            .sidebar:not(.collapsed) .sidebar-toggle {
                transform: translate(-35px, 60px);
            }
            .sidebar:not(.collapsed) .logo-header {
                border-bottom: none;
            }

            
            .main, .navbar {
                margin-left: 70px !important;
                left: 70px !important; 
            }
            
            .profile span {
                display: none;
            }
            
            .controls-container {
                flex-direction: column;
                align-items: stretch;
            }
            .search-filter-group {
                width: 100%;
                max-width: none;
                margin-bottom: 15px;
                order: 1; 
            }
        }

        @media (max-width: 480px) {
            .main {
                padding: 15px; 
                padding-top: 10px;
            }
            
            .hp h2, .section h2 {
                font-size: 1.5em; 
            }
            
            .profile {
                font-size: 24px;
                margin-right: 0;
            }
            
            .data-table {
                font-size: 12px;
                display: block;
                overflow-x: auto; 
                white-space: nowrap;
            }
            
            .data-table th, .data-table td {
                padding: 8px 10px; 
            }
            
            .modal-content {
                width: 95%;
                margin-top: 20%;
            }

            .profile-form-group {
                padding: 10px;
            }
            .profile-form-group input {
                font-size: 14px !important;
            }
        }
        /* [START] NEW STYLES for Photo Grid Gallery (Boxy 4x2 Grid) */

        .gallery-container {
            padding: 20px 0;
            max-width: 1200px;
            margin: 0 auto;
        }

        .photo-grid {
            /* 4 columns by default on large screens */
            display: grid;
            grid-template-columns: repeat(4, 1fr); 
            gap: 20px; /* Slightly increased gap for better separation */
        }

        .photo-item {
            position: relative;
            overflow: hidden;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15); /* Stronger box shadow */
            transition: transform 0.3s ease-in-out;
            cursor: pointer;
            
            /* Boxy effect: Using padding-top trick for aspect ratio */
            padding-top: 100%; /* Makes the height equal to the width (Square) */
        }
        
        .photo-item img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%; /* Occupy the full square container */
            object-fit: cover;
            display: block;
            transition: opacity 0.3s;
        }
        
        .photo-item:hover {
            transform: scale(1.05); 
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3); /* Stronger hover shadow */
            z-index: 5;
        }
        
        /* Hover Overlay Animation */
        .photo-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(205, 140, 95, 0.95); /* A bit more opaque */
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            opacity: 0; 
            transition: opacity 0.5s ease-in-out; 
            padding: 15px; /* Increased padding */
            text-align: center;
        }

        .photo-item:hover .photo-overlay {
            opacity: 1;
        }
        
        .photo-overlay h3 {
            margin: 0;
            font-size: 1.3em; /* Slightly larger font */
            margin-bottom: 5px;
            transform: translateY(15px); 
            transition: transform 0.5s ease;
            font-weight: bold;
        }
        
        .photo-overlay p {
            font-size: 0.9em; /* Slightly larger font */
            transform: translateY(15px); 
            transition: transform 0.5s ease 0.1s; 
        }
        
        /* Slide-up effect on hover */
        .photo-item:hover .photo-overlay h3,
        .photo-item:hover .photo-overlay p {
            transform: translateY(0);
        }

        /* [END] NEW STYLES for Photo Grid Gallery */


        /* Resposive */
        @media (max-width: 1024px) {
            .photo-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            .photo-item {
                 padding-top: 100%;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar:not(.collapsed) {
                width: 70px;
                transform: translateX(0); 
            }
            .main, .navbar {
                margin-left: 70px !important;
                left: 70px !important; 
            }
            
            .profile span {
                display: none;
            }

            .photo-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
        }

        @media (max-width: 480px) {
            .main {
                padding: 15px; 
                padding-top: 10px;
            }

            .photo-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            .photo-item {
                 padding-top: 75%;
            }
            
        }

    </style>
</head>
<body>
    <div class="navbar" id="headerBar">
        <div class="profile">
            <span>
                <?php echo $caretakerName; ?>
            </span>
            <i class="fa-solid fa-user-circle"></i>
        </div>
    </div>

    <div class="sidebar collapsed" id="sidebar">
        <div class="logo-header">
            <div class="logo-box">
                <img src="logo (1).jpeg" alt="logo" /> 
                <div class="logo-text">
                    <h2><span class="supremo">Supremo</span> <span class="furbabies">Furbabies</span></h2>
                </div>
            </div>
            <div class="sidebar-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </div>    
        </div>
        <ul>
            <li onclick="showSection(event, 'homePage')" class="active">
                <i class="fa-solid fa-house"></i> <span class="label">Home</span>
            </li>
            <li onclick="showSection(event, 'schedulesTasks')">
                <i class="fa-solid fa-clipboard-list"></i> <span class="label">Caretaking Schedule</span>
            </li>
            
            <li id="profileSettingsBtn" onclick="showSection(event, 'profileSettings')">
                <i class="fa-solid fa-gear"></i> <span class="label">Account Details</span>
            </li>
        
            <li id="logoutBtn" class="logout-btn-li">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </li>
        </ul>
    </div>

    <div class="main" id="mainContent">
        <div class="hp" id="homePage">
            <h2>Welcome, <?php echo $caretakerName; ?>!</h2>

            <div class="gallery-container">
                <div class="photo-grid">
                    
                    <div class="photo-item">
                        <img src="img/1.jpg" alt="Volunteer bonding with dog" />
                        <div class="photo-overlay">
                            <h3>Affection and Care</h3>
                            <p>Every dog deserves love and attention.</p>
                        </div>
                    </div>
                    
                    <div class="photo-item">
                        <img src="img/6.jpg" alt="Dogs eating indoors" />
                        <div class="photo-overlay">
                            <h3>Full Bowls</h3>
                            <p>Ensuring every furbaby is well-fed and healthy.</p>
                        </div>
                    </div>
                    
                    <div class="photo-item">
                        <img src="img/3.jpg" alt="Street feeding outreach" />
                        <div class="photo-overlay">
                            <h3>Community Outreach</h3>
                            <p>Reaching out to dogs in need outside the shelter.</p>
                        </div>
                    </div>

                    <div class="photo-item">
                        <img src="img/4.jpg" alt="Volunteer interacting with dogs" />
                        <div class="photo-overlay">
                            <h3>Outdoor Playtime</h3>
                            <p>Socialization and exercise are crucial for their well-being.</p>
                        </div>
                    </div>
                    
                    <div class="photo-item">
                        <img src="img/5.jpg" alt="Dogs waiting patiently for food" />
                        <div class="photo-overlay">
                            <h3>Patience is a Virtue</h3>
                            <p>Waiting excitedly for their turn to eat!</p>
                        </div>
                    </div>
                    
                    <div class="photo-item">
                        <img src="img/2.jpg" alt="Volunteer taking care of small dog" />
                        <div class="photo-overlay">
                            <h3>Gentle Handling</h3>
                            <p>Providing specialized care for our smaller rescues.</p>
                        </div>
                    </div>
                    
                    <div class="photo-item">
                        <img src="img/7.jpg" alt="Group of dogs waiting" />
                        <div class="photo-overlay">
                            <h3>Group Feeding</h3>
                            <p>Organized meal times to maintain order and harmony.</p>
                        </div>
                    </div>
                    
                    <div class="photo-item">
                        <img src="img/8.jpg" alt="Other pets (cat or kitten)" />
                        <div class="photo-overlay">
                            <h3>Other Furbabies</h3>
                            <p>Our commitment extends to other rescued animals too!</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        
        <div id="schedulesTasks" class="section" style="display: none;">
            <div id="caretakingDashboard">
                <h2 class="dashboard-header">Today's Caretaking Schedule</h2>

                <div class="controls-container">
                    
                    <div class="search-filter-group">
                        <input type="search" placeholder="Search Pet ID, Name, or Caretaker" id="petSearch" />
                        <select id="sortFilter">
                            <option value="All">All</option>
                            <option value="NameAsc">Pet Name (A-Z)</option> 
                            <option value="NameDesc">Pet Name (Z-A)</option>
                            <option value="Done">Done</option>
                            <option value="Working">Working</option>
                            <option value="Not Started">Starting</option>
                        </select>
                    </div>
                    
                </div>

                <div id="dailyRecordsTable">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Pet ID / Name</th>
                                <th>Caretaker Assigned</th>
                                <th>Feeding Schedule</th>
                                <th>Exercise / Walk Schedule</th>
                                <th>Medical Needs</th>
                                <th>Hygiene</th>
                                <th>Behavior Notes</th>
                                <th>Status</th> 
                            </tr>
                        </thead>
                        <tbody id="caretakingTableBody">
                            <?php 
                                // Inalis ang Time Grouping logic dahil walang time_group ang dailycaretaking table
                                $original_index = 0;
                                // $tasks contains the data fetched from the dailycaretaking table
                                foreach ($tasks as $task) {
                                    
                                    // Gumamit ng dummy time-group dahil wala ito sa dailycaretaking table. 
                                    // Ito ay kailangan para sa JS filtering.
                                    $dummy_time_group = 'morning'; 
                                    
                                    // Ginamit ang 'status' (lowercase)
                                    echo "<tr data-status='{$task['status']}' data-time-group='{$dummy_time_group}' data-task-id='{$task['DailyRecordID']}' data-original-index='{$original_index}'>\n";
                                    // BINAGO: Ginamit ang mga column names mula sa dailycaretaking table
                                    echo "<td>" . htmlspecialchars($task['PetKey']) . "</td>\n";
                                    echo "<td>" . htmlspecialchars($task['CaretakerAssigned']) . "</td>\n";
                                    echo "<td>" . htmlspecialchars($task['FeedingSchedule']) . "</td>\n";
                                    echo "<td>" . htmlspecialchars($task['ExerciseSchedule']) . "</td>\n";
                                    echo "<td>" . htmlspecialchars($task['MedicalNeeds']) . "</td>\n";
                                    echo "<td>" . htmlspecialchars($task['Hygiene']) . "</td>\n";
                                    echo "<td>" . htmlspecialchars($task['BehaviorNotes']) . "</td>\n";
                                    echo "<td class='status-cell'>" . get_status_button_html($task) . "</td>\n";
                                    echo "</tr>\n";
                                    $original_index++;
                                }
                            ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
        
        <div id="profileSettings" class="section" style="display: none;">
            <h2>Account Details</h2>
            
            <div class="profile-form-group">
                <label for="volunteerName">Name</label>
                <input type="text" id="volunteerName" name="volunteerName" value="<?php echo $caretakerName; ?>" required readonly>
            </div>
            
            <div class="profile-form-group">
                <label>Contact Information</label>
                
                <div class="contact-details-group">
                    <label for="contactEmail">Email</label>
                    <input type="email" id="contactEmail" name="contactEmail" value="<?php echo $caretakerEmail; ?>" required readonly>
                </div>
                
            </div>
            
            <div class="profile-form-group">
                <label>Status Dates</label>
                
                <div class="date-info">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>Registration Date: <?php echo $registrationDate; ?></span>
                </div>
                
                <div class="date-info">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>Approval Date (Start of Caretaking): <?php echo $approvalDate; ?></span>
                </div>
            </div>
        </div> 

    <div id="logoutModal" class="modal" aria-hidden="true">
        <div class="modal-content">
            <div class="modal-header">Logout Confirmation</div>
            <p>Are you sure you want to logout?</p>
            <div class="modal-actions">
                <button class="btn-cancel" onclick="closeLogoutModal()">Cancel</button>
                <button class="btn-confirm" onclick="confirmLogout()">OK</button>
            </div>
        </div>
    </div>

    <script>
        // Store the PHP generated task data as a JavaScript array for client-side manipulation
        const initialTasks = <?php echo json_encode($tasks); ?>;

        // Data structure to hold the tasks and their current status
        let taskData = [];

        document.addEventListener("DOMContentLoaded", function () {
            const sidebar = document.querySelector(".sidebar");
            const homepage = document.getElementById("homePage");
            const logoutBtn = document.getElementById("logoutBtn"); 
            const logoutModal = document.getElementById("logoutModal");
            const caretakingTableBody = document.getElementById('caretakingTableBody');
            const searchInput = document.getElementById('petSearch');
            const sortFilter = document.getElementById('sortFilter');

            // --- INITIAL DATA EXTRACTION (BINAGO DITO: 'status' - lowercase) ---
            initialTasks.forEach((data, index) => {
                // TANDAAN: Ginamit ang 'status' (lowercase s)
                taskData.push({
                    type: 'data',
                    task_id: data.DailyRecordID, 
                    petIdName: data.PetKey,       
                    caretaker: data.CaretakerAssigned, 
                    feeding: data.FeedingSchedule,     
                    exercise: data.ExerciseSchedule,   
                    medical: data.MedicalNeeds,        
                    hygiene: data.Hygiene,             
                    behavior: data.BehaviorNotes,      
                    status: data.status,               // BINAGO: Ginamit ang 'status' (lowercase)
                    group: 'Daily Caretaking',         // DUMMY VALUE
                    index: index 
                });
            });


            // --- Navigation & Utility Functions (NO CHANGES) ---

            function showSection(event, sectionId) {
                document.querySelectorAll(".main > div").forEach(sec => sec.style.display = "none");
                const section = document.getElementById(sectionId);
                if (section) section.style.display = "block";

                document.querySelectorAll(".sidebar ul li").forEach(li => li.classList.remove("active"));
                
                if (event && event.currentTarget) {
                    event.currentTarget.classList.add("active");
                } else if (document.querySelector(`.sidebar ul li[onclick*="'${sectionId}'"]`)) {
                    document.querySelector(`.sidebar ul li[onclick*="'${sectionId}'"]`).classList.add('active');
                }
            }
            window.showSection = showSection;

            function toggleSidebar() {
                const main = document.getElementById("mainContent");
                const navbar = document.querySelector(".navbar");
                sidebar.classList.toggle("collapsed");
                
                // This logic ensures the main content area shifts when the sidebar expands/collapses
                if (sidebar.classList.contains("collapsed")) {
                    if (main) main.style.marginLeft = "70px";
                    if (navbar) navbar.style.left = "70px"; 
                } else {
                    if (main) main.style.marginLeft = "260px"; 
                    if (navbar) navbar.style.left = "260px"; 
                }
            }
            window.toggleSidebar = toggleSidebar;
            
            function closeLogoutModal() {
                logoutModal.style.display = "none";
                logoutBtn.classList.remove("active");
            }
            window.closeLogoutModal = closeLogoutModal;
            
            function confirmLogout() {
                // 🚨 Siguraduhin mo na tama ang filename ng login page mo 🚨
                window.location.href = "login.html"; // <-- Pwede mong palitan ng "index.php" o "login.php"
            }
            window.confirmLogout = confirmLogout;

            if (logoutBtn && logoutModal) {
                logoutBtn.addEventListener("click", () => {
                    document.querySelectorAll(".sidebar ul li").forEach(li => li.classList.remove("active"));
                    logoutBtn.classList.add("active");
                    logoutModal.style.display = "block";
                });
            }

            // --- Data Manipulation and Rendering ---

            // Function to generate the HTML for the status cell (NO CHANGES)
            function getStatusHtml(status, taskId) {
                // This uses template literals for the HTML structure
                if (status === 'Done') {
                    return `<td class="status-cell"><button class="status-button status-done" disabled>Done</button></td>`;
                } else if (status === 'Working') {
                    // Note: updateStatus call passes the taskId to the JS function
                    return `<td class="status-cell"><button class="status-button status-working" onclick="updateStatus(this, 'Done', ${taskId})">Working</button></td>`;
                } else { // Not Started
                    return `<td class="status-cell"><button class="status-button status-not-started" onclick="updateStatus(this, 'Working', ${taskId})">Start</button></td>`;
                }
            }
            
            // Function to update the data array and re-render the table (NO CHANGES in JS logic, calls update_status.php)
            async function updateStatus(button, newStatus, taskId) {
                // 1. Send an AJAX request to the server (update_status.php) to save the change
                try {
                    const response = await fetch('update_status.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        // Send the task ID and the new status to the PHP script
                        body: `taskId=${taskId}&newStatus=${newStatus}`
                    });

                    // Check if the server responded OK (HTTP 200)
                    if (!response.ok) {
                        // Attempt to read the error from the server response
                        const errorText = await response.text();
                        throw new Error(errorText || 'Server update failed.');
                    }
                    
                    // 2. If the server update is successful, update the client-side data
                    const dataIndex = taskData.findIndex(item => item.type === 'data' && item.task_id === taskId);
                    if (dataIndex !== -1) {
                        taskData[dataIndex].status = newStatus;
                    }

                    // 3. Re-render the table to reflect the change immediately
                    filterAndSortTable(); 

                } catch (error) {
                    console.error('Error updating status:', error);
                    alert('Failed to update status in the database. Please check your XAMPP server, MySQL connection details, and the update_status.php file. Error: ' + error.message);
                }
            }
            window.updateStatus = updateStatus;
            
            function extractPetName(text) {
                const parts = text.split('/');
                return parts.length > 1 ? parts[1].trim().toLowerCase() : text.trim().toLowerCase(); 
            }

            // --- FILTER AND SORT LOGIC (NO CHANGES) ---
            function filterAndSortTable() {
                const searchValue = searchInput.value.toLowerCase();
                const sortValue = sortFilter.value;
                
                // 1. Filter the data rows from our central data array
                let filteredDataRows = taskData.filter(item => item.type === 'data').filter(item => {
                    // Search in multiple columns
                    const rowText = `${item.petIdName} ${item.caretaker} ${item.feeding} ${item.medical} ${item.hygiene}`.toLowerCase();
                    let matchesSearch = rowText.includes(searchValue);
                    let matchesStatusFilter = true;

                    // Apply status filter if selected
                    if (sortValue === 'Not Started' || sortValue === 'Working' || sortValue === 'Done') {
                        if (item.status !== sortValue) {
                            matchesStatusFilter = false;
                        }
                    }
                    return matchesSearch && matchesStatusFilter;
                });
                
                // 2. Sort the filtered data rows
                if (sortValue === 'NameAsc' || sortValue === 'NameDesc') {
                    // --- Name Sort (A-Z/Z-A) ---
                    filteredDataRows.sort((a, b) => {
                        const nameA = extractPetName(a.petIdName);
                        const nameB = extractPetName(b.petIdName);
                        let comparison = nameA.localeCompare(nameB);
                        return sortValue === 'NameAsc' ? comparison : comparison * -1;
                    });

                } else if (sortValue === 'All' || sortValue === 'Not Started' || sortValue === 'Working' || sortValue === 'Done') {
                    // --- 'All' or Status Filter (Restore Original Time Grouping) ---
                    
                    // Sort the filtered list back to the original index order 
                    filteredDataRows.sort((a, b) => a.index - b.index);
                }


                // 3. Re-render the Table based on the sort type
                caretakingTableBody.innerHTML = '';
                
                // Append only the sorted data rows. Walang Time Headers sa dailycaretaking data.
                filteredDataRows.forEach(item => {
                    // Gumamit ng dummy timeGroupClass
                    const timeGroupClass = 'morning'; 
                    caretakingTableBody.insertAdjacentHTML('beforeend', `
                        <tr data-status="${item.status}" data-time-group="${timeGroupClass}" data-task-id="${item.task_id}">
                            <td>${item.petIdName}</td>
                            <td>${item.caretaker}</td>
                            <td>${item.feeding}</td>
                            <td>${item.exercise}</td>
                            <td>${item.medical}</td>
                            <td>${item.hygiene}</td>
                            <td>${item.behavior}</td>
                            ${getStatusHtml(item.status, item.task_id)}
                        </tr>
                    `);
                });
            }
            
            // --- INITIALIZATION ---
            
            // Initial Setup: Collapse sidebar, show homepage, and set 'Home' as active
            sidebar.classList.add("collapsed");
            if (homepage) homepage.style.display = "block";
            document.querySelectorAll(".main > div:not(.hp)").forEach(sec => sec.style.display = "none");
            const firstSidebarItem = document.querySelector(".sidebar ul li:first-child");
            if (firstSidebarItem) firstSidebarItem.classList.add("active");

            // Attach event listeners for search and sort
            searchInput.addEventListener('input', filterAndSortTable);
            sortFilter.addEventListener('change', filterAndSortTable);
            
            // Initial filter/sort call on page load
            filterAndSortTable();
        });
    </script>
</body>
</html>