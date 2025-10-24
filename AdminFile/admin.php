<?php
// We'll keep this for now to ensure clean JSON, but the code is now more robust.
error_reporting(0);

// =============================================================================
//  A SINGLE, SHARED DATABASE CONNECTION
// =============================================================================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "rrmsp_db"; // <-- Your database name

// Create a single connection object
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection for all request types
if ($conn->connect_error) {
    // Check if it's an AJAX request to send back JSON
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    
    if ($is_ajax) {
        header('Content-Type: application/json');
        // Use 500 Internal Server Error for connection failures
        http_response_code(500); 
        echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    } else {
        // For a normal page load, just show a plain error.
        die("Database Connection Failed: " . $conn->connect_error);
    }
    exit;
}

// =============================================================================
//  FETCH DATA FOR DASHBOARD CARDS (Existing Logic)
// =============================================================================

// Total Users
$total_users = 0;
$sql_users = "SELECT COUNT(user_id) AS total_users FROM user_access_db";
if ($result_users = $conn->query($sql_users)) {
    $total_users = $result_users->fetch_assoc()['total_users'] ?? 0;
}

// Available Pets
$available_pets = 0;
$sql_pets = "SELECT COUNT(PetKey) AS available_pets FROM Pets WHERE CurrentStatus = 'Available for Adoption'";
if ($result_pets = $conn->query($sql_pets)) {
    $available_pets = $result_pets->fetch_assoc()['available_pets'] ?? 0;
}

// Total Donation
$total_donation = '₱0';
$sql_donation = "SELECT SUM(amount) AS total_donation FROM donations";
if ($result_donation = $conn->query($sql_donation)) {
    $total_donation_raw = $result_donation->fetch_assoc()['total_donation'] ?? 0;
    // Format the donation amount for display
    $total_donation = '₱' . number_format($total_donation_raw, 0);
}


// =============================================================================
//  NEW: FETCH CHECKUP NOTIFICATIONS (Dynamic from DB - Includes TODAY's Schedule)
// =============================================================================
$notification_pets = [];
$notification_count = 0;

// Calculate date range (Today up to 7 days from now)
$today = date('Y-m-d');
$seven_days_later = date('Y-m-d', strtotime('+7 days'));

// Query to select pets with NextCheckupDate within the next 7 days (inclusive of today)
$sql_notifications = "
    SELECT pa.AssessmentID, p.PetName, p.PetID, pa.NextCheckupDate, pa.HealthStatus
    FROM PetAssessments pa
    JOIN Pets p ON pa.PetKey = p.PetKey
    WHERE pa.NextCheckupDate IS NOT NULL 
      AND pa.NextCheckupDate >= ? 
      AND pa.NextCheckupDate <= ?
    ORDER BY pa.NextCheckupDate ASC
";

$stmt_notif = $conn->prepare($sql_notifications);
if (!$stmt_notif) {
    error_log("Notification query prepare failed: " . $conn->error);
} else {
    $stmt_notif->bind_param("ss", $today, $seven_days_later);
    $stmt_notif->execute();
    $result_notif = $stmt_notif->get_result();

    if ($result_notif) {
        while($row = $result_notif->fetch_assoc()) {
            // Calculate days left for display in the notification dropdown
            $checkup_date_obj = new DateTime($row['NextCheckupDate']);
            $today_obj = new DateTime(date('Y-m-d'));
            $interval = $today_obj->diff($checkup_date_obj);
            $days_left = (int)$interval->format('%r%a'); // %r%a gets days with sign (negative for past)

            // Determine status message
            if ($days_left == 0) {
                $status_msg = "Today (URGENT)";
            } elseif ($days_left > 0) {
                 $status_msg = "$days_left day" . ($days_left > 1 ? 's' : '') . " left";
            } else {
                // This shouldn't happen due to SQL WHERE clause, but for completeness
                $status_msg = "Overdue";
            }
            
            $row['DaysUntil'] = $status_msg;
            $notification_pets[] = $row;
        }
        $notification_count = count($notification_pets);
    }
    $stmt_notif->close();
}
// =============================================================================
//  END NEW NOTIFICATION FETCH
// =============================================================================


// =============================================================================
//  HANDLE ROLE UPDATES (POST REQUESTS) (Existing Logic)
// =============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Always set the header to JSON for the response
    header('Content-Type: application/json');

    $user_id = $_POST['user_id'] ?? null;
    $new_role = $_POST['role'] ?? null;
    $allowed_roles = ['user', 'volunteer', 'caretaker'];

    // --- Enhanced Validation ---
    if (!$user_id || !is_numeric($user_id) || !$new_role || !in_array(strtolower($new_role), $allowed_roles)) {
        http_response_code(400); // Bad Request
        echo json_encode(['success' => false, 'message' => 'Invalid or missing user ID or role.']);
        exit;
    }

    $sql = "UPDATE user_access_db SET role = ? WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    
    // --- Check if statement preparation failed ---
    if ($stmt === false) {
        http_response_code(500); // Internal Server Error
        echo json_encode(['success' => false, 'message' => 'SQL statement preparation failed: ' . $conn->error]);
        exit;
    }

    $stmt->bind_param("si", strtolower($new_role), $user_id);

    // --- Execute and check for errors ---
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'User role updated successfully.']);
    } else {
        http_response_code(500); // Internal Server Error
        echo json_encode(['success' => false, 'message' => 'Failed to execute update: ' . $stmt->error]);
    }

    $stmt->close();
    $conn->close();
    exit; // IMPORTANT: Stop the script here for POST requests
}

// Close the connection before proceeding to HTML
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Admin Dashboard</title>
</head>
<style>
    /* All your existing CSS remains the same */
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }
    body {
        font-family: Arial, sans-serif;
    }
    /*Main content*/
    .main {
        display: block;
        background: #f9f7f6;
        height: 100vh;  
        padding: 30px;
        padding-top: 10px;
        color: #2f2f2f;
        margin-left: 70px;
        transition: margin-left 0.4s ease;
    }

    .main .section {
        height: calc(100vh - 70px); 
        overflow: hidden; 
        }
    .main.collapsed {
        margin-left: 70px; 
    }
    .hp, .section {
        margin-top: 70px;
        padding: 10px;
    }

    .hp h2, .section h2 {
        text-align: left;
        font-size: 22px;
        color: #333;
    }

    .logo-link {
        text-decoration: none;
        cursor: pointer; 
        color: inherit;
        display: block; 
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

    .navbar.collapsed {
        left: 70px;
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

    .sidebar.collapsed .logo-header {
        border-bottom: none;
    }

 
    .sidebar ul {
        list-style: none;
        margin-top: 30px;
        width: 100%;
    }
    .sidebar ul li {
        margin: 20px 0;
        cursor: pointer;
        padding: 20px 10px;
        min-width: 30px;
        height: 10px;
        border-radius: 6px;
        font-size: 14px;
        color: white; 
        position: relative;
        user-select: none;
        transition: background-color 0.3s ease;
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 25px;
        text-decoration: none;
        white-space: nowrap;
        padding-left: 11px;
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

    

    .sidebar ul li i {
        font-size: 20px; 
    }
    .sidebar.collapsed {
        width: 70px;
    }
    .sidebar.collapsed .logo-text,
    .sidebar.collapsed .label,
    .sidebar.collapsed .logout-btn {
        display: none;
    }
    .sidebar.close .logo-header {
        border-bottom: none;
    }
    .sidebar.closed {
        transform: translateX(-100%);
    }
    .sidebar-toggle {
        font-size: 26px;    
        cursor: pointer;
        color: white;
        user-select: none;
        margin: 0;
        margin-top: 20px;
        cursor: pointer;
        padding: 10px;
        border-radius: 6px;
        transition: background 0.4s;
        transition: transform 0.4s ease;
    }
    .sidebar-toggle:hover {
        background: rgba(198, 198, 198, 0.123);
    }
    .sidebar.collapsed .sidebar-toggle {
        transform: translate(-33px, 60px);
    }
    .sidebar.collapsed .sidebar-toggle span {
        transform: rotate(180dsg);
    }

    .logo-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        margin-bottom: 10px;
        margin-top: 5px;
        padding-bottom: 20px;
        white-space: nowrap;
        border-bottom: 2px solid rgba(255, 255, 255, 0.4);
    }

    .logo-header .sidebar-toggle {
        font-size: 20px;
        color: white;
        cursor: pointer;
        margin: 0;
    }

    /* Logo */
    .logo-box {
        display: flex;
        align-items: center;
        justify-content: space-between;  
        width: 100%;
        margin: 0;
        padding: 0;

    }
    .logo-box img {
        width: 30px;
        height: 30px;
        object-fit: contain;
        margin-left: 8px;
        margin-top: 4px;
        border-radius: 50%;
        transition: left 0.3s ease;
    }
    .logo-box img.collapsed .sidebar-toggle {
        transform: translate(5px, 80px);
    }



    .logo-text h2 {
        color: rgba(255, 255, 255, 0.7);
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 1px;
        display: flex;
        flex-direction: column;
        margin-top: 6px;
        margin-right: 75px;
        margin-left: 15px; 
        text-shadow: 2px 2px 3px rgba(0, 0, 0, 0.3);
        white-space: nowrap;
    }

    .supremo {
        font-family: 'Arial', sans-serif;
        font-weight: bold;                
        margin-right: 3px;                
    }

    .furbabies {
        font-family: 'Roboto', sans-serif; 
        font-weight: 300;                  
        letter-spacing: 1px;               
    }
    .page-section {
        display: none;
    }

    /*searchbar*/

    .search-bar {
        display: flex;
        align-items: center;
        background: #fff;
        border-radius: 5px;
        padding: 5px 10px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        height: 40px;
        width: 100%;
        max-width: 750px;
        margin-top: 30px;
    }

    /* Search input */
    .search-bar input {
        flex: 1;
        border: none;
        outline: none;
        padding: 8px 12px;
        font-size: 14px;
        color: #333;
    }

    /* Right-side actions */
    .search-actions {
    display: flex;
    gap: 10px;
    margin-left: 10px;
    align-items: center;
    }

    /* Filter box */
    .filter-wrapper {
    display: flex;
    align-items: center;
    background: #eee;
    padding: 5px 10px;
    border-radius: 10px;
    gap: 6px;
    }

    .filter-wrapper i {
    color: #555;
    font-size: 14px;
    }

    .filter-wrapper select {
    border: none;
    background: transparent;
    font-size: 14px;
    outline: none;
    cursor: pointer;
    }

    /* Find button */
    .find {
    display: flex;
    align-items: center;
    gap: 6px;
    background: #cd8c5f;
    color: #fff;
    border: none;
    border-radius: 30px;
    padding: 5px 14px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s ease;
    }

    .find:hover {
    background: #b8734d;
    }

    /*user management*/
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        background-color: #ffffff;    
    }
    th {
        color: #fff;
    }

    th, td {
        padding: 12px;
        border: 1px solid #ddd;
        text-align: center;
    }

    th {
        background-color: #cd8c5f;
    }

    tr:nth-child(even) {
        background-color: #f9f7f6;
    }

    .edit-btn {
        background-color: #cd8c5f;
        border: none;
        color: white;
        padding: 6px 18px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 12px;
    }

    .edit-btn:hover {
        background-color: #b8734d;
    }

    #userTable {
        table-layout: fixed;    
        width: 100%;            
    }

    #userTable th,
    #userTable td {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* === User Table === */
    #userTable th:nth-child(1),
    #userTable td:nth-child(1) { width: 80px; }    
    #userTable th:nth-child(2),
    #userTable td:nth-child(2) { width: 150px; }  
    #userTable th:nth-child(3),
    #userTable td:nth-child(3) { width: 200px; }   
    #userTable th:nth-child(4),
    #userTable td:nth-child(4) { width: 120px; }
    #userTable th:nth-child(5),
    #userTable td:nth-child(5) { width: 100px; }    
    #userTable th:nth-child(6),
    #userTable td:nth-child(6) { width: 90px; }   


    /* Modal styles */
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
        font-family: Arial, sans-serif;
        color: #2f2f2f;
    }

    .modal-header {
        font-size: 18px;
        font-weight: bold;
        margin-top: 10px;
        margin-bottom: 10px;
        color: #333;
    }

    .modal-content p {
        margin-bottom: 20px;
        font-size: 14px;
        line-height: 1.4;
    }

    .modal-content ul {
        margin-left: 40px;
        margin-bottom: 20px;
        list-style: disc;   
    }

    .modal-content ul li {
        margin-bottom: 8px;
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
    
    #convertToCaretakerBtn {
        background-color: #cd8c5f;
    }


    iframe {
        display:block;
        width:100%;
        height:100%;
        height: calc(100vh - 80px);
        border:none;
    }

    /* logout */
    .logout-btn {
        display: flex;
        margin-top: 280px;
        padding: 10px;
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

    .logout-btn i {
        font-size: 20px;
    }

    .logout-btn.active {
        background-color: white;  
        color: #cd8c5f;
        font-weight: bold;
        box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    }

    .logout-btn:hover {
        background-color: white;  
        color: #cd8c5f;
        font-weight: bold;
        box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    }

    .sidebar.collapsed .logout-btn span {
        display: none; 
    }

    .sidebar.collapsed .logout-btn {
        display: inline-block;
        justify-content: center;
        padding-left: 16px;
    }

    #donationManagement iframe {
    width: 100%;
    height: calc(100vh - 70px); 
    border: none;
    display: block;
    }

    #animalProfile {
        height: 100%;
        margin-bottom: 50px;  
    }

     #rehomingManagement iframe {
        width: 100%;
        min-height: calc(100vh + 60px);
        border: none;
        display: block; 
        padding-bottom: 60px;
    }

   #volunteerManagement {
        height: 100%;
        margin-bottom: 50px;  
    }

    #volunteerManagement iframe {
        width: 100%;
        min-height: calc(100vh + 60px);
        border: none;
        display: block; 
        padding-bottom: 60px;
    }
    
    /* === STAT CARDS CSS === */
    .stats-row {
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        margin: 30px 0 30px 0;
    }
    .stat-card {
        flex: 1;
        min-width: 220px;
        background: #fff;
        padding: 15px 25px; 
        border-radius: 5px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        display: flex;
        flex-direction: column;
        justify-content: space-between; 
    }

    .stat-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px; 
    }

    .stat-header h3 {
        margin: 0;
        color: #868686;
        font-size: 18px;
        font-weight: bold;
    }

    .stat-header i {
        font-size: 24px; 
        color: #cd8c5f;
    }

    .stat-value-row {
        display: flex;
        justify-content: flex-start; 
        align-items: baseline; 
        margin-bottom: 10px; 
    }

    .stat-value {
        font-size: 32px;
        font-weight: bold;
        margin: 0;
        color: #333;
        margin-right: 15px;
    }

    .stat-updated-time {
        font-size: 14px;
        color: #555;
        font-weight: normal;
    }

    .stat-trend {
        font-size: 14px; 
        padding-top: 5px;
    }

    .stat-trend .trend-positive {
        color: #38a169; /* Green */
        font-weight: bold;
        font-size: 17px;
    }

    /* ============================================================
        NOTIFICATION CSS (ONLY HERE)
        ============================================================
    */
    .notification-container {
        position: relative; 
        cursor: pointer;
        font-size: 24px;
        color: #2f2f2f;
        margin-right: 30px; 
        transition: color 0.2s ease;
    }

    .notification-container:hover {
        color: #b8734d; 
    }

    .notification-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        background-color: #e74c3c; /* Red */
        color: white;
        border-radius: 50%;
        padding: 3px 7px;
        font-size: 10px;
        font-weight: bold;
        display: none; 
        z-index: 1001;
    }

    .notification-dropdown {
        display: none;
        position: absolute;
        top: 45px; 
        right: 0;
        width: 300px;
        max-height: 400px;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        z-index: 1000;
        font-size: 14px;
        padding: 10px 0;
    }

    .notification-dropdown.show {
        display: block; 
    }

    .notification-item {
        padding: 10px 15px;
        border-bottom: 1px solid #eee;
        line-height: 1.4;
        cursor: pointer;
        transition: background-color 0.2s;
        border-left: 4px solid #cd8c5f; /* Accent color */
        margin-bottom: 5px;
    }
    /* Highlight for today's urgent schedule */
    .notification-item.urgent {
        border-left-color: #e74c3c; /* Red for urgent */
        background-color: #fff8f8;
    }

    .notification-item:hover {
        background-color: #f5f5f5;
    }

    .notification-message {
        font-weight: bold;
        color: #333;
        display: block;
    }

    .notification-date {
        font-size: 12px;
        color: #888;
        display: block;
        margin-top: 2px;
    }
    .notification-date strong {
        color: #e74c3c; /* Red for emphasis */
    }

    .no-notifications {
        text-align: center;
        padding: 15px;
        color: #555;
        font-style: italic;
    }

    .hover-btn {
        color: #888;
    }

</style>
<body>
    <div class="navbar" id="headerBar">
        <div class="notification-container" id="notificationIcon">
            <i class="fa-solid fa-bell"></i> 
            <span class="notification-badge" id="notificationBadge" style="<?php echo ($notification_count > 0) ? 'display: block;' : ''; ?>"><?php echo $notification_count; ?></span>
            
            <div class="notification-dropdown" id="notificationDropdown">
                <?php if ($notification_count > 0): ?>
                    <?php foreach ($notification_pets as $pet): ?>
                        <?php 
                            $is_urgent = (strpos($pet['DaysUntil'], 'Today') !== false);
                            $class = $is_urgent ? 'notification-item urgent' : 'notification-item';
                            $emphasis_style = $is_urgent ? 'style="font-weight: bold; color: #e74c3c;"' : '';
                        ?>
                        <div class="<?php echo $class; ?>">
                            <span class="notification-message">
                                Check-up for <b><?php echo htmlspecialchars($pet['PetName']); ?> (<?php echo htmlspecialchars($pet['PetID']); ?>)</b>
                            </span>
                            <span class="notification-date">
                                Date: <strong <?php echo $emphasis_style; ?>><?php echo htmlspecialchars($pet['NextCheckupDate']); ?></strong>
                                (<?php echo htmlspecialchars($pet['DaysUntil']); ?>)<br>
                                Status: <?php echo htmlspecialchars($pet['HealthStatus']); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-notifications">No upcoming check-up appointments in the next 7 days.</div>
                <?php endif; ?>
            </div>

        </div>

    <a href="../HomeFile/Homepage.php" style="text-decoration: none; color: inherit;">
        <div class="profile">
            <span>Admin</span>
            <i class="fa-solid fa-user-circle"></i>
        </div>
    </a>
    </div>
    <div class="sidebar collapsed" id="sidebar">
        <div class="logo-header" onclick="showSection(event, 'chp')" id="dashboardHeader">
        <a href="#" class="logo-link">
            <div class="logo-box">
                <img src="logo.jpeg" alt="logo" />
                <div class="logo-text">
                    <h2><span class="supremo">Supremo</span> <span class="furbabies">Furbabies</span></h2>
                </div>
            </div>
        </a>
            <div class="sidebar-toggle" onclick="toggleSidebar(event)">
                <i class="fas fa-bars"></i> 
            </div>    
        </div>
        <ul>
            <a class="hover-btn" title="User Management">
                <li onclick="showSection(event, 'userManagement')">
                    <i class="fa-solid fa-users"></i>
                    <span class="label">User Management </span>
                </li>
            </a>
            <li onclick="showSection(event, 'animalProfile')" class="hover-btn" title="Animal Profile Management">
                <i class="fa-solid fa-dog"></i>
                <span class="label">Animal Profile Management</span>
            </li>
            <li onclick="showSection(event, 'rehoming')" class="hover-btn" title="Rehoming Management">
                <i class="fa-solid fa-house"></i>
                <span class="label">Rehoming Management</span>
            </li>
            <li onclick="showSection(event, 'volunteer')" class="hover-btn" title="Volunteer Management">
                <i class="fa-solid fa-handshake-angle"></i>
                <span class="label">Volunteer Management</span>
            </li>
            <li onclick="showSection(event, 'donationManagement')" class="hover-btn" title="Donation Management">
                <i class="fa-solid fa-hand-holding-dollar"></i>
                <span class="label">Donation Management</span>
            </li>
        </ul>
        <button id="logoutBtn" class="logout-btn" class="hover-btn" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </button>
    </div>

    <div class="main" id="mainContent">

        <div class="hp" id="chp">
            <h2>Welcome to Supremo Furbabies Admin Dashboard</h2>
            
            <div class="stats-row">
                
                <div class="stat-card">
                    <div class="stat-header">
                        <h3>Total Users</h3>
                        <i class="fa-solid fa-user-friends"></i>
                    </div>
                    
                    <div class="stat-value-row">
                        <p class="stat-value" id="totalUsers"><?= $total_users ?></p>
                        <span class="stat-updated-time">Live Data</span> 
                    </div>
                    
                    <div class="stat-trend">
                        <span class="trend-positive">All registered users</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <h3>Available Pets</h3>
                        <i class="fa-solid fa-paw"></i>
                    </div>
                    <div class="stat-value-row">
                        <p class="stat-value" id="totalPets"><?= $available_pets ?></p>
                        <span class="stat-updated-time">Live Data</span>
                    </div>
                    <div class="stat-trend">
                        <span class="trend-positive">Pets awaiting adoption</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <h3>Total Donation</h3>
                        <i class="fa-solid fa-hand-holding-heart"></i>
                    </div>
                    <div class="stat-value-row">
                        <p class="stat-value" id="totalDonations"><?= $total_donation ?></p>
                        <span class="stat-updated-time">Live Data</span>
                    </div>
                    <div class="stat-trend">
                        <span class="trend-positive">All-time total collected</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <h3>Urgent Check-ups</h3>
                        <i class="fa-solid fa-calendar-check" style="color: #e74c3c;"></i>
                    </div>
                    <div class="stat-value-row">
                        <p class="stat-value" id="totalVolunteers"><?php echo $notification_count; ?></p>
                        <span class="stat-updated-time">Next 7 days</span>
                    </div>
                    <div class="stat-trend">
                        <span class="trend-positive">Upcoming vet appointments</span>
                    </div>
                </div>
            </div>
        </div>

        <div id="userManagement" class="section" style="display: none;">
            <h2>View all users</h2>
            <div class="search-bar">
                <input type="search" id="searchInput" placeholder="Search..." />
                <div class="search-actions">
                    <div class="filter-wrapper">
                    <i class="fas fa-filter"></i>
                    <select id="filterColumn">
                        <option value="" disabled selected>Categories</option>
                        <option value="id">User ID</option>
                        <option value="name">Name</option>
                        <option value="role">Role</option>
                        <option value="date">Date Joined</option>
                    </select>
                    </div>
                    <div class="filter-wrapper">
                    <i class="fas fa-sort"></i>
                    <select id="sortBy">
                        <option value="" disabled selected>Sort by</option>
                    </select>
                    </div>
                    <button class="find" id="findBtn">
                        <i class="fas fa-search"></i> Find
                    </button>
                </div>
            </div>

            <table id="userTable">
                <thead>
                    <tr>
                    <th>User ID</th><th>Name</th><th>Email</th>
                    <th>Role</th><th>Date Joined</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        // PHP SCRIPT TO FETCH AND DISPLAY USERS
                        // Connection is already closed before this block. Reopen or use persistent connection outside the post logic if needed.
                        // For simplicity, assuming the connection is kept open until the end of the script or the POST exit.
                        
                        // Re-establishing connection for this block since it was closed in the POST handler logic, 
                        // but needed for the GET request content rendering (if post was skipped).
                        $conn_display = new mysqli($servername, $username, $password, $dbname);
                        if ($conn_display->connect_error) {
                            echo '<tr><td colspan="6">Database connection failed for table display.</td></tr>';
                        } else {
                            $sql = "SELECT user_id, username, email, role, created_at FROM user_access_db";
                            $result = $conn_display->query($sql);

                            if ($result && $result->num_rows > 0) {
                              while($row = $result->fetch_assoc()) {
                                $formatted_user_id = 'US' . str_pad($row["user_id"], 3, '0', STR_PAD_LEFT);
                                $date_joined = date("Y-m-d", strtotime($row["created_at"]));

                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($formatted_user_id) . "</td>";
                                echo "<td>" . htmlspecialchars($row["username"]) . "</td>";
                                echo "<td>" . htmlspecialchars($row["email"]) . "</td>";
                                echo "<td>" . htmlspecialchars(ucfirst($row["role"])) . "</td>";
                                echo "<td>" . htmlspecialchars($date_joined) . "</td>";
                                echo '<td><button class="edit-btn" onclick="editUser(this, ' . $row["user_id"] . ', \'' . htmlspecialchars($row["role"]) . '\')">Edit</button></td>';
                                echo "</tr>";
                              }
                            } else {
                              echo '<tr><td colspan="6">No users found.</td></tr>';
                            }
                            $conn_display->close();
                        }
                    ?>
                </tbody>
            </table>
        </div>

        <div id="animalProfile" class="section" style="display: none;">
            <iframe id="animalFrame" src="animal.php" ></iframe>
        </div>
        <div id="rehoming" class="section" style="display: none;">
             <iframe id="rehomeFrame" src="rehoming.php" ></iframe>
        </div>
       <div id="volunteer" class="section" style="display: none;">
            <iframe id="volunteerFrame" src="volunteermgmt.php" ></iframe>
        </div>
        <div id="donationManagement" class="section" style="display: none;">
            <iframe id="donationFrame" src="donation.php"></iframe>
        </div>
    </div> 

    <div id="roleChangeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">Convert User Role</div>
            <p>Select the new special role for this user:</p>
            <div style="display: flex; flex-direction: column; gap: 15px; margin-bottom: 20px;">
                <button class="btn-confirm" id="convertToVolunteerBtn" style="width: 100%; padding: 10px 0;">Convert to Volunteer</button>
                <button class="btn-confirm" id="convertToCaretakerBtn" style="width: 100%; padding: 10px 0;">Convert to Caretaker</button>
            </div>
            <div class="modal-actions" style="justify-content: center;">
                <button class="btn-cancel" onclick="closeModal()">Cancel</button>
            </div>
        </div>
    </div>
    <div id="removeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">Remove Special Role</div>
            <p>Are you sure you want to remove this user's role (Volunteer or Caretaker) and revert them to a standard User?</p>
            <div class="modal-actions">
                <button class="btn-cancel" onclick="closeModal()">Cancel</button>
                <button class="btn-confirm" id="confirmRemovalBtn">Confirm</button>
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
        // Global variables to store the current user being edited
        let currentRow = null;
        let currentUserId = null;

        const sidebar = document.querySelector(".sidebar");
        const dashboardHeader = document.getElementById("dashboardHeader");
        sidebar.classList.add("collapsed");
        const homepage = document.getElementById("chp");
        if (homepage) homepage.style.display = "block";
        document.querySelectorAll(".section").forEach(sec => sec.style.display = "none");
        if (dashboardHeader) dashboardHeader.classList.add("active");

        window.showSection = function(event, sectionId) {
            if (event) {
                event.preventDefault();
            }
            const sections = document.querySelectorAll('#mainContent > div');
            sections.forEach(sec => {
                sec.style.display = 'none';
            });
            const targetSection = document.getElementById(sectionId);
            if (targetSection) {
                targetSection.style.display = 'block';
            }
            const sidebarItems = document.querySelectorAll('.sidebar ul li');
            sidebarItems.forEach(item => item.classList.remove('active'));
            const logoutBtn = document.getElementById('logoutBtn');
            if (logoutBtn) logoutBtn.classList.remove('active');
            if (dashboardHeader) dashboardHeader.classList.remove('active');
            if (sectionId === 'chp') {
                if (dashboardHeader) {
                    dashboardHeader.classList.add('active');
                }
            } else {
                const activeItem = document.querySelector(`.sidebar ul li[onclick*="'${sectionId}'"]`);
                if (activeItem) {
                    activeItem.classList.add('active');
                }
                if (targetSection && targetSection.querySelector('iframe')) {
                    const iframe = targetSection.querySelector('iframe');
                    if (iframe.src) iframe.src = iframe.src;
                }
            }
        }

        window.toggleSidebar = function(event) {
            if (event) event.stopPropagation();
            const main = document.getElementById("mainContent");
            const navbar = document.querySelector(".navbar");
            sidebar.classList.toggle("collapsed");
            if (sidebar.classList.contains("collapsed")) {
                if (main) main.style.marginLeft = "70px";
                if (navbar) navbar.style.left = "70px";
                sidebar.classList.add("close");
                document.body.classList.remove("sidebar-open");
            } else {
                if (main) main.style.marginLeft = "260px";
                if (navbar) navbar.style.left = "260px";
                sidebar.classList.remove("close");
                document.body.classList.add("sidebar-open");
            }
        }

        //  FILTER & SORT (No changes here)
        const filterColumn = document.getElementById("filterColumn");
        const sortBy = document.getElementById("sortBy");
        const findBtn = document.getElementById("findBtn");
        const tbody = document.querySelector("table tbody");
        if(filterColumn) {
            filterColumn.addEventListener("change", () => {
                sortBy.innerHTML = '<option value="" disabled selected>Sort by</option>';
                if (filterColumn.value === "role") {
                    sortBy.innerHTML += `<option value="role-user">User</option><option value="role-volunteer">Volunteer</option><option value="role-caretaker">Caretaker</option>`;
                } else if (["id", "name", "date"].includes(filterColumn.value)) {
                    sortBy.innerHTML += `<option value="asc">Ascending</option><option value="desc">Descending</option>`;
                }
            });
        }
        if(findBtn) {
            findBtn.addEventListener("click", () => {
                const col = filterColumn.value;
                const sort = sortBy.value;
                const searchInput = document.getElementById("searchInput").value.toLowerCase();
                const rows = Array.from(tbody.rows);
                rows.forEach(row => {
                    const rowText = row.innerText.toLowerCase();
                    row.style.display = (searchInput && !rowText.includes(searchInput)) ? "none" : "";
                });
                if (col && sort) {
                    const visibleRows = rows.filter(r => r.style.display !== "none");
                    visibleRows.sort((a, b) => {
                        if (col === "role") {
                            const aRole = a.cells[3].innerText.trim();
                            const bRole = b.cells[3].innerText.trim();
                            if (sort === "role-user") return aRole === "User" && bRole !== "User" ? -1 : 1;
                            if (sort === "role-volunteer") return aRole === "Volunteer" && bRole !== "Volunteer" ? -1 : 1;
                            if (sort === "role-caretaker") return aRole === "Caretaker" && bRole !== "Caretaker" ? -1 : 1;
                        }
                        if (col === "id") return sort === "asc" ? a.cells[0].innerText.localeCompare(b.cells[0].innerText) : b.cells[0].innerText.localeCompare(a.cells[0].innerText);
                        if (col === "name") return sort === "asc" ? a.cells[1].innerText.localeCompare(b.cells[1].innerText) : b.cells[1].innerText.localeCompare(a.cells[1].innerText);
                        if (col === "date") {
                            const aDate = new Date(a.cells[4].innerText).getTime();
                            const bDate = new Date(b.cells[4].innerText).getTime();
                            return sort === "asc" ? aDate - bDate : bDate - aDate;
                        }
                        return 0;
                    });
                    visibleRows.forEach(r => tbody.appendChild(r));
                }
            });
        }

        // --- START: USER EDIT LOGIC (No changes here) ---
        const roleChangeModal = document.getElementById("roleChangeModal");
        const removeModal = document.getElementById("removeModal");
        
        window.editUser = function(button, userId, currentRole) {
            currentRow = button.closest("tr");
            currentUserId = userId; 

            if (currentRole.toLowerCase() === "user") {
                if (roleChangeModal) roleChangeModal.style.display = "block";
            } else {
                if (removeModal) removeModal.style.display = "block";
            }
        }
        
        function updateUserRoleInDB(newRole) {
            if (!currentUserId) {
                alert("Error: No user selected.");
                return;
            }

            const formData = new FormData();
            formData.append('user_id', currentUserId);
            formData.append('role', newRole);
            
            fetch('', {
                method: 'POST',
                headers: { "X-Requested-With": "XMLHttpRequest" },
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Server responded with status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    const roleCell = currentRow.cells[3];
                    roleCell.textContent = newRole.charAt(0).toUpperCase() + newRole.slice(1);

                    const editButton = currentRow.cells[5].querySelector('.edit-btn');
                    if (editButton) {
                        editButton.setAttribute('onclick', `editUser(this, ${currentUserId}, '${newRole}')`);
                    }
                    
                    closeModal();
                } else {
                    alert("Update Failed: " + data.message);
                }
            })
            .catch(error => {
                console.error('Fetch Error:', error);
                alert("An error occurred while communicating with the server. Check the console (F12) for more details.");
            });
        }

        document.getElementById("convertToVolunteerBtn").onclick = () => updateUserRoleInDB('volunteer');
        document.getElementById("convertToCaretakerBtn").onclick = () => updateUserRoleInDB('caretaker');
        document.getElementById("confirmRemovalBtn").onclick = () => updateUserRoleInDB('user');

        window.closeModal = function() {
            if (roleChangeModal) roleChangeModal.style.display = "none";
            if (removeModal) removeModal.style.display = "none";
            currentRow = null;
            currentUserId = null;
        }
        // --- END: USER EDIT LOGIC ---


        // --- NOTIFICATION & LOGOUT LOGIC ---
        const notificationIcon = document.getElementById("notificationIcon");
        const notificationDropdown = document.getElementById("notificationDropdown");
        
        // Notification Toggle Logic
        if (notificationIcon) {
            notificationIcon.addEventListener('click', (event) => {
                event.stopPropagation();
                notificationDropdown.classList.toggle('show');
            });
        }
        document.addEventListener('click', (event) => {
            if (notificationDropdown && notificationDropdown.classList.contains('show') && !notificationIcon.contains(event.target)) {
                notificationDropdown.classList.remove('show');
            }
        });

        // Logout Logic (No changes here)
        const logoutBtn = document.getElementById("logoutBtn");
        const logoutModal = document.getElementById("logoutModal");
        if (logoutBtn && logoutModal) {
            logoutBtn.addEventListener("click", () => {
                document.querySelectorAll(".sidebar ul li").forEach(li => li.classList.remove("active"));
                dashboardHeader.classList.remove("active");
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
        window.closeLogoutModal = function() {
            if (logoutModal) logoutModal.style.display = "none";
            if (logoutModal) logoutModal.setAttribute("aria-hidden", "true");
            if (logoutBtn) logoutBtn.classList.remove("active");
        }
        window.confirmLogout = function() {
            window.location.href = "../loginFile/login.php";
        }
    });
</script>
</body>
</html>