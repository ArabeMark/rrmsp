<?php
// MUST be the very first thing in your PHP file to enable sessions
session_start();

// 1. CHECK FOR LOGGED-IN USER (Existing Logic)
if (!isset($_SESSION['username'])) {
    header('Location: ../loginFile/login.php'); 
    exit;
}

// 2. RETRIEVE SESSION DATA AND APPLY NEW LOGIC
$logged_in_username = $_SESSION['username'];

// Retrieve email (assuming it was stored in the session during login)
$logged_in_email = $_SESSION['email'] ?? 'Email Not Available'; 

// Retrieve contact number and apply 'NA' logic
$contact_number_raw = $_SESSION['contact_number'] ?? ''; // Get the contact number (or an empty string if not set)
// Display 'NA' if the value is empty, otherwise display the number
$display_contact_number = empty($contact_number_raw) ? 'NA' : htmlspecialchars($contact_number_raw);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Volunteer Dashboard</title>
    
    <style>
        /* [START] Original Styles (Karamihan ay napanatili) */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: Arial, sans-serif;
        }
        
        .main {
            display: block;
            background: #f9f7f6;
            min-height: 100vh;  
            padding: 30px;
            padding-top: 10px;
            color: #2f2f2f;
            margin-left: 70px;
            transition: margin-left 0.4s ease;
        }

        /* Homepage and Section */
        .hp, .section {
            margin-top: 70px;
            padding: 10px;
        }

        .hp h2 {
            text-align: center;
            font-size: 28px;
            margin-bottom: 25px; /* Added slight extra space */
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
            justify-content: flex-end;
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
            margin-right: 10px;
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
        
        /* Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .data-table th, .data-table td {
            padding: 12px 10px;
            text-align: center; 
            border: 1px solid #e0e0e0;
            font-size: 14px;
        }
        
        .data-table td:nth-child(3) { 
            text-align: left; 
        }

        .data-table th {
            background-color: #cd8c5f; 
            color: white;
            letter-spacing: 0.5px;
            font-weight: bold;
        }

        .data-table tr:nth-child(even) {
            background-color: #f7f7f7; 
        }
        
        .data-table tr:hover {
            background-color: #f0f0f0;
        }
        
        .data-table td {
            color: #333;
        }
        
        .action-btn {
            background-color: #cd8c5f; 
            color: white;
            border: none;
            padding: 6px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s ease;
            white-space: nowrap;
            margin: 2px;
        }
        .action-btn.start-btn {
            background-color: #5cb85c; 
        }
        .action-btn.start-btn:hover {
            background-color: #4cae4c;
        }

        .action-btn.done-btn {
            background-color: #d9534f; 
        }
        .action-btn.done-btn:hover {
            background-color: #c9302c;
        }

        .task-actual-start, .task-actual-end {
            color: #333;
            white-space: nowrap;
        }

        .completed-task-icon i {
            font-size: 18px;
        }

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

        .profile-form-actions {
            margin-top: 30px;
            text-align: right;
        }

        .profile-form-actions .save-btn {
            background-color: #5cb85c;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s;
        }

        .profile-form-actions .save-btn:hover {
            background-color: #4cae4c;
        }

        /* [END] Original Styles */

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
        <a href="../HomeFile/Homepage.php" style="text-decoration: none; color: inherit;">
        <div class="profile">
            <span><?php echo htmlspecialchars($logged_in_username); ?></span>
            <i class="fa-solid fa-user-circle"></i>
        </div>
        </a>
    </div>

    <div class="sidebar collapsed" id="sidebar">
        <div class="logo-header">
            <div class="logo-box">
                <img src="logo.jpeg" alt="logo" /> 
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
                <i class="fa-solid fa-calendar-check"></i> <span class="label">Schedules and Tasks</span>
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
            <h2>Welcome to the Supremo Furbabies Volunteer Dashboard</h2>
            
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
            <h2>Schedules and Tasks Management</h2>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time Slot (Scheduled)</th>
                        <th>Task</th>
                        <th>Status</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="taskTableBody">
                    <tr data-status="Scheduled" data-task-id="2">
                        <td>2025-10-09</td>
                        <td class="task-timeslot">09:00 AM - 11:00 AM</td>
                        <td class="task-description">General Cage Cleaning</td>
                        <td class="task-status">Scheduled</td>
                        <td class="task-actual-start">--</td> <td class="task-actual-end">--</td>   <td class="task-action">
                            <span id="action-2">
                                <button class="action-btn start-btn" data-task-id="2" data-action="start">Start</button>
                            </span>
                        </td>
                    </tr>
                    <tr data-status="Completed" data-task-id="3">
                        <td>2025-10-10</td>
                        <td class="task-timeslot">03:00 PM - 04:30 PM</td>
                        <td class="task-description">Feeding</td>
                        <td class="task-status">Completed</td>
                        <td class="task-actual-start">03:05 PM</td> <td class="task-actual-end">04:30 PM</td>   <td class="task-action">
                            <span id="action-3" class="completed-task-icon">
                                <i class="fa-solid fa-check-circle" style="color:#5cb85c;"></i>
                            </span> 
                        </td>
                    </tr>
                    <tr data-status="In Progress" data-task-id="4">
                        <td>2025-10-11</td>
                        <td class="task-timeslot">10:00 AM - 11:30 AM</td>
                        <td class="task-description">Grooming</td>
                        <td class="task-status">In Progress</td>
                        <td class="task-actual-start">10:05 AM</td> <td class="task-actual-end">--</td>         <td class="task-action">
                            <span id="action-4">
                                <button class="action-btn done-btn" data-task-id="4" data-action="done">Done</button>
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>

        </div>
        
        <div id="profileSettings" class="section" style="display: none;">
            <h2>Account Details</h2>
            
            <div class="profile-form-group">
                <label for="volunteerName">Name</label>
                <input type="text" id="volunteerName" name="volunteerName" value="<?php echo htmlspecialchars($logged_in_username); ?>" required readonly>
            </div>
            
            <div class="profile-form-group">
                <label>Contact Information</label>
                
                <div class="contact-details-group">
                    <label for="contactEmail">Email</label>
                    <input type="email" id="contactEmail" name="contactEmail" value="<?php echo htmlspecialchars($logged_in_email); ?>" required readonly>
                </div>
                
                <div class="contact-details-group" style="margin-top: 15px;">
                    <label for="contactNumber">Contact Number</label>
                    <input type="text" id="contactNumber" name="contactNumber" value="<?php echo $display_contact_number; ?>" required readonly>
                </div>
            </div>
            
            <div class="profile-form-group">
                <label>Status Dates</label>
                
                <div class="date-info">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>Registration Date: 2025-01-15</span>
                </div>
                
                <div class="date-info">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>Approval Date (Start of Volunteering): 2025-01-20</span>
                </div>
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
    document.addEventListener("DOMContentLoaded", function () {
        const sidebar = document.querySelector(".sidebar");
        const homepage = document.getElementById("homePage");
        const logoutBtn = document.getElementById("logoutBtn"); 
        const logoutModal = document.getElementById("logoutModal");
        const profileSettingsBtn = document.getElementById("profileSettingsBtn");
            
        sidebar.classList.add("collapsed");
        if (homepage) homepage.style.display = "block";
        document.querySelectorAll(".main > div:not(.hp)").forEach(sec => sec.style.display = "none");
            
            const firstSidebarItem = document.querySelector(".sidebar ul li:first-child");
            if (firstSidebarItem) firstSidebarItem.classList.add("active");

            function showSection(event, sectionId) {
                document.querySelectorAll(".main > div").forEach(sec => sec.style.display = "none");

                const section = document.getElementById(sectionId);
                if (section) section.style.display = "block";

                document.querySelectorAll(".sidebar ul li").forEach(li => li.classList.remove("active"));
                
                event.currentTarget.classList.add("active");
            }
            window.showSection = showSection;

            // Toggle Sidebar
            function toggleSidebar() {
                const main = document.getElementById("mainContent");
                const navbar = document.querySelector(".navbar");

                sidebar.classList.toggle("collapsed");

                if (sidebar.classList.contains("collapsed")) {
                    if (main) main.style.marginLeft = "70px";
                    if (navbar) navbar.style.left = "70px"; 
                } else {
                    if (main) main.style.marginLeft = "260px"; 
                    if (navbar) navbar.style.left = "260px"; 
                }
            }
            window.toggleSidebar = toggleSidebar;

            // LOGOUT MODAL
            if (logoutBtn && logoutModal) {
                logoutBtn.addEventListener("click", () => {
                    document.querySelectorAll(".sidebar ul li").forEach(li => li.classList.remove("active"));
                    
                    logoutBtn.classList.add("active");
                    
                    logoutModal.style.display = "block";
                    logoutModal.setAttribute("aria-hidden", "false");
                });

                window.addEventListener("click", (e) => {
                    if (e.target === logoutModal) {
                        closeLogoutModal();
                    }
                });
            }

            function closeLogoutModal() {
                logoutModal.style.display = "none";
                logoutModal.setAttribute("aria-hidden", "true");
                logoutBtn.classList.remove("active");
                
                document.querySelector("#homePage").style.display = "block";
                document.querySelector(".sidebar ul li:first-child").classList.add("active");
            }
            window.closeLogoutModal = closeLogoutModal;

            function confirmLogout() {
                window.location.href = "../loginFile/login.php"; 
            }
            window.confirmLogout = confirmLogout;


            // UPDATE TASK STATUS & TIME STAMPING
            function getFormattedTime() {
                const now = new Date();
                const hours = now.getHours();
                const minutes = now.getMinutes();
                const ampm = hours >= 12 ? 'PM' : 'AM';
                const formattedHours = hours % 12 || 12;
                const formattedMinutes = minutes < 10 ? '0' + minutes : minutes;
                return `${formattedHours}:${formattedMinutes} ${ampm}`;
            }

            function updateTaskStatus(taskId, action) {
                const taskRow = document.querySelector(`[data-task-id="${taskId}"]`);
                const actionSpan = document.getElementById(`action-${taskId}`);
                const statusCell = taskRow ? taskRow.querySelector('.task-status') : null;
                const actualStartCell = taskRow ? taskRow.querySelector('.task-actual-start') : null;
                const actualEndCell = taskRow ? taskRow.querySelector('.task-actual-end') : null;
                
                if (!taskRow || !actionSpan || !statusCell || !actualStartCell || !actualEndCell) {
                    console.error("Missing task elements for ID:", taskId);
                    return;
                }
                
                const currentTime = getFormattedTime();
                
                if (action === 'start') {
                    // Update Status to In Progress
                    statusCell.textContent = 'In Progress';
                    taskRow.setAttribute('data-status', 'In Progress');
                    
                    // Log Actual Start Time
                    actualStartCell.textContent = currentTime;
                    
                    // Update Action column to show Done button
                    actionSpan.innerHTML = `<button class="action-btn done-btn" data-task-id="${taskId}" data-action="done">Done</button>`;
                    console.log(`Task ${taskId} started at ${currentTime}.`);

                } else if (action === 'done') {
                    // Check if task was started before marking as done
                    if (taskRow.getAttribute('data-status') === 'Scheduled') {
                         alert("Task must be started before marking as done!");
                         return;
                    }
                    
                    // Update Status to Completed
                    statusCell.textContent = 'Completed';
                    taskRow.setAttribute('data-status', 'Completed');

                    // Log Actual End Time (Completion Time)
                    actualEndCell.textContent = currentTime;

                    // Update Action column to show completion icon or nothing
                    actionSpan.innerHTML = `<span class="completed-task-icon"><i class="fa-solid fa-check-circle" style="color:#5cb85c;"></i></span>`; 
                    console.log(`Task ${taskId} marked as done at ${currentTime}.`);
                }
            }

            const taskTableBody = document.getElementById('taskTableBody');
            if (taskTableBody) {
                taskTableBody.addEventListener('click', function(event) {
                    if (event.target.classList.contains('action-btn')) {
                        const taskId = event.target.getAttribute('data-task-id');
                        const action = event.target.getAttribute('data-action');
                        updateTaskStatus(taskId, action);
                    }
                });
            }
        });
    </script>
</body>
</html>