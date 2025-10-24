<?php
// ###############################################################
// ##                 START OF API LOGIC                        ##
// ###############################################################

// --- Helper function to connect to the DB for API calls ---
function getApiConnection() {
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "rrmsp_db";
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Connection failed: ' . $conn->connect_error]);
        exit;
    }
    return $conn;
}

// Check if the file is being requested for an API action
if (isset($_GET['action'])) {
    
    header('Content-Type: application/json');
    $conn = getApiConnection();

    // --- API Action: Get Volunteer Application Details ---
    if ($_GET['action'] == 'get_details') {
        $application_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($application_id <= 0) {
            echo json_encode(['error' => 'Invalid application ID.']);
            exit;
        }
        $sql = "SELECT * FROM volunteer_info WHERE application_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $application_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            echo json_encode($result->fetch_assoc());
        } else {
            echo json_encode(['error' => 'No volunteer found with that ID.']);
        }
        $stmt->close();
    }

    // --- API Action: Get Activity Details ---
    elseif ($_GET['action'] == 'get_activity_details') {
        $activity_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($activity_id <= 0) {
            echo json_encode(['error' => 'Invalid activity ID.']);
            exit;
        }
        $sql = "SELECT * FROM activity_timeline WHERE activity_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $activity_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            echo json_encode($result->fetch_assoc());
        } else {
            echo json_encode(['error' => 'No activity found with that ID.']);
        }
        $stmt->close();
    }
    
    // --- MODIFIED API Action: Update Activity Details ---
    elseif ($_GET['action'] == 'update_activity' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $activity_id = intval($_POST['activityId']);
        $timeline_start = $_POST['timelineStart'];
        $timeline_end = $_POST['timelineEnd'];
        $time_slot_text = $_POST['timeSlotText'];
        $schedule_days = $_POST['schedule_days'];
        $volunteer_id = intval($_POST['volunteer_id']);
        $volunteer_name = $_POST['volunteer_name'];
        $assigned_date = $_POST['assignedDate'];
        $task_type = $_POST['task_type'];
        $status = $_POST['status'];
        
        $assigned_by = 1; // TODO: Replace with $_SESSION['user_id']

        if ($activity_id <= 0 || $volunteer_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid ID.']);
            exit;
        }

        $sql = "UPDATE activity_timeline SET 
                    timeline_start = ?, timeline_end = ?, time_slot_text = ?, schedule_days = ?, 
                    volunteer_id = ?, volunteer_name = ?, assigned_date = ?, 
                    task_type = ?, status = ?, assigned_by = ? 
                WHERE activity_id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssisissii", 
            $timeline_start, $timeline_end, $time_slot_text, $schedule_days,
            $volunteer_id, $volunteer_name, $assigned_date,
            $task_type, $status, $assigned_by, $activity_id
        );

        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        $stmt->close();
    }

    // --- NEW API Action: Add New Activity ---
    elseif ($_GET['action'] == 'add_activity' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $timeline_start = $_POST['timelineStart'];
        $timeline_end = $_POST['timelineEnd'];
        $time_slot_text = $_POST['timeSlotText'];
        $schedule_days = $_POST['schedule_days'];
        $volunteer_id = intval($_POST['volunteer_id']);
        $volunteer_name = $_POST['volunteer_name'];
        $assigned_date = $_POST['assignedDate'];
        $task_type = $_POST['task_type'];
        $status = $_POST['status'];
        
        $assigned_by = 1; // TODO: Replace with $_SESSION['user_id']

        if ($volunteer_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid Volunteer ID.']);
            exit;
        }

        $sql = "INSERT INTO activity_timeline (
                    timeline_start, timeline_end, time_slot_text, schedule_days, 
                    volunteer_id, volunteer_name, assigned_date, 
                    task_type, status, assigned_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssissssi", 
            $timeline_start, $timeline_end, $time_slot_text, $schedule_days,
            $volunteer_id, $volunteer_name, $assigned_date,
            $task_type, $status, $assigned_by
        );

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'new_id' => $conn->insert_id]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        $stmt->close();
    }

    // ###############################################################
    // ##              START OF FIXED API LOGIC (APPROVAL)        ##
    // ###############################################################
    elseif ($_GET['action'] == 'update_approval_status' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $application_id = isset($_POST['application_id']) ? intval($_POST['application_id']) : 0;
        $status = isset($_POST['status']) ? $_POST['status'] : 'pending';
        
        if ($application_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid application ID.']);
            exit;
        }

        // Set approval_date to NOW() if approved, else set to NULL
        $approval_date = ($status == 'approved') ? date('Y-m-d H:i:s') : null;

        $sql = "UPDATE volunteer_info SET approval_status = ?, approval_date = ? WHERE application_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $status, $approval_date, $application_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        $stmt->close();
    }
    // ###############################################################
    // ##                END OF FIXED API LOGIC (APPROVAL)          ##
    // ###############################################################


    // ###############################################################
    // ##            START OF FIXED API LOGIC (ACTIVITY TASK)       ##
    // ###############################################################
    elseif ($_GET['action'] == 'update_activity_task' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $activity_id = isset($_POST['activity_id']) ? intval($_POST['activity_id']) : 0;
        $task_type = isset($_POST['task_type']) ? $_POST['task_type'] : '';

        if ($activity_id <= 0 || empty($task_type)) {
            echo json_encode(['success' => false, 'error' => 'Invalid data.']);
            exit;
        }

        // We also update the last_updated timestamp
        $sql = "UPDATE activity_timeline SET task_type = ?, last_updated = NOW() WHERE activity_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $task_type, $activity_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        $stmt->close();
    }
    // ###############################################################
    // ##             END OF FIXED API LOGIC (ACTIVITY TASK)        ##
    // ###############################################################


    $conn->close();
    exit;
}
// ###############################################################
// ##                  END OF API LOGIC                         ##
// ###############################################################

session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "rrmsp_db";

$conn = new mysqli($servername, $username, $password, $dbname); 

if ($conn->connect_error) {
  die("Connection failed: ". $conn->connect_error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <title>Volunteer Management</title>
  <style>
    /* ... [All CSS from line 175 to 629 is unchanged] ... */
    body {
      font-family: Arial, sans-serif;
      background: #f9f7f6;
      padding: 0;
      margin: 0;
    }
    
    html, body {
      -ms-overflow-style: none;
      scrollbar-width: none;
      overflow-y: scroll;
    }
    
    body::-webkit-scrollbar {
      display: none;
    }
    
    .tab-buttons {
        display: flex;
        background: #fff;
        padding: 6px;
        width: 50%; 
        border-radius: 5px;
        gap: 15px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.05); 
    }
    
    .tab-button {
        flex: 1;
        border: none;
        border-radius: 8px;
        background: transparent;
        color: #555;
        font-size: 15px;
        font-weight: 600;
        padding: 10px;
    }

    .tab-button.active {
        background: #cd8c5f;
        color: #fff;
    }

    .tab-button:hover {
        background: #cd8c5f;
        color: #fff;
    }

    .section {display: none;}
    .section.active {display: block;}

    h2, h3 {color: #444;}
    
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        background: white;
    }

    th,
    td {
        text-align: center; 
        padding: 12px 15px;
        border: 1px solid #ccc;
        word-wrap: break-word;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    
    #volunteerApproval td:nth-child(3),
    #volunteerApproval td:nth-child(4),
    #volunteerApproval td:nth-child(5),
    #volunteerApproval th:nth-child(3),
    #volunteerApproval th:nth-child(4),
    #volunteerApproval th:nth-child(5),
    #volunteerActivities td:nth-child(5),
    #volunteerActivities td:nth-child(8),
    #volunteerActivities th:nth-child(5), 
    #volunteerActivities th:nth-child(8) {
        text-align: center;
    }
    
    #volunteerActivities td:nth-child(4) {
        text-align: center;
    }
    
    #evaluationHistory table th,
    #evaluationHistory table td {
      text-align: center;
      vertical-align: middle;
    }
    
    #evaluationHistory table td:nth-child(2) {
      text-align: left;
    }
    
    #performanceEvaluation table th,
    #performanceEvaluation table td {
        text-align: center;
        vertical-align: middle;
        white-space: normal;
    }
    #performanceEvaluation table td:first-child {
        text-align: left;
    }


    th {
        background-color: #cd8c5f;
        font-weight: 600;
        color: #ffffff;
    }

    td {background-color: #fff;}
    input[type="text"] {text-align: center;} 

    .top-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 20px;  
    }

    .search-bar {
        display: flex;
        flex: 1;
        align-items: center;
        background: #fff;
        border-radius: 5px;
        padding: 5px 10px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        height: 40px;
        width: 100%;
        max-width: 750px; 
    }

    .search-bar input {
        flex: 1;
        justify-items: left;
        border: none;
        outline: none;
        padding: 8px 12px;
        font-size: 14px;
        color: #333;  
        text-align: left;
    }

    .search-actions {
        display: flex;
        gap: 10px;
        margin-left: 10px;
        align-items: center;  
    }

    .filter-wrapper {
        display: flex;
        align-items: center;
        background: #eee;
        padding: 1px 10px;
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
    
    .search-actions .find {
      display: flex;
      align-items: center;
      gap: 6px;
      background: #cd8c5f;
      color: #fff;
      border: none;
      border-radius: 30px;
      padding: 6px 14px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
    }

    .view-btn {
      justify-content: center;
      border: 1px solid #cd8c5f;
      background-color: #fff;
      width: 80%;
      color: #cd8c5f;
      font-size: 13px;
      border-radius: 5px; 
      font-weight: 600;
      padding: 6px 10px;
    }

    .approval-select {
      width: 170px;
      padding: 6px 35px 8px 15px; 
      font-weight: 600;
      color: #fff;
      background-color: #cd8c5f;
      border: none;
      border-radius: 5px;
      text-align: center;
      cursor: pointer;
      appearance: none;
      -webkit-appearance: none;
      -moz-appearance: none; 
      background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 292.4 292.4"><path fill="white" d="M287 69.4a17.6 17.6 0 0 0-13.4-6.4H18.7a17.6 17.6 0 0 0-13.4 6.4A17.6 17.6 0 0 0 0 82.8c0 5.8 2.3 11.4 6.4 15.5l129.5 129.6a17.6 17.6 0 0 0 24.8 0l129.5-129.6c4.1-4.1 6.4-9.7 6.4-15.5a17.6 17.6 0 0 0-5.4-12.8z"/></svg>');
      background-repeat: no-repeat;
      background-position: right 12px center;
      background-size: 14px 14px; 
    }

    .approval-select option {
      background-color: #bc7540;
      color: white;
      font-weight: 600;
      text-align: center;
      padding: 5px 10px;
    }

    .activity-status-dropdown {
        padding: 6px 10px;
        border-radius: 5px;
        font-size: 14px;
        font-weight: 600;
        width: 100%; 
        box-sizing: border-box;
        cursor: pointer;
        text-align: center;
        background-color: #cd8c5f;
        color: white;
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        background-image: url('data:image/svg+xml;charset=US-ASCII,%3Csvg%2Mxmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22white%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13.4-6.4H18.7a17.6%2017.6%200%200%200-13.4%206.4A17.6%2017.6%200%200%200%200%2082.8c0%205.8%202.3%2011.4%206.4%2015.5l129.5%20129.6a17.6%2017.6%200%200%200%2024.8%200l129.5-129.6c4.1-4.1%206.4-9.7%206.4-15.5a17.6%2017.6%200%200%200-5.4-12.8z%22%2F%3E%3C%2Fsvg%3E');
        background-repeat: no-repeat;
        background-position: right 8px center;
        background-size: 10px;
    }
    
    .status-cell {
        display: inline-block;
        width: 80%; 
    }
    
    .status-approved-info { 
        color: green; 
        font-weight: bold;
    }

    .status-pending { color: #cd8c5f; font-weight: bold; }
    .status-approved { color: green; font-weight: bold; }
    .status-rejected { color: red; font-weight: bold; }
    
    #performanceEvaluation {
      max-width: 1200px;
      margin: 0 auto 30px;
      background: white;
      padding: 20px;
      border-radius: 6px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
      color: #2f2f2f;
      overflow-x: auto;
    }
    
    .form-row-evaluation {
        display: flex;
        gap: 20px;
        margin-bottom: 20px;
    }

    .form-group-evaluation {
        flex: 1;
        min-width: 0; 
    }

    .form-group-evaluation label {
        margin: 0 0 6px;
        display: block;
    }


    #performanceEvaluation h2,
    #performanceEvaluation h3 {
      color: #444;
    }

    label {
      font-weight: bold;
      margin: 12px 0 6px;
      display: block;
    }

    select, input[type="text"], input[type="date"], textarea, input[type="time"] { 
      width: 100%;
      padding: 5px 10px;
      border: 1px solid #ccc;
      border-radius: 5px;
      box-sizing: border-box;
      font-size: 1rem;
      color: #2f2f2f;
      text-align: center;
    }
    
    #activityEditModal input:disabled {
      background-color: #f4f4f4;
      cursor: not-allowed;
      color: #777;
    }

    .form-group-evaluation select,
    .form-group-evaluation input[type="date"] {
        width: 100%;
    }

    textarea {
      min-height: 80px;
      resize: vertical;
    }

    .table-wrapper {
        max-height: 480px;     
        overflow-y: auto;   
        display: block;
        border: 1px solid #ddd;
        border-radius: 6px;
    }

    input[type="radio"] {
      cursor: pointer;
    }

    input[type="radio"]:focus + label {
      outline: 2px solid #cd8c5f;
      outline-offset: 2px;
    }

    .action-buttons {
      margin-top: 20px;
      display: flex;
      gap: 10px;
      justify-content: flex-end;
    }
    
    /* ############################################################### */
    /* ##              START OF MODIFIED CSS (BUTTON)               ## */
    /* ############################################################### */
    .add-activity-btn {
      background-color: #28a745; /* MODIFIED: Green color */
      border: none;
      color: white;
      padding: 8px 14px;
      font-size: 14px;
      font-weight: 600;
      border-radius: 5px;
      cursor: pointer;
      transition: background-color 0.2s ease;
      height: 40px; /* MODIFIED: Match search bar height */
      margin-left: 10px; /* MODIFIED: Add spacing */
      /* float: right; (REMOVED) */
      /* margin-bottom: -10px; (REMOVED) */
    }
    .add-activity-btn:hover {
      background-color: #218838; /* MODIFIED: Darker green hover */
    }
    /* ############################################################### */
    /* ##                END OF MODIFIED CSS (BUTTON)               ## */
    /* ############################################################### */

    .action-buttons button {
      background-color: #cd8c5f;
      border: none;
      color: white;
      padding: 7px 12px;
      font-size: 14px;
      border-radius: 4px;
      cursor: pointer;
      transition: background-color 0.2s ease;
    }

    .action-buttons button:hover {
      background-color: #b8734d;
    }

    #cancel {
      background-color: #6c757d;
    }

    #cancel:hover {
      background-color: #495057;
    }


    #volunteerApproval td a {
      text-decoration: none;
      color: #000;
    }

    
    .star-rating {
      display: flex;
      flex-direction: row-reverse;
      gap: 8px;
      justify-content: center;
      font-size: 1.5rem;
    }

    .star-rating input[type="radio"] {
      display: none;
    }

    .star-rating label {
      color: #ccc;
      cursor: pointer;
      transition: color 0.2s;
      user-select: none;
      line-height: 1;
    }

    .star-rating label:hover,
    .star-rating label:hover ~ label {
      color: #cd8c5f;
    }

    .star-rating input[type="radio"]:checked ~ label,
    .star-rating input[type="radio"]:checked + label {
      color: #cd8c5f;
    }

    #evaluationHistory {
      max-width: 100%;
      margin: 0 auto 30px;
      margin-top: 30px;
      background: white;
      padding: 20px;
      border-radius: 6px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
      color: #2f2f2f;
      overflow-x: auto;
    }

    #evaluationHistory h2 {
      color: #444;
    }


    .view-details-btn {
      background-color: #cd8c5f;
      border: none;
      color: white;
      padding: 6px 10px;
      font-size: 0.9rem;
      border-radius: 4px;
      cursor: pointer;
      transition: background-color 0.2s ease;
    }

    .view-details-btn:hover {
      background-color: #b8734d;
    }
    
    .activity-action-btn {
        padding: 5px 10px;
        margin: 2px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-weight: 600;
        font-size: 13px;
    }
    
    .activity-action-btn.edit {
        background-color: #cd8c5f;
        color: #fff;
    }
    
    .activity-action-btn.edit:hover {
        background-color: #b8734d;
    }

    .modal-overlay { 
        display: none; 
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        justify-content: center;
        align-items: center;
        z-index: 1000; 
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
    }

    .modal-content-box { 
        background: white;
        padding: 30px;
        border-radius: 8px;
        max-width: 600px; 
        width: 90%;
        position: relative;
        box-shadow: 0 8px 16px rgba(0,0,0,0.3); 
        max-height: 90vh; 
        overflow-y: auto;
        color: #2f2f2f;
        text-align: left; 
    }
    
    .modal-content-box h3, 
    .modal-content-box h4 {
        text-align: left;
    }

    .approval-modal-overlay .modal-content-box {
        max-width: 600px; 
        padding: 25px;
    }

    .activities-modal-overlay .modal-content-box {
        max-width: 500px; /* MODIFIED: Made wider */
        padding: 35px;
    }

    .evaluation-modal-overlay .modal-content-box {
        max-width: 800px; 
        padding: 20px;
    }

    .modal-content-box .close-btn { 
        position: absolute;
        top: 10px;
        right: 15px;
        font-size: 24px;
        cursor: pointer;
        color: #555;
    }
    
    .activity-row-group {
        display: flex;
        gap: 20px; 
        margin-bottom: 15px;
    }
    .activity-row-group .half-width { 
        flex: 1; 
    }
    
    .label-with-action { 
        display: flex;
        justify-content: space-between; 
        align-items: center; 
        margin-bottom: 5px; 
    }

    .action-btn-small {
        display: none;
    }

    .activity-form-group {
        margin-bottom: 15px;
        text-align: left;
    }
    .activity-form-group label {
        font-weight: bold;
        margin: 0 0 6px;
        display: block;
        text-align: left;
    }
    .activity-form-group input,
    .activity-form-group select {
        width: 100%;
        padding: 8px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
    }
    .activity-form-group .date-time-group {
        display: flex;
        gap: 10px;
    }
    
    .day-checklist {
        display: flex;
        gap: 0px; 
        padding: 4px 5px;
        border: 1px solid #ccc; 
        border-radius: 4px;
        background-color: #fff;
        overflow-x: auto; 
    }

    .day-checklist label {
        display: inline-flex;
        align-items: center;
        padding: 4px 5px;
        margin: 0; 
        font-size: 14px;
        font-weight: normal; 
        cursor: pointer;
        border-radius: 4px;
        transition: background-color 0.15s;
        user-select: none;
        white-space: nowrap;
    }

    .day-checklist label:hover {
        background-color: #f0f0f0;
    }

    .day-checklist input[type="checkbox"] {
        width: auto;
        cursor: pointer;
    }

    #modalContent ul {
      padding-left: 20px;
    }

    #modalContent li {
      margin-bottom: 8px;
    }
  </style>
</head>
<body>
  
  <div class="top-bar">
    <div class="tab-buttons">
      <button class="tab-button" id="approvalTabBtn" onclick="showSection('volunteerApproval', this)">Approval</button>
      <button class="tab-button" onclick="showSection('volunteerActivities', this)">Activities</button>
      <button class="tab-button" onclick="showSection('performanceEvaluation', this)">Performance Evaluation</button>
    </div>


    <div id="searchBar" class="search-bar">
      <input type="search" id="searchInput" placeholder="Search..."/>
      <div class="search-actions">
        <div class="filter-wrapper">
          <i class="fas fa-filter"></i>
          <select id="filterColumn">
            <option value="" disabled selected>Categories</option>
            <option value="0">Name</option>
            <option value="1">Initial Date</option>
            <option value="2">Status</option>
            <option value="3">Approval Date</option>
          </select>
        </div>
        <div class="filter-wrapper">
          <select id="filterValue">
            <option value="" disabled selected>Value</option>
          </select>
        </div>
        <button class="find" onclick="applyFilters()">
          <i class="fas fa-search"></i> Find
        </button>
      </div>
    </div>

    <div id="searchBarActivities" class="search-bar" style="display:none;">
      <input type="search" id="searchInputActivities" placeholder="Search..."/>
      <div class="search-actions">
        <div class="filter-wrapper">
          <i class="fas fa-filter"></i>
          <select id="filterColumnActivities">
            <option value="" disabled selected>Categories</option>
            <option value="0">Timeline</option>
            <option value="1">Time slot</option>
            <option value="2">Volunteer(s) Assigned</option>
            <option value="3">Task</option>
            <option value="4">Status</option>
            <option value="5">Assigned date</option>
            <option value="6">Last updated</option>
          </select>
        </div>
        <div class="filter-wrapper">
          <select id="filterValueActivities">
            <option value="">Value</option>
          </select>
        </div>
        <button class="find" onclick="applyFiltersActivities()">
          <i class="fas fa-search"></i> Find
        </button>
      </div>
    </div>

    <button class="add-activity-btn" id="addActivityBtn" onclick="showActivityAddModal()" style="display: none;">
      <i class="fas fa-plus"></i> Add Activity
    </button>
  
  </div>
  <div id="volunteerApproval" class="section active">
      <table id="incomingVolunteers">
        <thead>
          <tr>
            <th>Volunteer</th>
            <th>Initial submission date</th>
            <th>Information status</th>
            <th>Approval to start</th>
            <th>Approval to start (Date)</th>
            <th>Contact Information</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $sql = "SELECT application_id, first_name, last_name, submission_date, approval_status, approval_date, email, phone_number 
                    FROM volunteer_info 
                    ORDER BY submission_date DESC";
            $result = $conn->query($sql);
            if ($result->num_rows > 0) {
              while($row = $result->fetch_assoc()) {
                $fullName = htmlspecialchars($row['first_name']) . ' ' . htmlspecialchars($row['last_name']);
                $submissionDate = date("Y-m-d", strtotime($row['submission_date']));
                $contactInfo = htmlspecialchars($row['email'] ? $row['email'] : $row['phone_number']);
                $status = $row['approval_status'];
                $appId = $row['application_id'];
                $dateCellClass = ''; $dateCellContent = '';
                if ($status == 'approved') {
                    $dateCellClass = 'status-approved';
                    $dateCellContent = $row['approval_date'] ? date("F j, Y", strtotime($row['approval_date'])) : 'Approved';
                } elseif ($status == 'rejected') {
                    $dateCellClass = 'status-rejected'; $dateCellContent = 'Rejected';
                } else {
                    $dateCellClass = 'status-pending'; $dateCellContent = 'Pending';
                }
          ?>
                <tr data-id="<?php echo $appId; ?>">
                  <td><?php echo $fullName; ?></td>
                  <td><?php echo $submissionDate; ?></td>
                  
                  <td>
                    <?php if ($status == 'approved'): ?>
                      <span class="status-approved-info">Complete</span>
                    <?php else: ?>
                      <button class="view-btn" onclick="showApplicationDetails(this)">View Application</button>
                    <?php endif; ?>
                  </td>
                  <td>
                    <select class="approval-select">
                      <option value="pending" <?php if($status == 'pending') echo 'selected'; ?>>—</option>
                      <option value="approved" <?php if($status == 'approved') echo 'selected'; ?>>Approve</option>
                      <option value="rejected" <?php if($status == 'rejected') echo 'selected'; ?>>Reject</option>
                    </select>
                  </td>
                  <td class="approval-date <?php echo $dateCellClass; ?>"><?php echo $dateCellContent; ?></td>
                  <td><?php echo $contactInfo; ?></td>
                </tr>
          <?php } } else { ?>
              <tr><td colspan="6" style="text-align: center;">No volunteer applications found.</td></tr>
          <?php } ?>
        </tbody>
      </table>
    </div>

    <div id="applicationModal" class="modal-overlay approval-modal-overlay">
      <div class="modal-content-box">
          <span class="close-btn" onclick="closeApplicationModal()">&times;</span>
          <div id="applicationModalContent"></div>
      </div>
  </div>

  <div id="volunteerActivities" class="section">
    
    <table id="work-to-be-assigned">
      <thead>
        <tr>
          <th>Timeline</th>
          <th>Time slot</th>
          <th>Volunteer(s) Assigned</th>
          <th>Task</th>
          <th>Status</th>
          <th>Assigned date</th>
          <th>Last updated(Date)</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php
          $sql_act = "SELECT * FROM activity_timeline ORDER BY assigned_date DESC";
          $result_act = $conn->query($sql_act);
          if ($result_act && $result_act->num_rows > 0) {
            while($row = $result_act->fetch_assoc()) {
              $activity_id = $row['activity_id'];
              $timeline_start_formatted = date("M j, Y", strtotime($row['timeline_start']));
              $timeline_end_formatted = date("M j, Y", strtotime($row['timeline_end']));
              $timeline = $timeline_start_formatted . ' - ' . $timeline_end_formatted;
              $schedule_days = $row['schedule_days'] ? ' (' . htmlspecialchars($row['schedule_days']) . ')' : '';
              $timeslot = htmlspecialchars($row['time_slot_text']) . $schedule_days;
              $volunteerName = htmlspecialchars($row['volunteer_name']);
              $currentTask = $row['task_type'];
              $currentStatus = $row['status'];
              $assignedDate = date("Y-m-d", strtotime($row['assigned_date']));
              $lastUpdated = date("Y-m-d", strtotime($row['last_updated']));
        ?>
              <tr data-activity-id="<?php echo $activity_id; ?>">
                <td data-col="timeline"><?php echo $timeline; ?></td>
                <td data-col="timeslot"><?php echo $timeslot; ?></td> 
                <td data-col="volunteer"><?php echo $volunteerName; ?></td>
                <td>
                  <select class="activity-status-dropdown" onchange="updateActivityTask(this)">
                      <option value="Pet Care" <?php if($currentTask == 'Pet Care') echo 'selected'; ?>>Pet Care</option>
                      <option value="Feeding" <?php if($currentTask == 'Feeding') echo 'selected'; ?>>Feeding</option>
                      <option value="Grooming" <?php if($currentTask == 'Grooming') echo 'selected'; ?>>Grooming</option>
                      <option value="Maintenance" <?php if($currentTask == 'Maintenance') echo 'selected'; ?>>Maintenance</option>
                  </select>
                </td>
                <td data-col="status">
                  <span><?php echo htmlspecialchars($currentStatus); ?></span>
                </td>
                <td data-col="assigned_date"><?php echo $assignedDate; ?></td>
                <td data-col="last_updated"><?php echo $lastUpdated; ?></td>
                <td>
                  <button class="activity-action-btn edit" onclick="showActivityEditModal(this)">Edit</button>
                </td>
              </tr>
        <?php } } else { ?>
            <tr><td colspan="8" style="text-align: center;">No activities found in the database.</td></tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
    
  
  <?php
    // Fetch the list of all volunteers for the dropdown
    $volunteer_list = [];
    $sql_volunteers = "SELECT user_id, username FROM user_access_db WHERE role = 'volunteer' ORDER BY username ASC";
    $result_volunteers = $conn->query($sql_volunteers);
    if ($result_volunteers && $result_volunteers->num_rows > 0) {
        while ($vol_row = $result_volunteers->fetch_assoc()) {
            $volunteer_list[] = $vol_row;
        }
    }
  ?>
  
  <div id="activityEditModal" class="modal-overlay activities-modal-overlay">
    <div class="modal-content-box">
        <span class="close-btn" onclick="closeActivityEditModal()">&times;</span>
        <h3 id="activityModalTitle">Edit Volunteer Activity</h3>
        <form id="editActivityForm">
            <input type="hidden" id="editActivityId" name="activityId">
            
            <div class="activity-row-group">
                <div class="activity-form-group half-width">
                    <label for="editTimelineStart">Timeline Start Date:</label>
                    <input type="date" id="editTimelineStart" name="timelineStart" required>
                </div>
                <div class="activity-form-group half-width">
                    <label for="editTimelineEnd">Timeline End Date:</label>
                    <input type="date" id="editTimelineEnd" name="timelineEnd" required>
                </div>
            </div>

            <div class="activity-row-group">
                <div class="activity-form-group half-width">
                    <label for="editTimeSlotText">Time Slot</label>
                    <input type="text" id="editTimeSlotText" name="timeSlotText" placeholder="e.g., 10 AM - 12 PM" required>
                </div>
                <div class="activity-form-group half-width">
                    <label>Schedule (Days):</label>
                    <div class="day-checklist" id="editScheduleDays">
                        <label><input type="checkbox" name="scheduleDay" value="Mon"> M</label>
                        <label><input type="checkbox" name="scheduleDay" value="Tue"> T</label>
                        <label><input type="checkbox" name="scheduleDay" value="Wed"> W</label>
                        <label><input type="checkbox" name="scheduleDay" value="Thu"> Th</label>
                        <label><input type="checkbox" name="scheduleDay" value="Fri"> F</label>
                        <label><input type="checkbox" name="scheduleDay" value="Sat"> Sat</label>
                    </div>
                </div>
            </div>

            <div class="activity-form-group">
                <label for="editVolunteerSelect">Volunteer Assigned:</label>
                <select id="editVolunteerSelect" name="volunteer_id" required>
                    <option value="" disabled selected>Select a volunteer</option>
                    <?php
                      if (!empty($volunteer_list)) {
                          foreach ($volunteer_list as $volunteer) {
                              echo '<option value="' . $volunteer['user_id'] . '">' 
                                   . htmlspecialchars($volunteer['username']) 
                                   . '</option>';
                          }
                      } else {
                          echo '<option value="" disabled>No volunteers found</option>';
                      }
                    ?>
                </select>
            </div>
            
            <div class="activity-form-group">
                <label for="editTaskType">Task:</label>
                <select id="editTaskType" name="task_type" required>
                    <option value="Pet Care">Pet Care</option>
                    <option value="Feeding">Feeding</option>
                    <option value="Grooming">Grooming</option>
                    <option value="Maintenance">Maintenance</option>
                </select>
            </div>
            
            <div class="activity-form-group">
                <label for="editStatus">Status:</label>
                <select id="editStatus" name="status" required>
                    <option value="In progress">In progress</option>
                    <option value="Completed">Completed</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
            </div>
            
            <div class="activity-form-group">
                <label for="editAssignedDate">Assigned date:</label>
                <input type="date" id="editAssignedDate" name="assignedDate" required>
            </div>
            
            <div class="action-buttons">
              <button type="button" onclick="closeActivityEditModal()">Cancel</button>
              <button type="submit">Save Changes</button>
            </div>
        </form>
    </div>
  </div>
  <div id="performanceEvaluation" class="section">
  <form id="evaluationForm">
    <div class="form-row-evaluation">
      <div class="form-group-evaluation">
        <label for="volunteerName">Volunteer Name:</label>
        <select id="volunteerName" name="volunteerName" required>
          <option value="" disabled selected>Select Volunteer</option>
          <option value="Alice Dela Cruz">Alice Dela Cruz</option>
          <option value="Alan Abuena">Alan Abuena</option>
        </select>
      </div>
      <div class="form-group-evaluation">
        <label for="volunteerId">Volunteer ID:</label>
        <select id="volunteerId" name="volunteerId" required>
          <option value="" disabled selected>Select ID</option>
          <option value="V001">V001</option>
          <option value="V002">V002</option>
        </select>
      </div>
      <div class="form-group-evaluation">
        <label for="evaluationDate">Date of Evaluation:</label>
        <input type="date" id="evaluationDate" name="evaluationDate" required />
      </div>
    </div>
    <h3>Criteria Ratings</h3>
    <div class="table-wrapper">
    <table>
      <thead><tr><th>Criteria</th><th>Rating</th><th>Notes (Optional)</th></tr></thead>
      <tbody>
        <tr>
          <td>Punctuality</td>
          <td>
            <div class="star-rating">
              <input type="radio" id="punctuality5" name="punctuality" value="5" /><label for="punctuality5">&#9733;</label>
              <input type="radio" id="punctuality4" name="punctuality" value="4" /><label for="punctuality4">&#9733;</label>
              <input type="radio" id="punctuality3" name="punctuality" value="3" /><label for="punctuality3">&#9733;</label>
              <input type="radio" id="punctuality2" name="punctuality" value="2" /><label for="punctuality2">&#9733;</label>
              <input type="radio" id="punctuality1" name="punctuality" value="1" /><label for="punctuality1">&#9733;</label>
            </div>
          </td>
          <td><input type="text" name="notePunctuality" placeholder="Optional note..."></td>
        </tr>
        <tr>
          <td>Task Completion</td>
          <td>
            <div class="star-rating">
              <input type="radio" id="task5" name="task" value="5" /><label for="task5">&#9733;</label>
              <input type="radio" id="task4" name="task" value="4" /><label for="task4">&#9733;</label>
              <input type="radio" id="task3" name="task" value="3" /><label for="task3">&#9733;</label>
              <input type="radio" id="task2" name="task" value="2" /><label for="task2">&#9733;</label>
              <input type="radio" id="task1" name="task" value="1" /><label for="task1">&#9733;</label>
            </div>
          </td>
          <td><input type="text" name="noteTask" placeholder="Optional note..."></td>
        </tr>
        <tr>
          <td>Communication</td>
          <td>
            <div class="star-rating">
              <input type="radio" id="communication5" name="communication" value="5" /><label for="communication5">&#9733;</label>
              <input type="radio" id="communication4" name="communication" value="4" /><label for="communication4">&#9733;</label>
              <input type="radio" id="communication3" name="communication" value="3" /><label for="communication3">&#9733;</label>
              <input type="radio" id="communication2" name="communication" value="2" /><label for="communication2">&#9733;</label>
              <input type="radio" id="communication1" name="communication" value="1" /><label for="communication1">&#9733;</label>
            </div>
          </td>
          <td><input type="text" name="noteCommunication" placeholder="Optional note..."></td>
        </tr>
        <tr>
          <td>Teamwork</td>
          <td>
            <div class="star-setting">
              <input type="radio" id="teamwork5" name="teamwork" value="5" /><label for="teamwork5">&#9733;</label>
              <input type="radio" id="teamwork4" name="teamwork" value="4" /><label for="teamwork4">&#9733;</label>
              <input type="radio" id="teamwork3" name="teamwork" value="3" /><label for="teamwork3">&#9733;</label>
              <input type="radio" id="teamwork2" name="teamwork" value="2" /><label for="teamwork2">&#9733;</label>
              <input type="radio" id="teamwork1" name="teamwork" value="1" /><label for="teamwork1">&#9733;</label>
            </div>
          </td>
          <td><input type="text" name="noteTeamwork" placeholder="Optional note..."></td>
        </tr>
        <tr>
          <td>Attitude</td>
          <td>
            <div class="star-rating">
              <input type="radio" id="attitude5" name="attitude" value="5" /><label for="attitude5">&#9733;</label>
              <input type="radio" id="attitude4" name="attitude" value="4" /><label for="attitude4">&#9733;</label>
              <input type="radio" id="attitude3" name="attitude" value="3" /><label for="attitude3">&#9733;</label>
              <input type="radio" id="attitude2" name="attitude" value="2" /><label for="attitude2">&#9733;</label>
              <input type="radio" id="attitude1" name="attitude" value="1" /><label for="attitude1">&#9733;</label>
            </div>
          </td>
          <td><input type="text" name="noteAttitude" placeholder="Optional note..."></td>
        </tr>
      </tbody>
    </table>
    </div>
    <label for="additionalComments">Additional Comments:</label>
    <textarea id="additionalComments" name="additionalComments" placeholder="Add any further comments here..."></textarea>
    <div class="action-buttons">
      <button type="button" id="cancel">Cancel</button>
      <button type="submit" id="submit">Submit</button>
    </div>
  </form>
  <section id="evaluationHistory">
    <h2>Evaluation History</h2>
    <table>
      <thead><tr><th>Date</th><th>Volunteer Name</th><th>Volunteer ID</th><th>Average Rating</th><th>Details</th></tr></thead>
      <tbody>
        <tr>
          <td>April 15, 2025</td>
          <td>Alice Dela Cruz</td>
          <td>V001</td>
          <td>4.7</td>
          <td><button class="view-details-btn" data-id="1" onclick="showEvaluationDetails(this.dataset.id)">View</button></td>
        </tr>
        <tr>
          <td>April 18, 2025</td>
          <td>Bob Santos</td>
          <td>V002</td>
          <td>4.5</td>
          <td><button class="view-details-btn" data-id="2" onclick="showEvaluationDetails(this.dataset.id)">View</button></td>
        </tr>
      </tbody>
    </table>
  </section>
  </div>
  <div id="evaluationModal" class="modal-overlay evaluation-modal-overlay">
    D<div class="modal-content-box">
       <span class="close-btn" onclick="closeEvaluationModal()">&times;</span> 
       <div id="modalContent"></div>
      </div>
  </div>

<script>
    // 1. VARIABLE DECLARATIONS
    const applicationModal = document.getElementById('applicationModal');
    const evaluationModal = document.getElementById('evaluationModal'); 
    const activityEditModal = document.getElementById('activityEditModal'); 
    const filterColumn = document.getElementById('filterColumn');
    const filterValue = document.getElementById('filterValue');
    const searchInput = document.getElementById('searchInput'); 
    const tableBody = document.querySelector('#incomingVolunteers tbody'); 
    let rows = []; 
    const filterColumnActivities = document.getElementById('filterColumnActivities');
    const filterValueActivities = document.getElementById('filterValueActivities');
    const searchInputActivities = document.getElementById('searchInputActivities'); 
    const rowsActivities = document.querySelectorAll('#work-to-be-assigned tbody tr');
    const volunteerNameSelect = document.getElementById('volunteerName');
    const volunteerIdSelect = document.getElementById('volunteerId');
    const evaluationForm = document.getElementById('evaluationForm');
    
    // --- MODIFIED: Activity Edit Form variables ---
    const editActivityForm = document.getElementById('editActivityForm');
    const activityModalTitle = document.getElementById('activityModalTitle');
    const editActivityId = document.getElementById('editActivityId');
    const editTimelineStart = document.getElementById('editTimelineStart'); 
    const editTimelineEnd = document.getElementById('editTimelineEnd'); 
    const editTimeSlotText = document.getElementById('editTimeSlotText'); 
    const editScheduleDays = document.getElementById('editScheduleDays'); 
    const editVolunteerSelect = document.getElementById('editVolunteerSelect'); 
    const editTaskType = document.getElementById('editTaskType');
    const editStatus = document.getElementById('editStatus');
    const editAssignedDate = document.getElementById('editAssignedDate');
    
    // --- Evaluation Data (Static) ---
    const evaluationData = {
        1: { name:"Alice Dela Cruz", id:"V001", date:"2025-04-15", ratings:{punctuality:5,taskCompletion:5,communication:5,teamwork:4,attitude:5}, notes:{punctuality:"Always on time",taskCompletion:"Excellent, exceeded expectations",communication:"Clear and concise",teamwork:"Good collaboration",attitude:"Highly positive"}, comments:"Alice is an outstanding volunteer and a pleasure to work with."},
        2: { name:"Bob Santos", id:"V002", date:"2025-04-18", ratings:{punctuality:4,taskCompletion:4,communication:4,teamwork:5,attitude:5}, notes:{punctuality:"Once had minor delay",taskCompletion:"Very reliable",communication:"Good",teamwork:"Excellent team player",attitude:"Motivated"}, comments:"Bob is a highly motivated and reliable team member."},
        3: { name:"Pedro Reyes", id:"V003", date:"2025-09-05", ratings:{punctuality:3,taskCompletion:4,communication:4,teamwork:3,attitude:4}, notes:{punctuality:"A bit late once",taskCompletion:"Very responsible",communication:"Communicates well",teamwork:"Needs improvement",attitude:"Good"}, comments:"Great potential"}
    };
    let nextId = 4;
    const volunteerMap = { "Alice Dela Cruz": "V001", "Alan Abuena": "V002", "Bob Smith": "V003", "Bob Santos": "V004" };
    const idMap = Object.fromEntries( Object.entries(volunteerMap).map(([name, id]) => [id, name]) );
    
    // --- Utility Functions ---
    const formatDate = (dateString) => {
        if (!dateString) return '';
        if (dateString.match(/^\d{4}-\d{2}-\d{2}$/)) { dateString += 'T00:00:00'; }
        const options = { year: 'numeric', month: 'short', day: 'numeric', timeZone: 'UTC' };
        try { return new Date(dateString).toLocaleDateString('en-US', options).replace(/,/g, ''); } 
        catch (e) { return dateString; }
    }
    const parseDate = (dateStr) => {
        try {
            const date = new Date(dateStr);
            if (!isNaN(date.getTime())) { return date.toISOString().split('T')[0]; }
        } catch (e) {}
        if (dateStr && dateStr.match(/^\d{4}-\d{2}-\d{2}$/)) { return dateStr; }
        return null;
    }
    
    /* -------------------------------------------
        SECTION SWITCHING & INITIAL LOAD
    ------------------------------------------- */
    
    // ###############################################################
    // ##         MODIFIED JAVASCRIPT (showSection Function)        ##
    // ###############################################################
    window.showSection = function(sectionId, clickedButton) { 
        const sections = document.querySelectorAll('.section');
        const buttons = document.querySelectorAll('.tab-button');
        sections.forEach(sec => sec.classList.remove('active'));
        buttons.forEach(btn => btn.classList.remove('active'));
        document.getElementById(sectionId).classList.add('active');
        if (clickedButton) clickedButton.classList.add('active'); 

        const searchBarApproval = document.getElementById('searchBar');
        const searchBarActivities = document.getElementById('searchBarActivities');
        
        // NEW: Get the "Add Activity" button
        const addBtn = document.getElementById('addActivityBtn'); 

        if (searchBarApproval && searchBarActivities) {
            searchBarApproval.style.display = (sectionId === 'volunteerApproval') ? "flex" : "none";
            searchBarActivities.style.display = (sectionId === 'volunteerActivities') ? "flex" : "none";
            
            // NEW: Toggle the button visibility based on the section
            if (addBtn) {
                // Use 'inline-block' so it respects margin and height
                addBtn.style.display = (sectionId === 'volunteerActivities') ? "inline-block" : "none";
            }
        }
    }
    // ###############################################################
    // ##        END OF MODIFIED JAVASCRIPT (showSection Function)  ##
    // ###############################################################

    window.addEventListener('DOMContentLoaded', () => {
        if (applicationModal) applicationModal.style.display = 'none';
        if (evaluationModal) evaluationModal.style.display = 'none';
        if (activityEditModal) activityEditModal.style.display = 'none';
        window.showSection('volunteerApproval', document.getElementById('approvalTabBtn')); 
        if(volunteerNameSelect && volunteerNameSelect.options.length > 1) {
            volunteerNameSelect.selectedIndex = 1;
            syncVolunteerFields(volunteerNameSelect);
        }
        refreshRows();
    });
    
    // ###############################################################
    // ##         NEW & MODIFIED: ACTIVITIES MODAL JAVASCRIPT       ##
    // ###############################################################
    
    // --- NEW: Function to open the modal for ADDING ---
    window.showActivityAddModal = function() {
        editActivityForm.reset();
        editScheduleDays.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
            checkbox.checked = false;
        });
        activityModalTitle.textContent = "Add Volunteer Activity";
        editActivityId.value = '0'; // '0' signals "Add Mode"
        editTaskType.value = 'Pet Care';
        editStatus.value = 'In progress';
        editAssignedDate.value = new Date().toISOString().split('T')[0];
        activityEditModal.style.display = 'flex';
    }

    // --- MODIFIED: Function to open the modal for EDITING ---
    window.showActivityEditModal = function(buttonElement) {
        const row = buttonElement.closest('tr');
        const activityId = row.getAttribute('data-activity-id');
        
        editActivityForm.reset();
        editScheduleDays.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
            checkbox.checked = false;
        });
        activityModalTitle.textContent = "Edit Volunteer Activity";
        
        fetch('volunteermgmt.php?action=get_activity_details&id=' + activityId)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert('Error: ' + data.error);
                    return;
                }
                editActivityId.value = data.activity_id;
                editTimelineStart.value = parseDate(data.timeline_start); 
                editTimelineEnd.value = parseDate(data.timeline_end); 
                editTimeSlotText.value = data.time_slot_text;
                if (data.schedule_days) {
                    const days = data.schedule_days.split(',');
                    days.forEach(day => {
                        const checkbox = editScheduleDays.querySelector(`input[value="${day.trim()}"]`);
                        if (checkbox) { checkbox.checked = true; }
                    });
                }
                editVolunteerSelect.value = data.volunteer_id; 
                editTaskType.value = data.task_type;
                editStatus.value = data.status;
                editAssignedDate.value = parseDate(data.assigned_date);
                activityEditModal.style.display = 'flex';
            })
            .catch(error => {
                console.error('Fetch error:', error);
                alert('An error occurred while fetching activity details.');
            });
    }

    // --- Close modal function (unchanged) ---
    window.closeActivityEditModal = function() {
        activityEditModal.style.display = 'none';
    }
    
    // --- MODIFIED: Submit handler (now handles BOTH Add and Edit) ---
    editActivityForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const activityId = editActivityId.value;
        const isEditMode = (activityId && activityId !== '0');
        
        const formData = new FormData(editActivityForm);
        const volunteerName = editVolunteerSelect.options[editVolunteerSelect.selectedIndex].text;
        formData.append('volunteer_name', volunteerName);
        
        const selectedDays = [];
        editScheduleDays.querySelectorAll('input[name="scheduleDay"]:checked').forEach(checkbox => {
            selectedDays.push(checkbox.value);
        });
        const scheduleString = selectedDays.join(',');
        formData.append('schedule_days', scheduleString);

        const apiUrl = isEditMode ? 
            'volunteermgmt.php?action=update_activity' : 
            'volunteermgmt.php?action=add_activity';

        fetch(apiUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (isEditMode) {
                    // EDIT SUCCESS: Update the row in the table
                    const row = document.querySelector(`tr[data-activity-id="${activityId}"]`);
                    if (row) {
                        const newTimelineStart = editTimelineStart.value;
                        const newTimelineEnd = editTimelineEnd.value;
                        const newTimeSlotText = editTimeSlotText.value;
                        const newAssignedDate = editAssignedDate.value;
                        const displaySchedule = selectedDays.length > 0 ? ` (${scheduleString})` : '';
                        
                        row.querySelector('[data-col="timeline"]').textContent = `${formatDate(newTimelineStart)} - ${formatDate(newTimelineEnd)}`;
                        row.querySelector('[data-col="timeslot"]').textContent = newTimeSlotText + displaySchedule; 
                        row.querySelector('[data-col="volunteer"]').textContent = volunteerName;
                        row.querySelector('select.activity-status-dropdown').value = formData.get('task_type');
                        row.querySelector('[data-col="status"] span').textContent = formData.get('status');
                        row.querySelector('[data-col="assigned_date"]').textContent = newAssignedDate; 
                        row.querySelector('[data-col="last_updated"]').textContent = new Date().toISOString().split('T')[0];
                    }
                    alert("Activity details updated successfully!");
                } else {
                    // ADD SUCCESS: Just reload the page
                    alert("Activity added successfully!");
                    location.reload(); 
                }
                closeActivityEditModal();
            } else {
                alert('Error saving data: ' + data.error);
            }
        })
        .catch(error => {
            console.error('Save error:', error);
            alert('An error occurred while saving the activity.');
        });
    });

    /* -------------------------------------------
        APPROVAL & SEARCH LOGIC
    ------------------------------------------- */
    
    function refreshRows() {
        if (tableBody) {
            rows = Array.from(tableBody.querySelectorAll('tr'));
        }
    }

    function sortTable(colIndex, direction) {
        refreshRows(); 
        rows.sort((a, b) => {
            const valA = a.children[colIndex].textContent.trim();
            const valB = b.children[colIndex].textContent.trim();
            let comparison = 0;
            if (colIndex === 0) { 
                const nameA = valA.toLowerCase();
                const nameB = valB.toLowerCase();
                if (nameA < nameB) comparison = -1;
                if (nameA > nameB) comparison = 1;
            } else if (colIndex === 1 || colIndex === 4) { 
                const dateA = new Date(valA);
                const dateB = new Date(valB);
                if (dateA.toString() !== 'Invalid Date' && dateB.toString() !== 'Invalid Date') {
                    comparison = dateA.getTime() - dateB.getTime();
                } else {
                    if (valA < valB) comparison = -1;
                    if (valA > valB) comparison = 1;
                }
            }
            return direction === 'asc' ? comparison : -comparison;
        });
        rows.forEach(row => tableBody.appendChild(row));
    }

    window.applyFilters = function() {
        const searchTerm = searchInput.value.toLowerCase();
        const colIndex = filterColumn.value !== "" ? parseInt(filterColumn.value) : null;
        const filterVal = filterValue.value.toLowerCase();
        if ((colIndex === 0 || colIndex === 1 || colIndex === 4) && (filterVal === 'asc' || filterVal === 'desc')) {
            sortTable(colIndex, filterVal);
            rows.forEach(row => {
                let rowText = row.innerText.toLowerCase();
                let show = !searchTerm || rowText.includes(searchTerm);
                row.style.display = show ? "" : "none";
            });
            return; 
        }
        refreshRows(); 
        rows.forEach(row => {
            let rowText = row.innerText.toLowerCase();
            let show = true;
            if (searchTerm && !rowText.includes(searchTerm)) { show = false; }
            if (show && colIndex !== null && filterVal) {
                let cellText;
                if (colIndex === 3) { cellText = row.children[colIndex].querySelector('select').value.trim().toLowerCase(); } 
                else { cellText = row.children[colIndex].textContent.trim().toLowerCase(); }
                if (cellText !== filterVal) show = false;
            }
            row.style.display = show ? "" : "none";
        });
    }

    filterColumn.addEventListener('change', () => {
        filterValue.innerHTML = '<option value="">Value</option>';
        if (filterColumn.value === "") { applyFilters(); return; }
        const colIndex = parseInt(filterColumn.value);
        const values = new Set();
        refreshRows(); 
        if (colIndex === 0) { 
            const options = [ { value: 'asc', text: 'Ascending (A-Z)' }, { value: 'desc', text: 'Descending (Z-A)' } ];
            options.forEach(opt => { const option = document.createElement('option'); option.value = opt.value; option.textContent = opt.text; filterValue.appendChild(option); });
        } else if (colIndex === 1 || colIndex === 4) { 
            const options = [ { value: 'asc', text: 'Ascending (Oldest to Newest)' }, { value: 'desc', text: 'Descending (Newest to Oldest)' } ];
            options.forEach(opt => { const option = document.createElement('option'); option.value = opt.value; option.textContent = opt.text; filterValue.appendChild(option); });
        } 
        else {
            rows.forEach(row => {
                let text;
                if (colIndex === 3) { text = row.children[colIndex].querySelector('select').value.trim(); } 
                else { text = row.children[colIndex].textContent.trim(); }
                if (text) values.add(text);
            });
            values.forEach(val => { const option = document.createElement('option'); option.value = val.toLowerCase(); option.textContent = val; filterValue.appendChild(option); });
        }
        applyFilters(); 
    });
    filterValue.addEventListener('change', applyFilters);
    searchInput.addEventListener('keyup', applyFilters); 

    window.applyFiltersActivities = function() {
        const input = searchInputActivities.value.toLowerCase();
        const filterCol = filterColumnActivities.value;
        const filterVal = filterValueActivities.value.toLowerCase();
        const table = document.getElementById("work-to-be-assigned"); 
        const rows = table.getElementsByTagName("tr");
        for (let i = 1; i < rows.length; i++) {
            let cells = rows[i].getElementsByTagName("td");
            let match = true;
            if (input) {
                match = false;
                for (let j = 0; j < cells.length; j++) { if (cells[j].innerText.toLowerCase().includes(input)) { match = true; break; } }
            }
            if (match && filterCol !== "" && filterVal) {
                const colIndex = parseInt(filterCol, 10);
                const cellContent = cells[colIndex];
                let cellText = "";
                if (colIndex === 3) { cellText = cellContent.querySelector('select')?.value.toLowerCase() || ""; } 
                else if (colIndex === 4) { cellText = cellContent.querySelector('span')?.textContent.toLowerCase() || ""; } 
                else { cellText = cellContent?.innerText.toLowerCase() || ""; }
                if (cellText !== filterVal) { match = false; }
            }
            rows[i].style.display = match ? "" : "none";
        }
    }
    filterColumnActivities.addEventListener('change', () => {
        filterValueActivities.innerHTML = '<option value="">Value</option>';
        if (filterColumnActivities.value === "") { applyFiltersActivities(); return; }
        const colIndex = parseInt(filterColumnActivities.value);
        const values = new Set();
        const localRows = document.querySelectorAll('#work-to-be-assigned tbody tr'); // Use a local variable
        localRows.forEach(row => {
            const cellContent = row.children[colIndex];
            let text;
            if (colIndex === 3) { text = cellContent.querySelector('select')?.value.trim(); } 
            else if (colIndex === 4) { text = cellContent.querySelector('span')?.textContent.trim(); }
            else { text = cellContent.textContent.trim(); }
            if (text) values.add(text);
        });
        values.forEach(val => { const option = document.createElement('option'); const trimmedVal = val.trim(); option.value = trimmedVal.toLowerCase(); option.textContent = trimmedVal; filterValueActivities.appendChild(option); });
        applyFiltersActivities(); 
    });
    filterValueActivities.addEventListener('change', applyFiltersActivities);
    searchInputActivities.addEventListener('keyup', applyFiltersActivities); 

    // ###############################################################
    // ##          START OF FIXED JAVASCRIPT (ACTIVITY TASK)        ##
    // ###############################################################
    window.updateActivityTask = function (selectElement) { 
        const task = selectElement.value;
        const row = selectElement.closest('tr');
        const activityId = row.getAttribute('data-activity-id');
        
        // This is just visual, so we leave it
        selectElement.classList.remove('activity-status-confirmed', 'activity-status-working', 'activity-status-pending');
        if (task === 'Pet Care' || task === 'Grooming') { selectElement.classList.add('activity-status-confirmed'); } 
        else if (task === 'Feeding' || task === 'Maintenance') { selectElement.classList.add('activity-status-working'); } 

        // --- ADDED: AJAX call to save the change ---
        const formData = new FormData();
        formData.append('activity_id', activityId);
        formData.append('task_type', task);

        fetch('volunteermgmt.php?action=update_activity_task', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Activity task saved successfully.');
                // Update the 'Last Updated' cell to today's date
                const updatedCell = row.querySelector('[data-col="last_updated"]');
                if (updatedCell) {
                    updatedCell.textContent = new Date().toISOString().split('T')[0];
                }
            } else {
                alert('Error saving task: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            alert('An error occurred while saving the task.');
        });
    }
    // ###############################################################
    // ##            END OF FIXED JAVASCRIPT (ACTIVITY TASK)        ##
    // ###############################################################


    // ###############################################################
    // ##         START OF FIXED JAVASCRIPT (APPROVAL STATUS)       ##
    // ###############################################################
    if (tableBody) {
      tableBody.addEventListener("change", function(event) {
          if (event.target.classList.contains("approval-select")) {
              const select = event.target;
              const row = select.closest("tr");
              const dateCell = row.querySelector(".approval-date");
              const viewButton = row.querySelector('.view-btn');
              const infoStatusCell = viewButton ? viewButton.closest('td') : null;
              
              const newStatus = select.value;
              const applicationId = row.getAttribute('data-id');
              
              // --- Visual update (happens immediately) ---
              dateCell.classList.remove('status-approved', 'status-rejected', 'status-pending');
              if (newStatus === "approved") {
                  const today = new Date();
                  const formattedDate = today.toLocaleDateString("en-US", { year: "numeric", month: "long", day: "numeric" });
                  dateCell.textContent = formattedDate;
                  dateCell.classList.add('status-approved'); 
                  if (infoStatusCell) { infoStatusCell.innerHTML = 'Complete'; infoStatusCell.classList.add('status-approved-info'); }
              } 
              else if (newStatus === "rejected") { dateCell.textContent = "Rejected"; dateCell.classList.add('status-rejected'); } 
              else { dateCell.textContent = "Pending"; dateCell.classList.add('status-pending'); }
              
              // --- ADDED: AJAX call to save the status ---
              const formData = new FormData();
              formData.append('application_id', applicationId);
              formData.append('status', newStatus);

              fetch('volunteermgmt.php?action=update_approval_status', {
                  method: 'POST',
                  body: formData
              })
              .then(response => response.json())
              .then(data => {
                  if (data.success) {
                      console.log('Approval status saved successfully.');
                  } else {
                      alert('Error saving status: ' + (data.error || 'Unknown error'));
                      // Optional: Revert the dropdown if save fails
                      // select.value = ... (previous value)
                  }
              })
              .catch(error => {
                  console.error('Fetch error:', error);
                  alert('An error occurred while saving the status.');
              });
          }
      });
    }
    // ###############################################################
    // ##           END OF FIXED JAVASCRIPT (APPROVAL STATUS)       ##
    // ###############################################################


    /* -------------------------------------------
        APPLICATION MODAL LOGIC (Unchanged)
    ------------------------------------------- */
    window.closeApplicationModal = function (){ 
        applicationModal.style.display = 'none';
    }
    window.showApplicationDetails = function(buttonElement) {
        const row = buttonElement.closest('tr'); 
        const volunteerId = row.getAttribute('data-id'); 
        const modalContent = document.getElementById('applicationModalContent');
        modalContent.innerHTML = '<h3>Loading Application...</h3>';
        applicationModal.style.display = 'flex';
        if (!volunteerId) {
            modalContent.innerHTML = '<h3>Error</h3><p>Could not find volunteer ID.</p>';
            return;
        }
        fetch('volunteermgmt.php?action=get_details&id=' + volunteerId)
            .then(response => {
                if (!response.ok) { throw new Error('Network response was not ok'); }
                return response.json();
            })
            .then(data => {
                if (data.error) { throw new Error(data.error); }
                const val = (text) => text ? text : '<em>Not provided</em>';
                let availability = [];
                if (data.availability_weekdays == 1) availability.push('Weekdays');
                if (data.availability_evenings == 1) availability.push('Evenings');
                if (data.availability_weekends == 1) availability.push('Weekends');
                const availabilityText = availability.length > 0 ? availability.join(', ') : 'Not specified';
                modalContent.innerHTML = `
                    <h3>Volunteer Application: ${val(data.first_name)} ${val(data.last_name)}</h3>
                    <h4>Personal Information</h4>
                    <ul>
                        <li><strong>Email:</strong> ${val(data.email)}</li>
                        <li><strong>Mobile:</strong> ${val(data.phone_number)}</li>
                        <li><strong>Date of Birth:</strong> ${val(data.birthday)} (Age: ${val(data.age)})</li>
                        <li><strong>Sex:</strong> ${val(data.sex)}</li>
                        <li><strong>Address:</strong> ${val(data.street_address)}, ${val(data.city)}, ${val(data.province)}</li>
                    </ul><hr>
                    <h4>Background & Skills</h4>
                    <ul>
                        <li><strong>Work/Occupation:</strong> ${val(data.work)}</li>
                        <li><strong>Workplace/School:</strong> ${val(data.workplace_school)}</li>
                        <li><strong>Special Skills:</strong> ${val(data.special_skills)}</li>
                        <li><strong>Pet Experience:</strong> ${val(data.pet_experience)}</li>
                    </ul><hr>
                    <h4>Volunteer Interests</h4>
                    <ul>
                        <li><strong>Reason for Volunteering:</strong> ${val(data.volunteer_reason)}</li>
                        <li><strong>Community Service Interest:</strong> ${val(data.community_service_interest)}</li>
                        <li><strong>Availability Frequency:</strong> ${val(data.availability_frequency)}</li>
                        <li><strong>Available Times:</strong> ${availabilityText}</li>
                    </ul>
                `;
            })
            .catch(error => {
                console.error('Error fetching application details:', error);
                modalContent.innerHTML = `<h3>Error Loading Application</h3><p>Could not load details.</p><p><strong>Error:</strong> ${error.message}</p>`;
            });
    }

    /* -------------------------------------------
        PERFORMANCE EVALUATION LOGIC (Unchanged)
    ------------------------------------------- */
    function syncVolunteerFields(changedSelect){
        if(changedSelect === volunteerNameSelect){
            volunteerIdSelect.value = volunteerMap[volunteerNameSelect.value] || "";
        } else {
            const name = Object.keys(volunteerMap).find(key => volunteerMap[key] === volunteerIdSelect.value);
            volunteerNameSelect.value = name || "";
        }
    }
    volunteerNameSelect.addEventListener('change', () => syncVolunteerFields(volunteerNameSelect));
    volunteerIdSelect.addEventListener('change', () => syncVolunteerFields(volunteerIdSelect));
    
    window.closeEvaluationModal = function (){ 
        document.getElementById('evaluationModal').style.display = 'none';
    }
    
    if (evaluationForm) {
        evaluationForm.addEventListener('submit', function(e){
            e.preventDefault();
            const name = volunteerNameSelect.value;
            const id = volunteerIdSelect.value;
            const date = document.getElementById('evaluationDate').value;
            const comments = document.getElementById('additionalComments').value;
            const ratings = {};
            ['punctuality','task','communication','teamwork','attitude'].forEach(key => {
                const checked = document.querySelector(`input[name="${key}"]:checked`);
                const dataKey = key === 'task' ? 'taskCompletion' : key;
                ratings[dataKey] = checked ? parseInt(checked.value) : 0;
            });
            const notes = {
                punctuality: document.querySelector('input[name="notePunctuality"]').value,
                taskCompletion: document.querySelector('input[name="noteTask"]').value,
                communication: document.querySelector('input[name="noteCommunication"]').value,
                teamwork: document.querySelector('input[name="noteTeamwork"]').value,
                attitude: document.querySelector('input[name="noteAttitude"]').value,
            };
            const ratingValues = Object.values(ratings);
            const totalRating = ratingValues.reduce((sum, current) => sum + current, 0);
            const averageRating = (totalRating / ratingValues.length).toFixed(1);
            evaluationData[nextId] = { name, id, date, ratings, notes, comments };
            const tableBodyHistory = document.querySelector('#evaluationHistory tbody');
            const tr = document.createElement('tr');
            tr.innerHTML = `
            <td>${new Date(date).toLocaleDateString("en-US", { year: "numeric", month: "long", day: "numeric" })}</td>
            <td>${name}</td>
            <td>${id}</td>
            <td>${averageRating}</td>
            <td><button class="view-details-btn" data-id="${nextId}" onclick="showEvaluationDetails(this.dataset.id)">View</button></td>
            `;
            tableBodyHistory.appendChild(tr);
            nextId++;
            evaluationForm.reset();
            alert('Evaluation successfully submitted!');
        });
    }

    window.showEvaluationDetails = function (id) { 
        const data = evaluationData[id];
        if (!data) return;
        const ratingValues = Object.values(data.ratings);
        const totalRating = ratingValues.reduce((sum, current) => sum + current, 0);
        const averageRating = totalRating / ratingValues.length;
        let content = `
            <div class="close-btn" onclick="closeEvaluationModal()">&times;</div> 
            <h3>Evaluation Details for ${data.name} (${data.id})</h3>
            <p><strong>Date:</strong> ${new Date(data.date).toLocaleDateString("en-US", { year: "numeric", month: "long", day: "numeric" })}</p>
            <hr>
            <h4>Ratings (Average: ${averageRating.toFixed(1)})</h4>
            <ul>
                <li><strong>Punctuality:</strong> ${data.ratings.punctuality} (${data.notes.punctuality || 'No notes'})</li>
                <li><strong>Task Completion:</strong> ${data.ratings.taskCompletion} (${data.notes.taskCompletion || 'No notes'})</li>
                <li><strong>Communication:</strong> ${data.ratings.communication} (${data.notes.communication || 'No notes'})</li>
                <li><strong>Teamwork:</strong> ${data.ratings.teamwork} (${data.notes.teamwork || 'No notes'})</li>
                <li><strong>Attitude:</strong> ${data.ratings.attitude} (${data.notes.attitude || 'No notes'})</li>
            </ul>
            <h4>Comments</h4>
            <p>${data.comments}</p>
        `;
        document.getElementById('modalContent').innerHTML = content;
        document.getElementById('evaluationModal').style.display = 'flex';
    }
</script>

<?php
  // Finally, close the main page connection
  $conn->close();
?>
</body>
</html>