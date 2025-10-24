<?php
// Start session to handle success messages and display them via modal
session_start();

// 1. DATABASE CONNECTION DETAILS
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "rrmsp_db"; 

// Define a common upload directory
$UPLOAD_DIR = "uploads/"; 

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection and stop if it fails
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error); 
}

// ====================================================
// *** NEW: FETCH CHECKUP NOTIFICATIONS (PHP) ***
// ====================================================
$notification_pets = [];
$notification_count = 0;

// Calculate date range (Today up to 7 days from now)
$today = date('Y-m-d');
$seven_days_later = date('Y-m-d', strtotime('+7 days'));

// Query to select pets with NextCheckupDate within the next 7 days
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
$stmt_notif->bind_param("ss", $today, $seven_days_later);
$stmt_notif->execute();
$result_notif = $stmt_notif->get_result();

if ($result_notif) {
    while($row = $result_notif->fetch_assoc()) {
        $notification_pets[] = $row;
    }
    $notification_count = count($notification_pets);
}
if ($stmt_notif) $stmt_notif->close();
// ====================================================
// *** END NEW NOTIFICATION FETCH ***
// ====================================================


/**
 * Helper function modified to use the ORIGINAL FILENAME.
 * WARNING: This practice risks file overwriting if two files have the same name.
 * @param array $file The $_FILES array entry.
 * @param string $uploadDir The target upload directory.
 * @return array An array containing 'success' (bool) and either 'path' (string) or 'message' (string).
 */
function handleFileUploadOriginalName($file, $uploadDir) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'No file uploaded or upload error.'];
    }

    $file_tmp_path = $file['tmp_name'];
    $file_name = $file['name']; // *** USING ORIGINAL FILENAME AS REQUESTED ***
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($file_ext, $allowed_exts)) {
        return ['success' => false, 'message' => 'Invalid file type. Only JPG, JPEG, PNG, GIF are allowed.'];
    }

    // The destination path includes the original filename
    $dest_path = $uploadDir . $file_name;

    if (!is_dir($uploadDir)) {
        // Create the directory if it doesn't exist
        mkdir($uploadDir, 0777, true);
    }
    
    if (move_uploaded_file($file_tmp_path, $dest_path)) {
        return ['success' => true, 'path' => $dest_path]; 
    } else {
        return ['success' => false, 'message' => "Failed to move uploaded file. Check folder permissions."];
    }
}


// ----------------------------------------------------
// 5. HANDLE NEW PET SUBMISSION
// ----------------------------------------------------
if (isset($_POST['save_pet'])) {
    // 1. Sanitize/Prepare Data
    $pet_name = $_POST['petsname'] ?? '';
    $species = $_POST['species'] ?? '';
    $breed = $_POST['breed'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $age = $_POST['age'] ?? ''; 
    $status = $_POST['currentstatus'] ?? '';
    $intake_date = $_POST['intakedate'] ?? '';
    
    $photo_path = "assets/default_paw.png"; 

    // 2. File Upload Handling - USING ORIGINAL NAME FUNCTION
    if (isset($_FILES['petphoto']) && $_FILES['petphoto']['error'] == 0) {
        $upload_result = handleFileUploadOriginalName($_FILES['petphoto'], $UPLOAD_DIR);
        if ($upload_result['success']) {
            $photo_path = $upload_result['path'];
        } else {
            $_SESSION['error_message'] = $upload_result['message'];
            header("Location: animal.php");
            exit;
        }
    }
    
    // 3. Insert data into the Pets table (without PetID)
    $sql_insert = "INSERT INTO Pets (PetName, Species, Breed, Gender, Age, CurrentStatus, IntakeDate, PhotoPath) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql_insert);
    $stmt->bind_param("ssssssss", $pet_name, $species, $breed, $gender, $age, $status, $intake_date, $photo_path);
    
    if ($stmt->execute()) {
        $last_id = $stmt->insert_id;
        $formatted_pet_id = 'P' . str_pad($last_id, 4, '0', STR_PAD_LEFT);
        
        $sql_update_id = "UPDATE Pets SET PetID = ? WHERE PetKey = ?";
        $stmt_update = $conn->prepare($sql_update_id);
        $stmt_update->bind_param("si", $formatted_pet_id, $last_id);
        $stmt_update->execute();
        $stmt_update->close();
        
        $_SESSION['success_message'] = "New Pet Record Added Successfully!";
        header("Location: animal.php");
        exit;
    } else {
        $_SESSION['error_message'] = "Database Error: " . $stmt->error;
        header("Location: animal.php");
        exit;
    }
    $stmt->close();
}

// ----------------------------------------------------
// HANDLE NEW RESCUE SUBMISSION
// ----------------------------------------------------
if (isset($_POST['save_rescue'])) {
    // Start a transaction to ensure both inserts succeed or fail together
    $conn->begin_transaction();

    try {
        // --- Part 1: Insert into Pets table first ---
        $pet_name = $_POST['petsname'] ?? 'Unnamed';
        $species = $_POST['species'] ?? 'Unknown';
        $breed = $_POST['breed'] ?? 'Unknown';
        $gender = $_POST['gender'] ?? 'Unknown';
        $age = $_POST['ageatrescue'] ?? 'Unknown'; // Use age at rescue for the pet's initial age
        $status = $_POST['currentstatus'] ?? 'Rescue'; // Use Rescue as default status
        $intake_date = $_POST['rescuedate'] ?? date('Y-m-d'); // Use rescue date as intake date
        $photo_path = "assets/default_paw.png"; // Default photo for rescues (no upload in this form)

        $sql_insert_pet = "INSERT INTO Pets (PetName, Species, Breed, Gender, Age, CurrentStatus, IntakeDate, PhotoPath) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_pet = $conn->prepare($sql_insert_pet);
        $stmt_pet->bind_param("ssssssss", $pet_name, $species, $breed, $gender, $age, $status, $intake_date, $photo_path);
        
        if (!$stmt_pet->execute()) {
            throw new Exception("Error adding pet record: " . $stmt_pet->error);
        }

        // Get the PetKey of the new pet
        $last_pet_key = $stmt_pet->insert_id;
        $stmt_pet->close();

        // --- Part 2: Generate and Update PetID in the new Pets record ---
        $formatted_pet_id = 'P' . str_pad($last_pet_key, 4, '0', STR_PAD_LEFT);
        $sql_update_id = "UPDATE Pets SET PetID = ? WHERE PetKey = ?";
        $stmt_update = $conn->prepare($sql_update_id);
        $stmt_update->bind_param("si", $formatted_pet_id, $last_pet_key);
        
        if (!$stmt_update->execute()) {
            throw new Exception("Error updating PetID: " . $stmt_update->error);
        }
        $stmt_update->close();

        // --- Part 3: Insert into RescueHistory table using the new PetKey ---
        $rescuer = $_POST['rescuerreportedby'] ?? 'Anonymous';
        $age_at_rescue = $_POST['ageatrescue'] ?? 'Unknown';
        $rescue_date = $_POST['rescuedate'] ?? date('Y-m-d');
        $location = $_POST['locationofrescue'] ?? 'Unknown';
        
        $sql_insert_rescue = "INSERT INTO RescueHistory (PetKey, RescuerReportedBy, AgeAtRescue, RescueDate, LocationOfRescue) VALUES (?, ?, ?, ?, ?)";
        $stmt_rescue = $conn->prepare($sql_insert_rescue);
        $stmt_rescue->bind_param("issss", $last_pet_key, $rescuer, $age_at_rescue, $rescue_date, $location);

        if (!$stmt_rescue->execute()) {
            throw new Exception("Error adding rescue history: " . $stmt_rescue->error);
        }
        $stmt_rescue->close();

        // If all queries were successful, commit the transaction
        $conn->commit();
        $_SESSION['success_message'] = "New Rescue Record Added! Pet record also created.";

    } catch (Exception $e) {
        // If any query failed, roll back the transaction to prevent partial data
        $conn->rollback();
        $_SESSION['error_message'] = "Database Transaction Failed: " . $e->getMessage();
    }
    
    header("Location: animal.php");
    exit;
}

// ----------------------------------------------------
// HANDLE NEW MEDICAL ASSESSMENT SUBMISSION (UPDATED LOGIC: Prevent Deceased Pet Assessment)
// ----------------------------------------------------
if (isset($_POST['save_medical'])) {
    // 1. Sanitize/Prepare Data
    $pet_key = $_POST['petkey'] ?? 0; // The foreign key linking to Pets table
    $health_status = $_POST['healthstatus'] ?? '';
    $vaccination_details = $_POST['vaccinationdetails'] ?? '';
    $medical_history = $_POST['medicalhistory'] ?? '';
    $spayneuter_status = $_POST['spayneuterstatus'] ?? '';
    $care_needs = $_POST['careneeds'] ?? '';
    $next_checkup_date = $_POST['nextcheckupdate'] ?? NULL; // Can be NULL

    // Simple validation
    if (empty($pet_key) || !is_numeric($pet_key) || $pet_key <= 0) {
        $_SESSION['error_message'] = "Invalid or missing Pet Key. Please select a valid Pet.";
        header("Location: animal.php");
        exit;
    }

    // --- NEW LOGIC: Check Pet Status ---
    $sql_check_status = "SELECT CurrentStatus FROM Pets WHERE PetKey = ?";
    $stmt_check = $conn->prepare($sql_check_status);
    $stmt_check->bind_param("i", $pet_key);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($row = $result_check->fetch_assoc()) {
        $status = $row['CurrentStatus'];
        $stmt_check->close();

        if ($status === 'Deceased / Cremated') {
            $_SESSION['error_message'] = "Cannot add a medical assessment for a pet marked as 'Deceased / Cremated'.";
            header("Location: animal.php");
            exit;
        }
    } else {
        $stmt_check->close();
        $_SESSION['error_message'] = "Pet not found in database.";
        header("Location: animal.php");
        exit;
    }
    // --- END NEW LOGIC ---

    // 2. Insert data into the PetAssessments table
    $sql_insert = "INSERT INTO PetAssessments (PetKey, HealthStatus, VaccinationDetails, MedicalHistory, SpayNeuterStatus, CareNeeds, NextCheckupDate) 
                   VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql_insert);
    $stmt->bind_param("issssss", 
        $pet_key, 
        $health_status, 
        $vaccination_details, 
        $medical_history, 
        $spayneuter_status, 
        $care_needs, 
        $next_checkup_date
    );
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "New Pet Assessment Added Successfully!";
    } else {
        $_SESSION['error_message'] = "Database Error: " . $stmt->error;
    }
    if ($stmt) $stmt->close();
    
    header("Location: animal.php");
    exit;
}
// ----------------------------------------------------
// END HANDLE NEW MEDICAL ASSESSMENT SUBMISSION
// ----------------------------------------------------


// ----------------------------------------------------
// 6. HANDLE PET EDIT SUBMISSION
// ----------------------------------------------------
if (isset($_POST['update_pet'])) {
    $pet_key = $_POST['petkey'] ?? 0; 
    $pet_name = $_POST['petsname'] ?? '';
    $species = $_POST['species'] ?? '';
    $breed = $_POST['breed'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $age = $_POST['age'] ?? ''; 
    $status = $_POST['currentstatus'] ?? '';
    $intake_date = $_POST['intakedate'] ?? '';
    
    $new_photo_path = null;

    // File Upload Handling - USING ORIGINAL NAME FUNCTION
    if (isset($_FILES['edit_photo']) && $_FILES['edit_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload_result = handleFileUploadOriginalName($_FILES['edit_photo'], $UPLOAD_DIR);
        if ($upload_result['success']) {
            $new_photo_path = $upload_result['path'];
        } else {
            $_SESSION['error_message'] = $upload_result['message'];
            header("Location: animal.php");
            exit;
        }
    }

    $sql_update = "UPDATE Pets 
                   SET PetName = ?, Species = ?, Breed = ?, Gender = ?, Age = ?, CurrentStatus = ?, IntakeDate = ?";
    $params = [$pet_name, $species, $breed, $gender, $age, $status, $intake_date];
    $types = "sssssss";

    if ($new_photo_path !== null) {
        $sql_update .= ", PhotoPath = ?";
        $params[] = $new_photo_path;
        $types .= "s";
    }

    $sql_update .= " WHERE PetKey = ?";
    $params[] = $pet_key;
    $types .= "i";
    
    $stmt = $conn->prepare($sql_update);
    // Use the splat operator (...) to pass the parameters dynamically
    $stmt->bind_param($types, ...$params); 
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Pet Record Updated Successfully!";
        header("Location: animal.php");
        exit;
    } else {
        $_SESSION['error_message'] = "Database Error: " . $stmt->error;
        header("Location: animal.php");
        exit;
    }
    if ($stmt) $stmt->close();
}

// ----------------------------------------------------
// HANDLE RESCUE EDIT SUBMISSION
// ----------------------------------------------------
if (isset($_POST['update_rescue'])) {
    $conn->begin_transaction();

    try {
        // Get IDs from the form
        $history_id = $_POST['historyid'] ?? 0;
        $pet_key = $_POST['petkey'] ?? 0;

        // Part 1: Update the associated record in the Pets Table
        $pet_name = $_POST['petsname'] ?? '';
        $species = $_POST['species'] ?? '';
        $breed = $_POST['breed'] ?? '';
        $gender = $_POST['gender'] ?? '';

        $sql_update_pet = "UPDATE Pets SET PetName = ?, Species = ?, Breed = ?, Gender = ? WHERE PetKey = ?";
        $stmt_pet = $conn->prepare($sql_update_pet);
        $stmt_pet->bind_param("ssssi", $pet_name, $species, $breed, $gender, $pet_key);
        
        if (!$stmt_pet->execute()) {
            throw new Exception("Error updating pet details: " . $stmt_pet->error);
        }
        if ($stmt_pet) $stmt_pet->close();

        // Part 2: Update the record in the RescueHistory Table
        $rescuer = $_POST['rescuerreportedby'] ?? '';
        $age_at_rescue = $_POST['ageatrescue'] ?? '';
        $rescue_date = $_POST['rescuedate'] ?? '';
        $location = $_POST['locationofrescue'] ?? '';

        $sql_update_rescue = "UPDATE RescueHistory SET RescuerReportedBy = ?, AgeAtRescue = ?, RescueDate = ?, LocationOfRescue = ? WHERE HistoryID = ?";
        $stmt_rescue = $conn->prepare($sql_update_rescue);
        $stmt_rescue->bind_param("ssssi", $rescuer, $age_at_rescue, $rescue_date, $location, $history_id);

        if (!$stmt_rescue->execute()) {
            throw new Exception("Error updating rescue details: " . $stmt_rescue->error);
        }
        if ($stmt_rescue) $stmt_rescue->close();

        // If both updates were successful, commit the transaction
        $conn->commit();
        $_SESSION['success_message'] = "Rescue Record Updated Successfully!";
        
    } catch (Exception $e) {
        // If anything failed, roll back the transaction
        $conn->rollback();
        $_SESSION['error_message'] = "Database Transaction Failed: " . $e->getMessage();
    }
    
    header("Location: animal.php");
    exit;
}


// ----------------------------------------------------
// 2. FETCH DATA FOR PET INFORMATION TABLE 
// ----------------------------------------------------
$pets_data = [];
$sql_pets = "SELECT PetKey, PetID, PetName, Species, Breed, Gender, Age, CurrentStatus, IntakeDate, PhotoPath FROM Pets";
$result_pets = $conn->query($sql_pets);

if ($result_pets && $result_pets->num_rows > 0) {
    while($row = $result_pets->fetch_assoc()) {
        $pets_data[] = $row;
    }
}

// 3. FETCH DATA FOR RESCUE HISTORY TABLE
$rescue_data = [];
$sql_rescue = "
    SELECT r.HistoryID, r.PetKey, p.PetID, p.PetName, r.RescuerReportedBy, r.DateEncoded, p.Species, p.Breed, p.Gender, r.AgeAtRescue, r.RescueDate, r.LocationOfRescue
    FROM RescueHistory r
    JOIN Pets p ON r.PetKey = p.PetKey
";
$result_rescue = $conn->query($sql_rescue);
if ($result_rescue && $result_rescue->num_rows > 0) {
    while($row = $result_rescue->fetch_assoc()) {
        $rescue_data[] = $row;
    }
}

// 4. FETCH DATA FOR MEDICAL ASSESSMENT CARDS
$medical_data = [];
$sql_medical = "
    SELECT pa.*, p.PetName, p.Species, p.PetKey 
    FROM PetAssessments pa
    JOIN Pets p ON pa.PetKey = p.PetKey
";
$result_medical = $conn->query($sql_medical);
if ($result_medical && $result_medical->num_rows > 0) {
    while($row = $result_medical->fetch_assoc()) {
        $medical_data[] = $row;
    }
}

// Close connection before HTML starts
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Animal Information</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; background: #f9f7f3; margin: 0; padding: 0; }
        .top-bar { display: flex; align-items: flex-start; align-items: center; margin-bottom: 20px; width: 100%; padding: 0 20px; box-sizing: border-box; }
        .tab-buttons { display: flex; background: #fff; padding: 6px; width: 40%; border-radius: 5px; gap: 15px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
        .tab-button { flex: 1; border: none; border-radius: 8px; background: transparent; color: #555; font-size: 15px; font-weight: 600; padding: 10px; transition: all 0.2s ease;  }
        .tab-button.active { background: #cd8c5f; color: #fff; box-shadow: 0 4px 4px rgba(0, 0, 0, 0.2); }
        .tab-button:hover:not(.active) { background: #e0e0e0; color: #333; }
        .tab-button.active:hover { background: #cd8c5f; color: #fff; box-shadow: 0 4px 4px rgba(0, 0, 0, 0.2); }
        .control-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-right: 20px; width: 100%; }
        .search-box { display: flex; align-items: center; border-radius: 5px; }
        .search-box, .search-only { margin-bottom: 0; }
        .search-box select { border: none; outline: none; padding: 8px; background: #f0ece6; font-size: 14px; cursor: pointer; }
        .search-box input { flex: 1; justify-items: left; border: none; outline: none; padding: 8px 12px; font-size: 14px; max-width: 500px; color: #333;  }
        .search-only { padding: 8px; border-radius: 6px; border: 1px solid #ccc; width: 250px; }
        .filter-wrapper { display: flex; align-items: center; background: #eee; padding: 1px 10px; border-radius: 10px; gap: 6px; height: 40px; }
        .sort-wrapper { display: flex; align-items: center; background: #eee; padding: 1px 10px; border-radius: 10px; gap: 6px; height: 40px; margin-right: 15px; }
        .filter-wrapper i, .sort-wrapper i { color: #555; font-size: 14px; }
        .filter-wrapper select, .sort-wrapper select { border: none; background: transparent; font-size: 14px; outline: none; cursor: pointer;  }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; background-color: #ffffff; }
        th { color: #fff; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: center; }
        th { background-color: #cd8c5f; }
        tr:nth-child(even) { background-color: #f9f7f6; }
        .edit-btn { background-color: #cd8c5f; border: none; color: white; padding: 6px 18px; border-radius: 5px; cursor: pointer; font-size: 12px; }
        .edit-btn, .save-btn, .save-new-btn { padding: 5px 10px; background: #cd8c5f; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; }
        .save-btn, .save-new-btn { margin-top: 15px; color: white; }
        .edit-btn:hover, .save-btn:hover, .save-new-btn:hover { background: #ab7249; }
        .section { display: none; }
        .medical-cards { display: flex; justify-content: center; gap: 30px; flex-wrap: wrap; }
        .medical-card { background: #fff; border: 1px solid #ddd; border-radius: 6px; padding: 40px; width: 400px; }
        .medical-card ul { font-size: 17px; }
        .modal { display: none; position: fixed; z-index: 999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(5px); }
        .modal-content { background: #fff; border: 1px solid #888; margin: 10px auto; padding: 10px 20px 10px; width: 450px; border-radius: 6px; max-height: 80vh; overflow-y: auto; display: flex; flex-direction: column; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px; padding-right: 10px; }
        .close-btn { order: 2; font-size: 20px; cursor: pointer; }
        .modal-header h3 { order: 1; margin: 10px 0; }
        #formFields label, #addFormFields label { display: block; margin-top: 10px; font-weight: bold; }
        #formFields input, #addFormFields input, #formFields select, #addFormFields select, #addFormFields textarea, .form-control { width: 100%; padding: 8px 6px; margin-top: 5px; border: 1px solid #ccc; box-sizing: border-box; border-radius: 4px; }
        #addFormFields input[type="file"] { padding: 6px 0; border: none; }
        .pet-photo-cell img { width: 50px; height: 50px; border-radius: 5px; object-fit: cover; background-color: #eee; }
        .add-new-btn { background-color: #5cb85c; color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; font-size: 14px; font-weight: bold; display: flex; align-items: center; gap: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: background-color 0.2s; }
        .add-new-btn:hover { background-color: #4cae4c; }
        #statusModal .modal-content { width: 300px; text-align: center; padding: 20px; }
        #statusModal .modal-content .icon { font-size: 40px; margin-bottom: 10px; }
        .success-icon { color: #5cb85c; }
        .error-icon { color: #d9534f; }
        .navbar-action-btn { color: #cd8c5f; background-color: #fff; padding: 6px 8px; font-size: 20px; font-weight: bold; border-radius: 5px; margin-left: 10px; cursor: pointer; text-decoration: none; transition: color 0.2s ease; }
        .navbar-action-btn:hover { background: #cd8c5f; color: #fff; box-shadow: 0 4px 4px rgba(0, 0, 0, 0.2); }
        /* NEW CSS for Notification Bell */
        .notification-wrapper {
            position: relative;
            margin-left: 20px; 
            margin-right: 20px;
        }
        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: #d9534f; /* Red for alert */
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 10px;
            font-weight: bold;
            display: <?php echo ($notification_count > 0) ? 'block' : 'none'; ?>; 
            pointer-events: none; 
            z-index: 1000;
        }
        .notification-bell {
            cursor: pointer;
            font-size: 24px;
            color: #cd8c5f;
            transition: color 0.2s;
        }
        .notification-bell:hover {
            color: #ab7249;
        }
        #notificationModal .modal-content {
            width: 400px;
        }
        #notificationList {
            list-style: none;
            padding: 0;
            max-height: 400px;
            overflow-y: auto;
        }
        #notificationList li {
            padding: 10px;
            border-bottom: 1px solid #eee;
            margin-bottom: 5px;
            background-color: #fffaf5;
            border-left: 4px solid #d9534f;
            border-radius: 4px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="tab-buttons">
            <button class="tab-button active" onclick="showSection('petInfo', this)">Pet Information</button>
            <button class="tab-button" onclick="showSection('rescueHistory', this)">Rescue History</button>
            <button class="tab-button" onclick="showSection('medicalCondition', this)">Pet Assessment</button>
        </div>

        <div class="notification-wrapper" onclick="openNotificationModal()">
            <i class=""></i>
        </div>
        <a href="reports.php" class="navbar-action-btn" title="View Animal Management Reports">
            <i class="fa-solid fa-chart-line"></i>
            <span>Reports</span>
        </a>
    </div>    
    
    <div id="petInfo" class="section" style="display:block;">
        <div class="control-bar">
            <div class="search-box">
                <div class="filter-wrapper">
                    <select id="filterType" onchange="filterTable()">
                        <option value="all">All</option>
                        <option value="available">Available for Adoption</option>
                        <option value="adopted">Adopted</option>
                        <option value="rescue">Rescue</option>
                        <option value="rehomed">Rehomed</option>
                        <option value="caretaking">Under Caretaking</option>
                        <option value="medical">With Medical Condition</option>
                        <option value="deceased">Deceased / Cremated</option>
                    </select>
                <input type="text" id="searchInput" placeholder="Search..." onkeyup="filterTable()">
                <i class="fas fa-search"></i>
                </div>
            </div>
            
            <button class="add-new-btn" onclick="openAddModal('pet')">
                <i class="fas fa-plus"></i> Add New Pet
            </button>
        </div>

        <table id="petInfoTable">
            <thead>
                <tr>
                    <th>Photo</th><th>Pet ID</th><th>Pet's Name</th><th>Species</th><th>Breed</th>
                    <th>Gender</th><th>Age</th><th>Current Status</th><th>Intake Date</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                foreach ($pets_data as $pet) {
                    $image_src = htmlspecialchars($pet['PhotoPath'] ?? 'assets/default_paw.png');
                    if (file_exists($image_src) && !is_dir($image_src)) {
                         $image_element = '<img src="' . $image_src . '" alt="' . htmlspecialchars($pet['PetName']) . '">';
                    } else {
                         $image_element = '<i class="fas fa-paw" style="font-size: 20px; color: #cd8c5f;"></i>';
                    }
                    $pet_key_for_js = htmlspecialchars($pet['PetKey']);
                    echo "<tr>";
                    echo '<td class="pet-photo-cell">' . $image_element . '</td>'; 
                    echo "<td>" . htmlspecialchars($pet['PetID']) . "</td>";
                    echo "<td>" . htmlspecialchars($pet['PetName']) . "</td>";
                    echo "<td>" . htmlspecialchars($pet['Species']) . "</td>";
                    echo "<td>" . htmlspecialchars($pet['Breed']) . "</td>";
                    echo "<td>" . htmlspecialchars($pet['Gender']) . "</td>"; 
                    echo "<td>" . htmlspecialchars($pet['Age']) . "</td>";
                    echo "<td>" . htmlspecialchars($pet['CurrentStatus']) . "</td>";
                    echo "<td>" . htmlspecialchars($pet['IntakeDate']) . "</td>";
                    echo '<td><button class="edit-btn" data-petkey="' . $pet_key_for_js . '" onclick="openEditModal(this, \'pet\')">Edit</button></td>';
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <div id="rescueHistory" class="section">
        <div class="control-bar">
            <div class="search-box">
                <div class="sort-wrapper"> <select id="sortType" onchange="sortRescue()">
                        <option value="" disabled selected>Sort By</option>
                        <option value="id_asc">Pet ID (Asc)</option>
                        <option value="id_desc">Pet ID (Desc)</option>
                        <option value="date_asc">Rescue Date (Asc)</option>
                        <option value="date_desc">Rescue Date (Desc)</option>
                    </select>
                <input type="text" class="search-only" id="searchRescueInput" placeholder="Search by pet name..." onkeyup="searchRescue(this.value)">
                <i class="fas fa-search"></i>
                </div>
            </div>
            <button class="add-new-btn" onclick="openAddModal('rescue')">
                <i class="fas fa-plus"></i> Add New Rescue
            </button>
        </div>
        <table id="rescueTable">
            <thead>
                <tr>
                    <th>Pet ID</th><th>Pet's Name</th><th>Rescuer / Reported By</th>
                    <th>Date Encoded</th><th>Species</th><th>Breed</th><th>Gender</th>
                    <th>Age</th><th>Rescue Date</th><th>Location of Rescue</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                foreach ($rescue_data as $rescue) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($rescue['PetID']) . "</td>";
                    echo "<td>" . htmlspecialchars($rescue['PetName']) . "</td>";
                    echo "<td>" . htmlspecialchars($rescue['RescuerReportedBy']) . "</td>";
                    echo "<td>" . htmlspecialchars($rescue['DateEncoded']) . "</td>";
                    echo "<td>" . htmlspecialchars($rescue['Species']) . "</td>";
                    echo "<td>" . htmlspecialchars($rescue['Breed']) . "</td>";
                    echo "<td>" . htmlspecialchars($rescue['Gender']) . "</td>";
                    echo "<td>" . htmlspecialchars($rescue['AgeAtRescue']) . "</td>";
                    echo "<td>" . htmlspecialchars($rescue['RescueDate']) . "</td>";
                    echo "<td>" . htmlspecialchars($rescue['LocationOfRescue']) . "</td>";
                    $history_id_js = htmlspecialchars($rescue['HistoryID']);
                    $pet_key_js = htmlspecialchars($rescue['PetKey']);
                    echo '<td><button class="edit-btn" data-historyid="' . $history_id_js . '" data-petkey="' . $pet_key_js . '" onclick="openEditModal(this, \'rescue\')">Edit</button></td>';
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <div id="medicalCondition" class="section">
        <div class="control-bar">
            <input type="text" class="search-only" placeholder="Search by pet name..." onkeyup="searchMedical(this.value)">
            <button class="add-new-btn" onclick="openAddModal('medical')">
                <i class="fas fa-plus"></i> Add New Assessment
            </button>
        </div>
        <div class="medical-cards" id="medicalCards">
            <?php
            foreach ($medical_data as $medical) {
                // Added PetKey to the medical card data attribute for potential future edit/update logic
                echo '<div class="medical-card" data-petkey="' . htmlspecialchars($medical['PetKey']) . '" data-assessmentid="' . htmlspecialchars($medical['AssessmentID']) . '">';
                echo '<h3>' . htmlspecialchars($medical['PetName']) . ' (' . htmlspecialchars($medical['Species']) . ')</h3>';
                echo '<ul>';
                echo '<li><strong>Status:</strong> ' . htmlspecialchars($medical['HealthStatus']) . '</li>';
                echo '<li><strong>Vaccination:</strong> ' . htmlspecialchars($medical['VaccinationDetails']) . '</li>';
                echo '<li><strong>History:</strong> ' . htmlspecialchars($medical['MedicalHistory']) . '</li>';
                echo '<li><strong>Spay/Neuter:</strong> ' . htmlspecialchars($medical['SpayNeuterStatus']) . '</li>';
                echo '<li><strong>Care Needs:</strong> ' . htmlspecialchars($medical['CareNeeds']) . '</li>';
                echo '<li><strong>Next Check-up:</strong> ' . htmlspecialchars($medical['NextCheckupDate']) . '</li>';
                echo '</ul>';
                echo '<button class="edit-btn" onclick="openEditModal(this, \'medical\')">Edit</button>';
                echo '</div>';
            }
            ?>
        </div>
    </div>

    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Record</h3>
                <span class="close-btn" onclick="closeModal('editModal')">&times;</span>
            </div>
            <form id="editForm" method="POST" action="animal.php" enctype="multipart/form-data"> 
                <div class="form-group">
                    <label for="edit_photo">Change Pet Photo (Optional)</label>
                    <input type="file" id="edit_photo" name="edit_photo" accept="image/*" class="form-control">
                    <small class="form-text text-muted">Leave blank if you don't want to change the photo.</small>
                </div>
                <div id="formFields"></div>
                <button type="submit" class="save-btn" name="update_pet">Save</button>
            </form>
        </div>
    </div>
    
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Pet</h3>
                <span class="close-btn" onclick="closeModal('addModal')">&times;</span>
            </div>
            <form id="addPetForm" method="POST" enctype="multipart/form-data" action="animal.php">
                <div id="addFormFields"></div>
                <button type="submit" class="save-new-btn" name="save_pet">Save New Pet</button>
            </form>
        </div>
    </div>

    <div id="notificationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Upcoming Check-ups (Next 7 Days)</h3>
                <span class="close-btn" onclick="closeModal('notificationModal')">&times;</span>
            </div>
            <ul id="notificationList">
                <?php if ($notification_count > 0): ?>
                    <?php foreach ($notification_pets as $pet): ?>
                        <li>
                            <strong><?php echo htmlspecialchars($pet['PetName']); ?> (<?php echo htmlspecialchars($pet['PetID']); ?>)</strong>
                            Check-up: <span style="font-weight: bold; color: #d9534f;"><?php echo htmlspecialchars($pet['NextCheckupDate']); ?></span><br>
                            Status: <?php echo htmlspecialchars($pet['HealthStatus']); ?>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="empty-message">No upcoming check-ups in the next 7 days.</p>
                <?php endif; ?>
            </ul>
        </div>
    </div>
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="statusTitle"></h3>
                <span class="close-btn" onclick="closeModal('statusModal')">&times;</span>
            </div>
            <div id="statusIcon" class="icon"></div>
            <p id="statusMessage"></p>
        </div>
    </div>

    <script>
    // 1. PHP to JavaScript Data Transfer
    const PETS_DATA = <?php echo json_encode($pets_data); ?>;
    const NOTIFICATION_PETS = <?php echo json_encode($notification_pets); ?>; // New

    function showSection(id, btn) {
        document.querySelectorAll(".section").forEach(sec => sec.style.display = "none");
        document.getElementById(id).style.display = "block";
        document.querySelectorAll(".tab-button").forEach(b => b.classList.remove("active"));
        btn.classList.add("active");
    } 

    // NEW: Open Notification Modal
    function openNotificationModal() {
        document.getElementById('notificationModal').style.display = 'block';
    }
    // END NEW

    function filterTable() {
        let search = document.getElementById("searchInput").value.toLowerCase();
        let filterType = document.getElementById("filterType").value;
        let rows = document.querySelectorAll("#petInfoTable tbody tr");

        rows.forEach(row => {
            let name = row.cells[2].innerText.toLowerCase(); 
            let status = row.cells[7].innerText.toLowerCase(); 
            let match = false;

            if (filterType === "all") {
                match = name.includes(search);
            } else {
                match = status.includes(filterType.toLowerCase()) && name.includes(search);
            }
            row.style.display = match ? "" : "none";
        });
    }

    function searchRescue(val) {
        let rows = document.querySelectorAll("#rescueTable tbody tr");
        rows.forEach(r => r.style.display = r.cells[1].innerText.toLowerCase().includes(val.toLowerCase()) ? "" : "none");
    }
    
    function sortRescue() {
        const table = document.getElementById("rescueTable");
        const tbody = table.querySelector("tbody");
        const rows = Array.from(tbody.querySelectorAll("tr"));
        const sortValue = document.getElementById("sortType").value;

        if (!sortValue) return;

        const isAsc = sortValue.endsWith('_asc');
        let columnIndex; 

        if (sortValue.startsWith('id')) {
            columnIndex = 0; 
        } else if (sortValue.startsWith('date')) {
            columnIndex = 8;
        } else {
            return;
        }

        rows.sort((a, b) => {
            const aText = a.cells[columnIndex].innerText.trim();
            const bText = b.cells[columnIndex].innerText.trim();
            let comparison = 0;
            if (columnIndex === 8) {
                const aDate = new Date(aText);
                const bDate = new Date(bText);
                if (aDate < bDate) comparison = -1;
                else if (aDate > bDate) comparison = 1;
            } else {
                comparison = aText.localeCompare(bText, undefined, { numeric: true, sensitivity: 'base' });
            }
            return isAsc ? comparison : comparison * -1;
        });

        rows.forEach(row => tbody.appendChild(row));
    }
    
    function searchMedical(val) {
        let cards = document.querySelectorAll("#medicalCards .medical-card");
        cards.forEach(c => {
            let name = c.querySelector("h3").innerText.toLowerCase();
            c.style.display = name.includes(val.toLowerCase()) ? "" : "none";
        });
    }

    let currentRow = null;
    function openEditModal(btn, type) {
        currentRow = { element: btn.closest("tr") || btn.closest(".medical-card"), type };
        let modal = document.getElementById("editModal");
        let formFields = document.getElementById("formFields");
        formFields.innerHTML = "";
        
        const photoEditGroup = modal.querySelector('.form-group');
        const editForm = document.getElementById("editForm");
        const saveBtn = document.querySelector('#editModal .save-btn');

        if (type === "pet") {
            photoEditGroup.style.display = 'block'; 
            editForm.setAttribute('action', 'animal.php');
            saveBtn.setAttribute('name', 'update_pet');
            saveBtn.setAttribute('type', 'submit');
            saveBtn.removeAttribute('onclick'); 

            let cells = currentRow.element.querySelectorAll("td");
            let start_index = 1; 
            
            const petKey = btn.getAttribute('data-petkey');
            formFields.innerHTML += `<input type="hidden" name="petkey" value="${petKey}">`;
            
            for(let i = start_index; i < cells.length - 1; i++) { 
                let headerText = document.querySelector(`#petInfoTable th:nth-child(${i + 1})`)?.innerText || `Field ${i+1}`; 
                if (headerText === 'Pet ID') continue;
                
                let columnName = '';
                if (headerText === "Pet's Name") columnName = 'petsname';
                else if (headerText === 'Current Status') columnName = 'currentstatus';
                else if (headerText === 'Intake Date') columnName = 'intakedate';
                else if (headerText === 'Age') columnName = 'age';
                else if (headerText === 'Gender') columnName = 'gender'; 
                else { columnName = headerText.replace(/[^a-zA-Z0-9]/g, '').toLowerCase(); }

                const currentValue = cells[i].innerText.trim();

                if (columnName === 'currentstatus') {
                    const statusOptions = ["Available for Adoption", "Adopted", "Rescue", "Rehomed", "Under Caretaking", "With Medical Condition", "Deceased / Cremated"];
                    let optionsHtml = '';
                    statusOptions.forEach(option => {
                        optionsHtml += `<option value="${option}" ${currentValue === option ? 'selected' : ''}>${option}</option>`;
                    });
                    formFields.innerHTML += `<label for="${columnName}">${headerText}</label><select id="${columnName}" name="${columnName}">${optionsHtml}</select>`;
                } else if (columnName === 'gender') {
                    formFields.innerHTML += `<label for="${columnName}">${headerText}</label><select id="${columnName}" name="${columnName}"><option value="Male" ${currentValue === 'Male' ? 'selected' : ''}>Male</option><option value="Female" ${currentValue === 'Female' ? 'selected' : ''}>Female</option><option value="Unknown" ${currentValue === 'Unknown' ? 'selected' : ''}>Unknown</option></select>`;
                } else if (columnName === 'species') {
                    formFields.innerHTML += `<label for="${columnName}">${headerText}</label><select id="${columnName}" name="${columnName}"><option value="Dog" ${currentValue === 'Dog' ? 'selected' : ''}>Dog</option><option value="Cat" ${currentValue === 'Cat' ? 'selected' : ''}>Cat</option><option value="Other" ${currentValue === 'Other' ? 'selected' : ''}>Other</option></select>`;
                } else if (columnName === 'intakedate') {
                     formFields.innerHTML += `<label>${headerText}</label><input type="date" name="${columnName}" value="${currentValue}">`;
                } else {
                    formFields.innerHTML += `<label>${headerText}</label><input type="text" name="${columnName}" value="${currentValue}">`;
                }
            }
        } else if (type === "rescue") {
            photoEditGroup.style.display = 'none'; 
            editForm.setAttribute('action', 'animal.php');
            saveBtn.setAttribute('name', 'update_rescue');
            saveBtn.setAttribute('type', 'submit');
            saveBtn.removeAttribute('onclick'); 
            
            let cells = currentRow.element.querySelectorAll("td");
            const historyId = btn.getAttribute('data-historyid');
            const petKey = btn.getAttribute('data-petkey');
            const petName = cells[1].innerText;
            const rescuer = cells[2].innerText;
            const species = cells[4].innerText;
            const breed = cells[5].innerText;
            const gender = cells[6].innerText;
            const ageAtRescue = cells[7].innerText;
            const rescueDate = cells[8].innerText;
            const location = cells[9].innerText;

            formFields.innerHTML = `<input type="hidden" name="historyid" value="${historyId}"><input type="hidden" name="petkey" value="${petKey}"><label for="petsname">Pet's Name</label><input type="text" id="petsname" name="petsname" value="${petName}"><label for="species">Species</label><select id="species" name="species"><option value="Dog" ${species === 'Dog' ? 'selected' : ''}>Dog</option><option value="Cat" ${species === 'Cat' ? 'selected' : ''}>Cat</option><option value="Other" ${species === 'Other' ? 'selected' : ''}>Other</option></select><label for="breed">Breed</label><input type="text" id="breed" name="breed" value="${breed}"><label for="gender">Gender</label><select id="gender" name="gender"><option value="Male" ${gender === 'Male' ? 'selected' : ''}>Male</option><option value="Female" ${gender === 'Female' ? 'selected' : ''}>Female</option><option value="Unknown" ${gender === 'Unknown' ? 'selected' : ''}>Unknown</option></select><hr style="margin: 20px 0;"><label for="rescuerreportedby">Rescuer / Reported By</label><input type="text" id="rescuerreportedby" name="rescuerreportedby" value="${rescuer}"><label for="ageatrescue">Age at Rescue</label><input type="text" id="ageatrescue" name="ageatrescue" value="${ageAtRescue}"><label for="rescuedate">Rescue Date</label><input type="date" id="rescuedate" name="rescuedate" value="${rescueDate}"><label for="locationofrescue">Location of Rescue</label><input type="text" id="locationofrescue" name="locationofrescue" value="${location}">`;
        } else if (type === "medical") {
            // Medical edit is still simulated as per original code, only adding key for data integrity reference.
            photoEditGroup.style.display = 'none'; 
            editForm.setAttribute('action', '#'); 
            saveBtn.setAttribute('name', 'save_sim');
            saveBtn.setAttribute('type', 'button');
            saveBtn.setAttribute('onclick', 'saveEdit()'); 

            let title = currentRow.element.querySelector("h3").innerText;
            const petKey = currentRow.element.getAttribute('data-petkey');
            const assessmentID = currentRow.element.getAttribute('data-assessmentid');
            
            formFields.innerHTML += `<input type="hidden" name="petkey" value="${petKey}"><input type="hidden" name="assessmentid" value="${assessmentID}"><label>Pet (Read-Only)</label><input type="text" name="petnamespecies" value="${title}" readonly>`;
            let items = currentRow.element.querySelectorAll("li");
            items.forEach((li) => {
                let strongText = li.querySelector("strong").innerText;
                let valueText = li.innerText.replace(strongText + ':', '').trim();
                let columnName = strongText.replace(/[^a-zA-Z0-9]/g, '').toLowerCase();
                formFields.innerHTML += `<label>${strongText}</label><input type="text" name="${columnName}" value="${valueText}">`;
            });
        }
        modal.style.display = "block";
    }

    function closeModal(modalId = 'editModal') { 
        document.getElementById(modalId).style.display = "none";
        if(modalId === 'editModal') currentRow = null;
    }

    function saveEdit() {
        if (!currentRow || currentRow.type === 'pet' || currentRow.type === 'rescue') return;
        let inputs = document.querySelectorAll("#formFields input, #formFields select");
        if (currentRow.type === "medical") {
            let items = currentRow.element.querySelectorAll("li");
            // Start at index 3 because 0, 1, 2 are hidden keys and readonly pet name
            inputs.forEach((inp, i) => { 
                if (i > 2) {
                    let strong = items[i-3].querySelector("strong").innerText;
                    items[i-3].innerHTML = `<strong>${strong}:</strong> ${inp.value}`;
                }
            });
        }
        closeModal('editModal');
        showStatusModal("Simulation Successful!", "Edit saved! Changes are NOT saved to the database for this record. Only 'Add New Pet' and 'Add New Rescue' are active for DB save.", 'success');
    }

    function openAddModal(type) {
        let modal = document.getElementById("addModal");
        let formFieldsContainer = document.getElementById("addFormFields");
        let modalTitle = "";
        const form = document.getElementById('addPetForm');
        const saveBtn = document.querySelector('#addModal .save-new-btn');
        formFieldsContainer.innerHTML = "";

        if (type === 'pet') {
            modalTitle = 'Add New Pet';
            form.setAttribute('action', 'animal.php');
            saveBtn.setAttribute('name', 'save_pet');
            saveBtn.setAttribute('type', 'submit');
            saveBtn.innerText = 'Save New Pet';
            saveBtn.removeAttribute('onclick');
            
            formFieldsContainer.innerHTML += `<label for="petphoto">Pet Photo</label><input type="file" id="petphoto" name="petphoto" accept="image/*" required>`;
            let fields = ["Pet's Name", 'Species', 'Breed', 'Gender', 'Age', 'Current Status', 'Intake Date'];
            fields.forEach(headerText => {
                let inputName = headerText.replace(/[^a-zA-Z0-9]/g, '').toLowerCase().replace(' ', '');
                let inputType = 'text';
                if (inputName.includes('date')) inputType = 'date';
                
                if (headerText === 'Gender') {
                    formFieldsContainer.innerHTML += `<label for="${inputName}">${headerText}</label><select id="${inputName}" name="${inputName}" required><option value="" disabled selected>Select Gender</option><option value="Male">Male</option><option value="Female">Female</option><option value="Unknown">Unknown</option></select>`;
                } else if (headerText === 'Species') {
                    formFieldsContainer.innerHTML += `<label for="${inputName}">${headerText}</label><select id="${inputName}" name="${inputName}" required><option value="" disabled selected>Select Species</option><option value="Dog">Dog</option><option value="Cat">Cat</option><option value="Other">Other</option></select>`;
                } else if (headerText === 'Current Status') {
                    const statusOptions = ["Available for Adoption", "Adopted", "Rescue", "Rehomed", "Under Caretaking", "With Medical Condition", "Deceased / Cremated"];
                    let optionsHtml = '<option value="" disabled selected>Select Status</option>';
                    statusOptions.forEach(option => {
                        optionsHtml += `<option value="${option}">${option}</option>`;
                    });
                    formFieldsContainer.innerHTML += `<label for="${inputName}">${headerText}</label><select id="${inputName}" name="${inputName}" required>${optionsHtml}</select>`;
                } else {
                    formFieldsContainer.innerHTML += `<label for="${inputName}">${headerText}</label><input type="${inputType}" id="${inputName}" name="${inputName}" required>`;
                }
            });
        } else if (type === 'rescue') {
            modalTitle = 'Add New Rescue Record';
            form.setAttribute('action', 'animal.php');
            saveBtn.setAttribute('name', 'save_rescue');
            saveBtn.setAttribute('type', 'submit');
            saveBtn.innerText = 'Save New Rescue';
            saveBtn.removeAttribute('onclick'); 
            formFieldsContainer.innerHTML = `<label for="petsname">Pet's Name</label><input type="text" id="petsname" name="petsname" required><label for="species">Species</label><select id="species" name="species" required><option value="" disabled selected>Select Species</option><option value="Dog">Dog</option><option value="Cat">Cat</option><option value="Other">Other</option></select><label for="breed">Breed</label><input type="text" id="breed" name="breed" required><label for="gender">Gender</label><select id="gender" name="gender" required><option value="" disabled selected>Select Gender</option><option value="Male">Male</option><option value="Female">Female</option><option value="Unknown">Unknown</option></select><label for="ageatrescue">Age at Rescue</label><input type="text" id="ageatrescue" name="ageatrescue" placeholder="e.g., 2 years" required><hr style="margin: 20px 0;"><label for="rescuerreportedby">Rescuer / Reported By</label><input type="text" id="rescuerreportedby" name="rescuerreportedby" required><label for="rescuedate">Rescue Date</label><input type="date" id="rescuedate" name="rescuedate" required><label for="locationofrescue">Location of Rescue</label><textarea id="locationofrescue" name="locationofrescue" required rows="3"></textarea>`;
        } else if (type === 'medical') {
            modalTitle = 'Add New Assessment';
            // --- Set form action for database insert ---
            form.setAttribute('action', 'animal.php'); 
            saveBtn.setAttribute('name', 'save_medical'); 
            saveBtn.setAttribute('type', 'submit'); 
            saveBtn.innerText = 'Save New Assessment';
            saveBtn.removeAttribute('onclick'); 
            // ------------------------------------------
            
            let fields = ['Pet Name (Species)', 'Health Status', 'Vaccination Details', 'Medical History', 'Spay/Neuter Status', 'Care Needs', 'Next Checkup Date'];
            
            // --- LOGIC: Filter out Deceased pets from the dropdown (Preventing selection) ---
            const livingPets = PETS_DATA.filter(pet => pet.CurrentStatus !== 'Deceased / Cremated');

            // Generate the Pet Name (Species) dropdown using the filtered list
            let petSelectHtml = `<label for="petkey">Pet Name (Species)</label>
                                <select id="petkey" name="petkey" required>
                                    <option value="" disabled selected>Select Pet for Assessment</option>`;
            
            if (livingPets.length > 0) {
                livingPets.forEach(pet => {
                    petSelectHtml += `<option value="${pet.PetKey}">${pet.PetName} (${pet.Species}) - ID: ${pet.PetID}</option>`;
                });
            } else {
                petSelectHtml += `<option value="" disabled>No living pets found for assessment.</option>`;
            }
            petSelectHtml += `</select>`;
            formFieldsContainer.innerHTML += petSelectHtml;
            // --- END Filter LOGIC ---


            fields.forEach(headerText => {
                let inputName = headerText.replace(/[^a-zA-Z0-9]/g, '').toLowerCase().replace(' ', '');
                let inputType = 'text';
                
                if (headerText === 'Pet Name (Species)') {
                    return; 
                } else if (headerText.includes('Date')) {
                    inputType = 'date';
                    formFieldsContainer.innerHTML += `<label for="${inputName}">${headerText}</label><input type="${inputType}" id="${inputName}" name="${inputName}">`; 
                } else if (headerText.includes('History') || headerText.includes('Needs')) {
                    formFieldsContainer.innerHTML += `<label for="${inputName}">${headerText}</label><textarea id="${inputName}" name="${inputName}" required rows="2"></textarea>`;
                } else {
                    formFieldsContainer.innerHTML += `<label for="${inputName}">${headerText}</label><input type="${inputType}" id="${inputName}" name="${inputName}" required>`;
                }
            });
        } else {
            return;
        }
        
        document.querySelector('#addModal h3').innerText = modalTitle;
        modal.style.display = "block";
    }

    function showStatusModal(title, message, type) {
        const modal = document.getElementById('statusModal');
        const iconContainer = document.getElementById('statusIcon');
        const titleElement = document.getElementById('statusTitle');
        const messageElement = document.getElementById('statusMessage');

        iconContainer.className = 'icon';
        if (type === 'success') {
            iconContainer.classList.add('fas', 'fa-check-circle', 'success-icon');
        } else if (type === 'error') {
            iconContainer.classList.add('fas', 'fa-times-circle', 'error-icon');
        }
        titleElement.innerText = title;
        messageElement.innerText = message;
        modal.style.display = 'block';
    }

    window.onclick = function(e) {
        if (e.target == document.getElementById("editModal")) closeModal('editModal');
        if (e.target == document.getElementById("addModal")) closeModal('addModal');
        if (e.target == document.getElementById("statusModal")) closeModal('statusModal');
        if (e.target == document.getElementById("notificationModal")) closeModal('notificationModal');
    };

    document.addEventListener('DOMContentLoaded', () => {
        <?php if (isset($_SESSION['success_message'])): ?>
            showStatusModal("Success!", "<?php echo addslashes($_SESSION['success_message']); ?>", 'success');
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): ?>
            showStatusModal("Error!", "<?php echo addslashes($_SESSION['error_message']); ?>", 'error');
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
    });
    </script>
</body>
</html>