<?php
// ✅ This must be at the VERY top
session_start();

// --- START: PHPMailer Configuration ---
// Import PHPMailer classes into the global namespace
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ✅ Make sure these paths are correct based on Step 1
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

/**
 * Reusable function to send an email.
 *
 * @param string $toEmail The recipient's email address.
 * @param string $toName The recipient's name.
 * @param string $subject The subject line of the email.
 * @param string $body The HTML or text content of the email.
 * @return bool true if sent, false if error.
 */
function sendEmail($toEmail, $toName, $subject, $body) {
    $mail = new PHPMailer(true); // Passing `true` enables exceptions

    try {
        // --- Server settings ---
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';     // Set the SMTP server to send through
        $mail->SMTPAuth   = true;                 // Enable SMTP authentication
        
        // ✅ START YOUR EDITS HERE (FROM STEP 1)
        $mail->Username   = 'furbabiessupremove21@gmail.com'; // This is your email
        $mail->Password   = 'qrnn exiv aqhq oklo'; // ✅ THIS IS YOUR PASSWORD
        // ✅ END YOUR EDITS HERE

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Enable implicit TLS encryption
        $mail->Port       = 465;                  // TCP port to connect to

        // --- Recipients ---
        $mail->setFrom('supremofurbabies00@gmail.com', 'Supremo Furbabies Rescue'); // ✅ Set your "From" Name
        $mail->addAddress($toEmail, $toName);     // Add a recipient

        // --- Content ---
        $mail->isHTML(true);                      // Set email format to HTML
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body); // For non-HTML mail clients

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log the error
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
// --- END: PHPMailer Configuration ---


// 1. DATABASE CONNECTION DETAILS (Standard XAMPP)
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "rrmsp_db"; 

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    if (isset($_POST['action'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
        exit;
    } else {
        die("Connection failed: " . $conn->connect_error);
    }
}

// --- ADDED: Handle AJAX request for single application details (Rehoming) ---
if (isset($_POST['action']) && $_POST['action'] == 'fetch_application_details' && isset($_POST['application_id'])) {
    $applicationId = $conn->real_escape_string($_POST['application_id']);
    
    $sql_detail = "
        SELECT 
            ApplicationID, ApplicantName, Email, MobileNumber, SubmissionDate, Status, PetType, PetBreed, 
            PetAge, PetGender, IsVaccinated, PetHealthIssues, RehomeReason, OwnershipDuration, 
            KeepUntil, OwnerFirstName, OwnerLastName, OwnerBirthday, OwnerSex, OwnerAge, 
            OwnerAddress, OwnerStreet, OwnerCity, OwnerProvince, ApplicationNotes
        FROM RehomingApplications
        WHERE ApplicationID = '$applicationId'
    ";
    
    $result_detail = $conn->query($sql_detail);
    
    if ($result_detail && $result_detail->num_rows > 0) {
        $details = $result_detail->fetch_assoc();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $details]);
        exit;
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Application not found or database error.']);
        exit;
    }
}
// -------------------------------------------------------------------------------------------------

// --- NEWLY ADDED: Handle AJAX request for single ADOPTION application details ---
if (isset($_POST['action']) && $_POST['action'] == 'fetch_adoption_details' && isset($_POST['adoption_id'])) {
    $adoptionId = $conn->real_escape_string($_POST['adoption_id']);
    
    $sql_detail = "
        SELECT *
        FROM AdoptionApplications
        WHERE AdoptionAppID = '$adoptionId'
    ";
    
    $result_detail = $conn->query($sql_detail);
    
    if ($result_detail && $result_detail->num_rows > 0) {
        $details = $result_detail->fetch_assoc();
        $details['ApplicantName'] = $details['ApplicantFirstName'] . ' ' . $details['ApplicantLastName'];
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $details]);
        exit;
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Adoption Application not found or database error: ' . $conn->error]);
        exit;
    }
}
// -------------------------------------------------------------------------------------------------


// --- ✅ MODIFIED: Handle AJAX request for REHOMING status update (with Email) ---
if (isset($_POST['action']) && $_POST['action'] == 'update_application_status' && isset($_POST['application_id']) && isset($_POST['new_status'])) {
    $applicationId = (int)$_POST['application_id'];
    $newStatus = $conn->real_escape_string($_POST['new_status']);
    $applicantEmail = '';
    $applicantName = '';
    $emailMessage = '';

    if (in_array($newStatus, ['Approved', 'Rejected'])) {
        
        // --- First, get the applicant's email and name ---
        $sql_select_user = "SELECT Email, ApplicantName FROM RehomingApplications WHERE ApplicationID = ?";
        $stmt_select = $conn->prepare($sql_select_user);
        
        if (!$stmt_select) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to prepare user select statement: ' . $conn->error]);
            $conn->close();
            exit;
        }
        
        $stmt_select->bind_param("i", $applicationId);
        $stmt_select->execute();
        $result_user = $stmt_select->get_result();
        
        if ($result_user->num_rows > 0) {
            $user_data = $result_user->fetch_assoc();
            $applicantEmail = $user_data['Email'];
            $applicantName = $user_data['ApplicantName'];
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Application ID not found.']);
            $stmt_select->close();
            $conn->close();
            exit;
        }
        $stmt_select->close();
        // --- END: Get user info ---

        // Now, update the database
        $sql_update = "UPDATE RehomingApplications SET Status = ? WHERE ApplicationID = ?";
        $stmt = $conn->prepare($sql_update);
        
        if ($stmt) {
            $stmt->bind_param("si", $newStatus, $applicationId);
            if ($stmt->execute()) {
                // --- Send email after successful update ---
                if (!empty($applicantEmail)) {
                    $subject = '';
                    $body = '';

                    if ($newStatus == 'Approved') {
                        $subject = 'Your Rehoming Application is Approved!';
                        $body    = "Dear " . htmlspecialchars($applicantName) . ",<br><br>We are pleased to inform you that your rehoming application has been **Approved**.<br><br>Please be ready for the 2nd screening. We will contact you anytime soon for the next steps.<br><br>Thank you,<br>Supremo Furbabies Rescue";
                    } else if ($newStatus == 'Rejected') {
                        $subject = 'Your Rehoming Application Status';
                        $body    = "Dear " . htmlspecialchars($applicantName) . ",<br><br>After careful review, we regret to inform you that your rehoming application has been **Rejected**.<br><br>We wish you the best.<br><br>Sincerely,<br>Supremo Furbabies Rescue";
                    }

                    if (sendEmail($applicantEmail, $applicantName, $subject, $body)) {
                        $emailMessage = ' and email notification was sent.';
                    } else {
                        $emailMessage = ' but the email notification FAILED to send. Please check server logs.';
                    }
                }
                // --- END: Send email ---

                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Status updated successfully' . $emailMessage]);
                
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Failed to execute update: ' . $stmt->error]);
            }
            $stmt->close();
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to prepare statement: ' . $conn->error]);
        }
        
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid status provided.']);
    }
    $conn->close();
    exit;
}
// -----------------------------------------------------------------------------

// --- ✅ MODIFIED: Handle AJAX request for ADOPTION status update (with Email) ---
if (isset($_POST['action']) && $_POST['action'] == 'update_adoption_status' && isset($_POST['adoption_id']) && isset($_POST['new_status'])) {
    $adoptionId = (int)$_POST['adoption_id'];
    $newStatus = $conn->real_escape_string($_POST['new_status']);
    $applicantEmail = '';
    $applicantName = '';
    $emailMessage = '';

    if (in_array($newStatus, ['Approved', 'Rejected'])) {
        
        // --- First, get the applicant's email and name ---
        $sql_select_user = "SELECT Email, ApplicantFirstName, ApplicantLastName FROM AdoptionApplications WHERE AdoptionAppID = ?";
        $stmt_select = $conn->prepare($sql_select_user);
        
        if (!$stmt_select) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to prepare user select statement: ' . $conn->error]);
            $conn->close();
            exit;
        }
        
        $stmt_select->bind_param("i", $adoptionId);
        $stmt_select->execute();
        $result_user = $stmt_select->get_result();
        
        if ($result_user->num_rows > 0) {
            $user_data = $result_user->fetch_assoc();
            $applicantEmail = $user_data['Email'];
            $applicantName = $user_data['ApplicantFirstName'] . ' ' . $user_data['ApplicantLastName'];
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Adoption Application ID not found.']);
            $stmt_select->close();
            $conn->close();
            exit;
        }
        $stmt_select->close();
        // --- END: Get user info ---
        
        // Now, update the database
        $sql_update = "UPDATE AdoptionApplications SET Status = ? WHERE AdoptionAppID = ?";
        $stmt = $conn->prepare($sql_update);
        
        if ($stmt) {
            $stmt->bind_param("si", $newStatus, $adoptionId); // Flipped order from your original file, 's' then 'i'
            if ($stmt->execute()) {
                
                // --- Send email after successful update ---
                if (!empty($applicantEmail)) {
                    $subject = '';
                    $body = '';

                    if ($newStatus == 'Approved') {
                        $subject = 'Your Adoption Application is Approved!';
                        $body    = "Dear " . htmlspecialchars($applicantName) . ",<br><br>We are pleased to inform you that your adoption application has been **Approved**.<br><br>Please be ready for the 2nd screening. We will contact you anytime soon for the next steps.<br><br>Thank you,<br>Supremo Furbabies Rescue";
                    } else if ($newStatus == 'Rejected') {
                        $subject = 'Your Adoption Application Status';
                        $body    = "Dear " . htmlspecialchars($applicantName) . ",<br><br>After careful review, we regret to inform you that your adoption application has been **Rejected**.<br><br>We wish you the best.<br><br>Sincerely,<br>Supremo Furbabies Rescue";
                    }

                    if (sendEmail($applicantEmail, $applicantName, $subject, $body)) {
                        $emailMessage = ' and email notification was sent.';
                    } else {
                        $emailMessage = ' but the email notification FAILED to send. Please check server logs.';
                    }
                }
                // --- END: Send email ---

                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Adoption status updated successfully' . $emailMessage]);
                
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Failed to execute update: ' . $stmt->error]);
            }
            $stmt->close();
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to prepare statement: ' . $conn->error]);
        }
        
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid status provided.']);
    }
    $conn->close();
    exit;
}
// -----------------------------------------------------------------------------

// --- *** FIXED PHP BLOCK: Handle AJAX request for saving a new record (Rehomed, Daily, or Sustento) *** ---
if (isset($_POST['action']) && $_POST['action'] == 'save_new_record' && isset($_POST['addType'])) {
    $addType = $_POST['addType'];
    $success = false;
    $message = '';
    
    if ($conn->connect_error) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database connection failed before save: ' . $conn->connect_error]);
        exit;
    }

    if ($addType === 'daily') {
        // DailyCaretaking INSERT logic
        $petKey = (int)$_POST['petKey'];
        // All fields from the form
        $caretaker = $conn->real_escape_string($_POST['caretaker']);
        $feeding = $conn->real_escape_string($_POST['feeding']);
        $exercise = $conn->real_escape_string($_POST['exercise']);
        $medical = $conn->real_escape_string($_POST['medical']);
        $hygiene = $conn->real_escape_string($_POST['hygiene']);
        $behavior = $conn->real_escape_string($_POST['behavior']);
        $datePickup = $conn->real_escape_string($_POST['datePickup']);
        $dateUpdated = $conn->real_escape_string($_POST['dateUpdated']);
        $status = $conn->real_escape_string($_POST['status']);
        
        $sql_insert = "
            INSERT INTO DailyCaretaking 
            (PetKey, CaretakerAssigned, FeedingSchedule, ExerciseSchedule, MedicalNeeds, Hygiene, BehaviorNotes, DateofPickup, DateUpdated, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";
        
        $stmt = $conn->prepare($sql_insert);
        if ($stmt) {
            // "i" for integer (PetKey), followed by "s" for strings (9)
            $stmt->bind_param("isssssssss", $petKey, $caretaker, $feeding, $exercise, $medical, $hygiene, $behavior, $datePickup, $dateUpdated, $status);
            
            if ($stmt->execute()) {
                $success = true;
                // Malinaw na success message
                $message = "New Daily Care Record for PetKey #{$petKey} saved successfully. Nag-rerefresh na ang page.";
            } else {
                // *** CRITICAL FIX: Detailed MySQL Error for debugging ***
                $message = 'ERROR: Daily Care Record failed to insert. Paki-check ang PetKey at lahat ng required fields. MySQL Error: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $message = 'Failed to prepare statement for Daily Care: ' . $conn->error;
        }

    } elseif ($addType === 'rehomed') {
        // RehomedPets INSERT logic
        $petKey = (int)$_POST['petKey'];
        $dateRehomed = $conn->real_escape_string($_POST['dateRehomed']);
        $adopterName = $conn->real_escape_string($_POST['adopterName']);
        $notes = $conn->real_escape_string($_POST['notes']);

        $sql_insert = "
            INSERT INTO RehomedPets 
            (PetKey, DateRehomed, AdopterName, Notes)
            VALUES (?, ?, ?, ?)
        ";
        
        $stmt = $conn->prepare($sql_insert);
        if ($stmt) {
            $stmt->bind_param("isss", $petKey, $dateRehomed, $adopterName, $notes);
            
            if ($stmt->execute()) {
                $success = true;
                $message = "New Rehomed Pet Record for PetKey #{$petKey} saved successfully.";
            } else {
                $message = 'Failed to execute insert: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $message = 'Failed to prepare statement for Rehomed Pets: ' . $conn->error;
        }

    } elseif ($addType === 'sustento') {
        // OwnerSupport INSERT logic
        $petKey = (int)$_POST['petKey'];
        $ownerName = $conn->real_escape_string($_POST['ownerName']);
        $supportType = $conn->real_escape_string($_POST['supportType']);
        $quantity = $conn->real_escape_string($_POST['quantity']);
        $dateSupport = $conn->real_escape_string($_POST['dateSupport']);
        $remarks = $conn->real_escape_string($_POST['remarks']);

        $sql_insert = "
            INSERT INTO OwnerSupport 
            (PetKey, OwnerNameContact, TypeOfSupport, QuantityAmount, DateOfSupport, Remarks)
            VALUES (?, ?, ?, ?, ?, ?)
        ";
        
        $stmt = $conn->prepare($sql_insert);
        if ($stmt) {
            $stmt->bind_param("isssss", $petKey, $ownerName, $supportType, $quantity, $dateSupport, $remarks);
            
            if ($stmt->execute()) {
                $success = true;
                $message = "New Owner Support Log for PetKey #{$petKey} saved successfully.";
            } else {
                $message = 'Failed to execute insert: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $message = 'Failed to prepare statement for Owner Support: ' . $conn->error;
        }
    } else {
        $message = "Invalid record type specified: {$addType}.";
    }

    // Send final JSON response and exit
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $message]);
    $conn->close();
    exit;
}
// --- *** FIXED PHP BLOCK END *** ---------------------------------------------------------------------


// 2. FETCH DATA FOR REHOMED PETS TABLE
$rehomed_data = [];
$sql_rehomed = "
    SELECT 
        p.PetID, 
        p.PetName, 
        p.Species, 
        p.Breed, 
        p.Age, 
        rp.DateRehomed, 
        rp.AdopterName, 
        rp.Notes
    FROM RehomedPets rp
    JOIN Pets p ON rp.PetKey = p.PetKey
    ORDER BY p.PetID ASC
";
$result_rehomed = $conn->query($sql_rehomed);
if ($result_rehomed && $result_rehomed->num_rows > 0) {
    while($row = $result_rehomed->fetch_assoc()) {
        $rehomed_data[] = $row;
    }
}

$application_data = [];
$sql_applications = "
    SELECT 
        ApplicationID, 
        ApplicantName, 
        SubmissionDate, 
        ApplicationNotes,
        Status
    FROM RehomingApplications
    ORDER BY SubmissionDate DESC
"; 
$result_applications = $conn->query($sql_applications);
if ($result_applications && $result_applications->num_rows > 0) {
    while($row = $result_applications->fetch_assoc()) {
        $application_data[] = $row;
    }
}

// 3.5 FETCH DATA FOR ADOPTION APPLICATIONS (FROM DATABASE)
$adoption_app_data = [];
$sql_adoption_app = "
    SELECT 
        AdoptionAppID, 
        ApplicantFirstName, 
        ApplicantLastName, 
        SubmissionDate, 
        Status
    FROM AdoptionApplications
    ORDER BY SubmissionDate DESC
"; 
$result_adoption_app = $conn->query($sql_adoption_app);
if ($result_adoption_app) {
    while($row = $result_adoption_app->fetch_assoc()) {
        $row['ApplicantName'] = $row['ApplicantFirstName'] . ' ' . $row['ApplicantLastName'];
        $adoption_app_data[] = $row;
    }
}


// 4. FETCH DATA FOR DAILY CARETAKING
$daily_care_data = [];
$sql_daily = "
    SELECT 
        dc.*, 
        p.PetID, 
        p.PetName
    FROM DailyCaretaking dc
    JOIN Pets p ON dc.PetKey = p.PetKey
    ORDER BY dc.DateUpdated DESC
";
$result_daily = $conn->query($sql_daily);
if ($result_daily && $result_daily->num_rows > 0) {
    while($row = $result_daily->fetch_assoc()) {
        $daily_care_data[] = $row;
    }
}

// 5. FETCH DATA FOR OWNER SUPPORT LOGS
$support_data = [];
$sql_support = "
    SELECT 
        os.*, 
        p.PetID, 
        p.PetName
    FROM OwnerSupport os
    JOIN Pets p ON os.PetKey = p.PetKey
    ORDER BY os.DateOfSupport DESC
";
$result_support = $conn->query($sql_support);
if ($result_support && $result_support->num_rows > 0) {
    while($row = $result_support->fetch_assoc()) {
        $support_data[] = $row;
    }
}


// 6. FETCH LIST OF CARETAKERS (FOR ASSIGNMENT DROPDOWNS)
$caretakers_list = [];
$sql_caretakers = "
    SELECT username AS FullName  
    FROM user_access_db
    WHERE Role = 'Caretaker'
    ORDER BY FullName ASC
"; 
$result_caretakers = $conn->query($sql_caretakers); 
if ($result_caretakers && $result_caretakers->num_rows > 0) {
    while($row = $result_caretakers->fetch_assoc()) {
        $caretakers_list[] = $row;
    }
}
// End of Caretaker fetch


// Close the database connection ONLY if not currently processing an AJAX request
if (!isset($_POST['action'])) {
    if (isset($conn) && $conn->ping()) {
        $conn->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Rehoming Management</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* CSS Styles (Gaya ng nasa nakaraang code) */
    body {
      font-family: Arial, sans-serif;
      background: #f9f7f6;
      color: #333;
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    html::-webkit-scrollbar,
    body::-webkit-scrollbar {
      display: none;
    }

    html, body {
      -ms-overflow-style: none;
      scrollbar-width: none;
      overflow-y: scroll;
    }

    /* Tabs */
    .top-bar {
        display: flex;
        align-items: flex-start;
        align-items: center;
        margin-bottom: 20px;
        width: 100%; 
        padding: 0 20px; 
        box-sizing: border-box; 
        
    }

    .tab-buttons {
        display: flex;
        background: #fff;
        align-items: flex-start;
        padding: 6px;
        width: 65%; 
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
        transition: all 0.2s ease;  
    }

    .tab-button.active {
        background: #cd8c5f;
        color: #fff;
        box-shadow: 2 4px 4px rgba(0, 0, 0, 0.2); 
    }

    .tab-button:hover:not(.active) { 
        background: #e0e0e0;
        color: #333;
    }
    
    .tab-button.active:hover {
        background: #cd8c5f;
        color: #fff;
        box-shadow: 2 4px 4px rgba(0, 0, 0, 0.2);
    }

    /* --- unified searchbox style used in all sections --- */
    .searchbox {
      display: flex;
      align-items: center;
      border: 1px solid #c49a6c;
      border-radius: 6px;
      overflow: hidden;
      background: #fff;
      max-width: 420px;
    }
    .searchbox input {
      flex: 1;
      border: none;
      padding: 8px 12px;
      outline: none;
      font-size: 14px;
    }
    .searchbox select {
      border: none;
      border-left: 1px solid #c49a6c;
      padding: 8px 10px;
      font-size: 14px;
      background: #fdfbf8;
      outline: none;
      cursor: pointer;
    }

    /* Controls fallback (if any left in code) */
    .controls {
      display: flex;
      justify-content: flex-start;
      gap: 12px;
      margin-bottom: 15px;
    }
    .controls input, .controls select {
      padding: 8px;
      border: 1px solid #c49a6c;
      border-radius: 4px;
    }

    /* Table */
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

    .view-btn {
      justify-content: center;
      border: 1px solid #cd8c5f;
      background-color: #fff;
      width: 50%;
      color: #cd8c5f;
      font-size: 13px;
      border-radius: 5px; 
      font-weight: 600;
      padding: 6px 10px;
      cursor: pointer;
    }
    .view-btn:hover {
      background-color: #f9f7f6;
    }
    .approval-select {
      justify-content: center;
      padding: 6px 10px;
      border: 1px solid #cd8c5f;
      border-radius: 5px;
      background-color: #cd8c5f;
      width: 80%;
      color: #fff;
      font-weight: 600;
      font-size: 14px;
      text-align: center;
      appearance: none;
      -webkit-appearance: none;
      -moz-appearance: none;
      background-image: url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http://www.w3.org/2000/svg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22white%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13.4-6.4H18.7a17.6%2017.6%200%200%200-13.4%206.4A17.6%2017.6%200%200%200%200%2082.8c0%205.8%202.3%2011.4%206.4%2015.5l129.5%20129.6a17.6%2017.6%200%200%200%2024.8%200l129.5-129.6c4.1-4.1%206.4-9.7%206.4-15.5a17.6%2017.6%200%200%200-5.4-12.8z%22/%3E%3C/svg%3E');
      background-repeat: no-repeat;
      background-position: right 8px center;
      background-size: 10px;  
    }
    
    /* Control Bar for Search and Add Button */
    .control-bar {
        display: flex;
        justify-content: space-between;
        align-items: center; 
        margin-bottom: 15px;
        width: 100%;
    }

    /* Status Colors */
    .status-pending { color: #c49a6c; font-weight: bold; }
    .status-approved { color: green; font-weight: bold; }
    .status-rejected { color: red; font-weight: bold; }
    .status- { color: #c49a6c; font-weight: bold; } /* Fallback for empty/null status */


    /* Sub-tabs (Caretaking) */
    .buttons { margin: 15px 0; display: flex; justify-content: space-between; align-items: center; width: 100%;}
    .nav-buttons-group { display: flex; }
    .nav-button {
      padding: 8px 16px;
      border: 1px solid #cd8c5f;
      margin-right: 6px;
      border-radius: 5px;
      background: #fff;
      cursor: pointer;
      color: #cd8c5f;
    }
    .nav-button:hover { background: #fff; }
    .nav-button.active {
      background: #cd8c5f;  
      color: #fff;
    }
    .subtab-content { margin-top: 10px; }

    /* Modal (Copied from animal.php for consistency) */
    .modal {
      display: none;
      position: fixed;
      z-index: 999;
      left: 0; top: 0;
      width: 100%; height: 100%;
      background: rgba(255, 255, 255, 0.2);
      backdrop-filter: blur(4px);
      -webkit-backdrop-filter: blur(5px);
    }
    .modal-content {
      background: #fff;
      border: 1px solid #888;
      margin: 50px auto;
      padding: 20px;
      width: 600px;
      border-radius: 6px;
      max-height: 80vh;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
    }
    .close-btn {
      float: right;
      font-size: 20px;
      cursor: pointer;
    }
    #addFormFields label { 
      display: block;
      margin-top: 10px;
      font-weight: bold;
    }
    #addFormFields input, #addFormFields select, #addFormFields textarea { 
      width: 100%;
      padding: 6px;
      margin-top: 5px;
      box-sizing: border-box; 
    }
    /* Bagong CSS para gayahin ang Volunteer Application style */
    #applicationFormContainer h2 {
        font-size: 18px; 
        margin-bottom: 20px; 
    }
    #applicationFormContainer h3 {
        font-size: 16px; 
        font-weight: bold;
        margin-top: 20px;
        margin-bottom: 6px;
    }
    #applicationFormContainer p, 
    #applicationFormContainer ul li {
        font-size: 15px; 
        margin-bottom: 10px; 
        line-height: 1.5; 
    }
    #applicationFormContainer hr {
        border: none;
        border-top: 1px solid #ccc; 
        margin: 20px 0;
    }
    #applicationFormContainer ul {
        list-style-type: none; 
        padding-left: 0;
    }
    #applicationFormContainer ul li b {
        font-weight: 600; 
    }
    /* End ng Bagong CSS */
    .save-new-btn {
        padding: 8px 15px;
        background: #cd8c5f; 
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
        color: white;
        margin-top: 15px;
    }
    .save-new-btn:hover {
        background: #ab7249;
    }
    .add-new-btn {
        background-color: #5cb85c;
        color: white;
        border: none;
        padding: 8px 15px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 14px;
        font-weight: bold;
        display: flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        transition: background-color 0.2s;
        height: 40px; 
    }

    .add-new-btn:hover {
        background-color: #4cae4c;
    }
    .tab-content {
      margin-bottom: 40px; 
    }
    .navbar-action-btn {
            color: #cd8c5f;
            background-color: #fff;
            padding: 6px 8px;
            font-size: 20px;
            font-weight: bold;
            border-radius: 5px;
            margin-left: 10px; 
            cursor: pointer; 
            text-decoration: none;
            transition: color 0.2s ease;    
        }
        .navbar-action-btn:hover {
            background: #cd8c5f;
            color: #fff;
            box-shadow: 2 4px 4px rgba(0, 0, 0, 0.2);
        } 
        .status-pending { color: orange; font-weight: bold; }
        .status-approved { color: green; font-weight: bold; }
        .status-rejected { color: red; font-weight: bold; }
        .table-responsive { overflow-x: auto; }
        #applicationsTable, #adoptionTable, #petsTable, #dailyTable, #sustentoTable { 
            width: 100%; 
            border-collapse: collapse; 
        }
        #applicationsTable th, #applicationsTable td,
        #adoptionTable th, #adoptionTable td,
        #petsTable th, #petsTable td,
        #dailyTable th, #dailyTable td,
        #sustentoTable th, #sustentoTable td { 
            padding: 12px 15px; 
            text-align: left; 
            border: 1px solid #ddd;
        }
        .view-btn, .approval-select { padding: 5px 10px; border-radius: 5px; cursor: pointer; }
  </style>
</head>
<body>
  <div class="rehoming-container">
    <div class="top-bar">
        <div class="tab-buttons">
          <button class="tab-button active" data-tab="pets">Rehomed Pets</button>
          <button class="tab-button" data-tab="applications">Rehoming Applications</button>
          <button class="tab-button" data-tab="adoption">Adoption Applications</button>
          <button class="tab-button" data-tab="caretaking">Caretaking</button>
        </div>
        <a href="rehoming_reports.php" class="navbar-action-btn" title="View Rehoming Management Reports">
            <i class="fa-solid fa-chart-line"></i>
            <span>Reports</span>
        </a>
    </div>

    
    <div id="pets" class="tab-content" style="display:block;">
      <div class="control-bar">
        <div class="searchbox">
          <input type="text" id="petSearch" placeholder="Search by Pet ID or Name..." onkeyup="applyPetFiltersAndSort()" />
          <select id="petFilter" onchange="applyPetFiltersAndSort()">
            <option value="all">All</option>
            <option value="idAsc">Pet ID ↑</option>
            <option value="idDesc">Pet ID ↓</option>
            <option value="dateAsc">Date Rehomed ↑</option>
            <option value="dateDesc">Date Rehomed ↓</option>

          </select>
        </div>
        <button class="add-new-btn" onclick="openAddModal('rehomed')">
            <i class="fas fa-plus"></i> Add Rehomed Pet
        </button>
      </div>
      <div class="table-responsive">
        <table id="petsTable">
          <thead>
            <tr>
              <th>Pet ID / Name</th>
              <th>Species</th>
              <th>Breed</th>
              <th>Age</th>
              <th>Date Rehomed</th>
              <th>Adopter</th>
              <th>Notes</th>
            </tr>
          </thead>
          <tbody>
            <?php
            foreach ($rehomed_data as $row) {
                $petIdName = htmlspecialchars($row['PetID']) . ' / ' . htmlspecialchars($row['PetName']);
                $dateDisplay = date('Y-m-d', strtotime($row['DateRehomed']));
                echo '<tr>';
                echo '<td>' . $petIdName . '</td>';
                echo '<td>' . htmlspecialchars($row['Species']) . '</td>';
                echo '<td>' . htmlspecialchars($row['Breed']) . '</td>';
                echo '<td>' . htmlspecialchars($row['Age']) . '</td>';
                echo '<td data-date="' . $dateDisplay . '">' . $dateDisplay . '</td>';
                echo '<td>' . htmlspecialchars($row['AdopterName']) . '</td>';
                echo '<td>' . htmlspecialchars($row['Notes']) . '</td>';
                echo '</tr>';
            }
            ?>
          </tbody>
        </table>
      </div>
    </div>

    <div id="applications" class="tab-content" style="display: none;">
      <div class="control-bar">
        <div class="searchbox">
          <input type="text" id="appSearch" placeholder="Search Applicant Name..." onkeyup="applyAppFilters()" />
          <select id="appFilter" onchange="applyAppFilters()">
            <option value="all">All</option>
            <option value="Approved">Approved</option>
            <option value="Rejected">Rejected</option>
            <option value="Pending">Pending</option>
          </select>
        </div>
        </div>

      <div class="table-responsive">
            <table id="applicationsTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Initial Submission Date</th>
                        <th>Application Details</th>
                        <th>Approval</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    foreach ($application_data as $row) {
                        $status = htmlspecialchars($row['Status'] ?? 'Pending'); 
                        $statusClass = 'status-' . strtolower($status);
                        $dateDisplay = date('Y-m-d', strtotime($row['SubmissionDate'] ?? ''));
                        $applicationId = htmlspecialchars($row['ApplicationID']);
                        
                        $sel_app = (strtolower($status) == 'approved') ? 'selected' : '';
                        $sel_rej = (strtolower($status) == 'rejected') ? 'selected' : '';

                        echo '<tr data-id="' . $applicationId . '">';
                        echo '<td>' . htmlspecialchars($row['ApplicantName'] ?? 'N/A') . '</td>';
                        echo '<td data-date="' . $dateDisplay . '">' . $dateDisplay . '</td>';

                        echo '<td>';
                        
                        if (strtolower($status) === 'approved') {
                            echo 'Completed';
                        } else {
                            echo '<button class="view-btn" onclick="showApplication(' . $applicationId . ')">View Application</button>';
                        }
                        
                        echo '</td>';
                        
                        echo '<td>';
                        echo '<select class="approval-select" data-id="' . $applicationId . '" onchange="updateStatus(this)">';
                        echo '<option value="">—</option>'; // Default/Pending
                        echo '<option value="Approved" ' . $sel_app . '>Approve</option>';
                        echo '<option value="Rejected" ' . $sel_rej . '>Reject</option>';
                        echo '</select>';
                        echo '</td>';
                        
                        echo '<td class="' . $statusClass . ' status-display">' . $status . '</td>';
                        echo '</tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="adoption" class="tab-content" style="display: none;">
      <div class="control-bar">
        <div class="searchbox">
          <input type="text" id="adoptionSearch" placeholder="Search Applicant Name..." onkeyup="applyAdoptionFilters()" />
          <select id="adoptionFilter" onchange="applyAdoptionFilters()">
            <option value="all">All</option>
            <option value="Approved">Approved</option>
            <option value="Rejected">Rejected</option>
            <option value="Pending">Pending</option>
          </select>
        </div>
      </div>
      <div class="table-responsive">
        <table id="adoptionTable">
          <thead>
            <tr>
              <th>Applicant Name</th>
              <th>Submission Date</th>
              <th>View Application</th>
              <th>Approval</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($adoption_app_data as $row) {
                $status = htmlspecialchars($row['Status'] ?? 'Pending');
                if (empty($status)) $status = 'Pending';
                
                $statusClass = 'status-' . strtolower($status);
                $dateDisplay = date('Y-m-d', strtotime($row['SubmissionDate']));
                $sel_app = (strtolower($status) == 'approved') ? 'selected' : '';
                $sel_rej = (strtolower($status) == 'rejected') ? 'selected' : '';

                $adoptionId = htmlspecialchars($row['AdoptionAppID'] ?? '0');

                echo '<tr data-id="' . $adoptionId . '">';
                echo '<td>' . htmlspecialchars($row['ApplicantName']) . '</td>';
                echo '<td data-date="' . $dateDisplay . '">' . $dateDisplay . '</td>';
                
                echo '<td>';
                if (strtolower($status) === 'approved') {
                    echo 'Completed';
                } else {
                    echo '<button class="view-btn" onclick="showAdoptionApplication(' . $adoptionId . ')">View Application</button>';
                }
                echo '</td>';

                echo '<td>';
                echo '<select class="approval-select" data-id="' . $adoptionId . '" onchange="updateAdoptionStatus(this)">';
                echo '<option value="">—</option>';
                echo '<option value="Approved" ' . $sel_app . '>Approve</option>';
                echo '<option value="Rejected" ' . $sel_rej . '>Reject</option>';
                echo '</select>';
                echo '</td>';
                echo '<td class="' . $statusClass . ' status-display">' . $status . '</td>'; 
                echo '</tr>';
            } ?>
          </tbody>
        </table>
      </div>
    </div>

    <div id="caretaking" class="tab-content" style="display: none;">
      <div class="control-bar">
        <div class="searchbox">
          <input type="text" id="careSearch" placeholder="Search by Pet ID or Name..." onkeyup="applyCareFiltersAndSort()" />
          <select id="careFilter" onchange="applyCareFiltersAndSort()">
            <option value="all">All</option>
            <option value="idAsc">Pet ID ↑</option>
            <option value="idDesc">Pet ID ↓</option>
            <option value="dateAsc">Date Updated ↑</option>
            <option value="dateDesc">Date Updated ↓</option>
            <option value="status-start">Start</option>
            <option value="status-working">Working</option>
            <option value="status-done">Done</option>
          </select>
        </div>
      </div>
      <div class="buttons">
        <div class="nav-buttons-group">
          <button class="nav-button active" data-subtab="daily" onclick="switchCareTab(this)">Daily Caretaking Records</button>
          <button class="nav-button" data-subtab="sustento" onclick="switchCareTab(this)">Owner Support Logs</button>
        </div>
        <button class="add-new-btn" id="addCareBtn" onclick="openAddModal('daily')">
            <i class="fas fa-plus"></i> Add Daily Record
        </button>
      </div>

      <div id="daily" class="subtab-content" style="display:block;">
       <div class="table-responsive">
        <table id="dailyTable">
          <thead>
            <tr>
              <th>Pet ID / Name</th>
              <th>Caretaker Assigned</th>
              <th>Feeding Schedule</th>
              <th>Exercise / Walk Schedule</th>
              <th>Medical Needs</th>
              <th>Hygiene</th>
              <th>Behavior Notes</th>
              <th>Date of Pickup</th>
              <th>Date Updated</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daily_care_data as $row) {
                $petIdName = htmlspecialchars($row['PetID']) . ' / ' . htmlspecialchars($row['PetName']);
                $dateDisplay = date('Y-m-d', strtotime($row['DateUpdated']));
                echo '<tr>';
                echo '<td>' . $petIdName . '</td>';
                echo '<td>' . htmlspecialchars($row['CaretakerAssigned']) . '</td>';
                echo '<td>' . htmlspecialchars($row['FeedingSchedule']) . '</td>';
                echo '<td>' . htmlspecialchars($row['ExerciseSchedule']) . '</td>';
                echo '<td>' . htmlspecialchars($row['MedicalNeeds']) . '</td>';
                echo '<td>' . htmlspecialchars($row['Hygiene']) . '</td>';
                echo '<td>' . htmlspecialchars($row['BehaviorNotes']) . '</td>';
                echo '<td>' . htmlspecialchars($row['DateofPickup']) . '</td>';
                echo '<td data-date="' . $dateDisplay . '">' . $dateDisplay . '</td>';
                echo '<td>' . htmlspecialchars($row['status']) . '</td>';
                echo '</tr>';
            } ?>
          </tbody>
        </table>
       </div>
      </div>

      <div id="sustento" class="subtab-content" style="display: none;">
       <div class="table-responsive">
        <table id="sustentoTable">
          <thead>
            <tr>
              <th>Pet ID / Name</th>
              <th>Owner Name / Contact</th>
              <th>Type of Support</th>
              <th>Quantity / Amount</th>
              <th>Date of Support</th>
              <th>Remarks / Notes</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($support_data as $row) {
                $petIdName = htmlspecialchars($row['PetID']) . ' / ' . htmlspecialchars($row['PetName']);
                $dateDisplay = date('Y-m-d', strtotime($row['DateOfSupport']));
                echo '<tr>';
                echo '<td>' . $petIdName . '</td>';
                echo '<td>' . htmlspecialchars($row['OwnerNameContact']) . '</td>';
                echo '<td>' . htmlspecialchars($row['TypeOfSupport']) . '</td>';
                echo '<td>' . htmlspecialchars($row['QuantityAmount']) . '</td>';
                echo '<td data-date="' . $dateDisplay . '">' . $dateDisplay . '</td>';
                echo '<td>' . htmlspecialchars($row['Remarks']) . '</td>';
                echo '</tr>';
            } ?>
          </tbody>
        </table>
       </div>
      </div>
    </div>

  </div>

  <div id="applicationModal" class="modal">
    <div class="modal-content">
      <span class="close-btn" onclick="closeModal('applicationModal')">&times;</span>
      <div id="applicationFormContainer">
        </div>
    </div>
  </div>

  <div id="addModal" class="modal">
      <div class="modal-content">
          <span class="close-btn" onclick="closeModal('addModal')">&times;</span>
          <h2 id="addModalTitle">Add New Record</h2>
          <form id="addForm">
              <input type="hidden" id="addType" name="addType">
              <div id="addFormFields">
                  </div>
              <button type="submit" class="save-new-btn">Save Record</button>
          </form>
      </div>
  </div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    // --- Modal Functions ---
    function openModal(modalId) {
      document.getElementById(modalId).style.display = 'block';
    }

    function closeModal(modalId) {
      document.getElementById(modalId).style.display = 'none';
      if (modalId === 'addModal') {
          document.getElementById('addForm').reset();
      }
    }

    // --- Tab Switching Logic ---
    document.querySelectorAll('.tab-button').forEach(button => {
        button.addEventListener('click', function() {
            const tabName = this.dataset.tab;
            
            document.querySelectorAll('.tab-content').forEach(content => {
                content.style.display = 'none';
            });

            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('active');
            });

            document.getElementById(tabName).style.display = 'block';
            this.classList.add('active');
        });
    });

    function switchCareTab(button) {
      document.querySelectorAll('#caretaking .nav-button').forEach(btn => {
          btn.classList.remove('active');
      });
      button.classList.add('active');

      document.querySelectorAll('#caretaking .subtab-content').forEach(content => {
          content.style.display = 'none';
      });
      document.getElementById(button.dataset.subtab).style.display = 'block';

      updateCaretakingAddButton(button.dataset.subtab);
    }
    
    function updateCaretakingAddButton(subtab) {
        const addButton = document.getElementById('addCareBtn');
        if (subtab === 'daily') {
            addButton.innerHTML = '<i class="fas fa-plus"></i> Add Daily Record';
            addButton.onclick = function() { openAddModal('daily'); };
        } else if (subtab === 'sustento') {
            addButton.innerHTML = '<i class="fas fa-plus"></i> Add Support Log';
            addButton.onclick = function() { openAddModal('sustento'); };
        }
    }


    // --- CRUD/Modal Logic ---

    // 1. Fetch and Display Rehoming Application Details (AJAX)
    function showApplication(applicationId) {
        // ... (function implementation is not shown here for brevity but should be in your file)
        const modalContent = document.getElementById('applicationFormContainer');
        modalContent.innerHTML = 'Loading application details...';
        openModal('applicationModal');

        const formData = new FormData();
        formData.append('action', 'fetch_application_details');
        formData.append('application_id', applicationId);
        
        fetch('rehoming.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const details = data.data;
                const status = details.Status || 'Pending'; 
                modalContent.innerHTML = `
                    <h2>Rehoming Application #${details.ApplicationID}</h2>
                    <hr>
                    <h3>Applicant Contact Information</h3>
                    <ul>
                        <li><b>Name:</b> ${details.ApplicantName}</li>
                        <li><b>Email:</b> ${details.Email}</li>
                        <li><b>Mobile:</b> ${details.MobileNumber}</li>
                        <li><b>Status:</b> <span class="${'status-' + status.toLowerCase()}">${status}</span></li>
                        <li><b>Submission Date:</b> ${details.SubmissionDate.split(' ')[0]}</li>
                    </ul>
                    <hr>
                    <h3>Owner Details</h3>
                    <ul>
                        <li><b>Full Name:</b> ${details.OwnerFirstName} ${details.OwnerLastName}</li>
                        <li><b>Age/Sex/DOB:</b> ${details.OwnerAge} / ${details.OwnerSex} / ${details.OwnerBirthday}</li>
                        <li><b>Address:</b> ${details.OwnerAddress}, ${details.OwnerStreet}, ${details.OwnerCity}, ${details.OwnerProvince}</li>
                    </ul>
                    <hr>
                    <h3>Pet Information</h3>
                    <ul>
                        <li><b>Type:</b> ${details.PetType}</li>
                        <li><b>Breed:</b> ${details.PetBreed}</li>
                        <li><b>Age/Gender:</b> ${details.PetAge} / ${details.PetGender}</li>
                        <li><b>Vaccinated:</b> ${details.IsVaccinated}</li>
                        <li><b>Health Issues:</b> ${details.PetHealthIssues || 'None recorded'}</li>
                        <li><b>Owned For:</b> ${details.OwnershipDuration}</li>
                        <li><b>Keep Until:</b> ${details.KeepUntil}</li>
                    </ul>
                    <hr>
                    <h3>Rehoming Rationale</h3>
                    <p>${details.RehomeReason}</p>
                    <hr>
                    <h3>Management Notes</h3>
                    <p>${details.ApplicationNotes || 'No notes available.'}</p>
                `;
            } else {
                modalContent.innerHTML = `<h2>Error</h2><p>${data.message}</p>`;
            }
        })
        .catch(error => {
            modalContent.innerHTML = `<h2>Error</h2><p>Failed to fetch application details. Is the server running? ${error.message}</p>`;
        });
    }

    // 2. Fetch and Display Adoption Application Details (AJAX)
    function showAdoptionApplication(adoptionId) {
        // ... (function implementation is not shown here for brevity but should be in your file)
        const modalContent = document.getElementById('applicationFormContainer');
        modalContent.innerHTML = 'Loading adoption application details...';
        openModal('applicationModal');

        const formData = new FormData();
        formData.append('action', 'fetch_adoption_details');
        formData.append('adoption_id', adoptionId);
        
        fetch('rehoming.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const details = data.data;
                const status = details.Status || 'Pending';
                
                const petName = details.PetName || 'N/A';
                const petID = details.PetID || 'N/A';
                const birthday = details.Birthday || 'N/A';
                const sex = details.Sex || 'N/A';
                const age = details.Age || 'N/A';
                const address = details.Address || 'N/A';
                const city = details.City || 'N/A';
                const province = details.Province || 'N/A';
                const homeIs = details.HomeIs || 'N/A';
                const liveIn = details.LiveIn || 'N/A';
                const hasAllergies = details.HasAllergies || 'N/A';
                const refName = (details.RefFirstName || 'N/A') + ' ' + (details.RefLastName || '');
                const refRel = details.RefRelationship || 'N/A';
                const refMobile = details.RefMobile || 'N/A';

                modalContent.innerHTML = `
                    <h2>Adoption Application #${details.AdoptionAppID}</h2>
                    <hr>
                    <h3>Applicant Information</h3>
                    <ul>
                        <li><b>Name:</b> ${details.ApplicantName}</li>
                        <li><b>Email:</b> ${details.Email}</li>
                        <li><b>Mobile:</b> ${details.MobileNumber}</li>
                        <li><b>Status:</b> <span class="${'status-' + status.toLowerCase()}">${status}</span></li>
                        <li><b>Submission Date:</b> ${details.SubmissionDate.split(' ')[0]}</li>
                    </ul>
                    <hr>
                    <h3>Applicant Profile</h3>
                    <ul>
                        <li><b>Birthday / Age / Sex:</b> ${birthday} / ${age} / ${sex}</li>
                        <li><b>Address:</b> ${address}</li>
                        <li><b>City / Province:</b> ${city} / ${province}</li>
                        <li><b>Lives In:</b> ${liveIn}</li>
                        <li><b>Home Is:</b> ${homeIs}</li>
                        <li><b>Has Allergies:</b> ${hasAllergies}</li>
                    </ul>
                    <hr>
                    <h3>Pet Details (Requested)</h3>
                    <ul>
                        <li><b>PetID:</b> ${petID}</li>
                        <li><b>PetName:</b> ${petName}</li>
                    </ul>
                    <hr>
                    <h3>Reference</h3>
                    <ul>
                        <li><b>Name:</b> ${refName.trim()}</li>
                        <li><b>Relationship:</b> ${refRel}</li>
                        <li><b>Mobile:</b> ${refMobile}</li>
                    </ul>
                `;
            } else {
                modalContent.innerHTML = `<h2>Error</h2><p>${data.message}</p>`;
            }
        })
        .catch(error => {
            modalContent.innerHTML = `<h2>Error</h2><p>Failed to fetch adoption application details. Is the server running? ${error.message}</p>`;
        });
    }

    // 3. Status Update Logic (REHOMING)
    function updateStatus(selectElement) {
        // ... (function implementation is not shown here for brevity but should be in your file)
        const appId = selectElement.dataset.id;
        const newStatus = selectElement.value;
        const row = selectElement.closest('tr');
        const statusCell = row.querySelector('.status-display');
        const detailsCell = row.querySelectorAll('td')[2];
        const originalStatus = statusCell.textContent.trim();
        
        if (!newStatus) return;

        if (!confirm(`Are you sure you want to change the status of Rehoming Application #${appId} to ${newStatus}?`)) {
            selectElement.value = originalStatus === 'Pending' ? '' : originalStatus;
            return; 
        }

        const formData = new FormData();
        formData.append('action', 'update_application_status');
        formData.append('application_id', appId);
        formData.append('new_status', newStatus); 
        
        fetch('rehoming.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                statusCell.textContent = newStatus;
                statusCell.className = `status-display status-${newStatus.toLowerCase()}`;
                alert(data.message);
                
                if (newStatus === 'Approved') {
                    detailsCell.innerHTML = 'Completed';
                } else {
                    detailsCell.innerHTML = `<button class="view-btn" onclick="showApplication(${appId})">View Application</button>`;
                }

            } else {
                alert(`Error updating status for Application #${appId}: ${data.message}. Please refresh the page.`);
                selectElement.value = originalStatus === 'Pending' ? '' : originalStatus;
            }
        })
        .catch(error => {
            alert(`Network error occurred while updating status for Application #${appId}: ${error.message}.`);
            selectElement.value = originalStatus === 'Pending' ? '' : originalStatus;
        });
    }

    // 4. Status Update Logic (ADOPTION)
    function updateAdoptionStatus(selectElement) {
        // ... (function implementation is not shown here for brevity but should be in your file)
        const adoptionId = selectElement.dataset.id;
        const newStatus = selectElement.value;
        const row = selectElement.closest('tr');
        const statusCell = row.querySelector('.status-display');
        const detailsCell = row.querySelectorAll('td')[2];
        const originalStatus = statusCell.textContent.trim();
        
        if (!newStatus) return;

        if (!confirm(`Are you sure you want to change the status of Adoption Application #${adoptionId} to ${newStatus}?`)) {
            selectElement.value = originalStatus === 'Pending' ? '' : originalStatus;
            return; 
        }

        const formData = new FormData();
        formData.append('action', 'update_adoption_status');
        formData.append('adoption_id', adoptionId);
        formData.append('new_status', newStatus); 

        fetch('rehoming.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                statusCell.textContent = newStatus;
                statusCell.className = `status-display status-${newStatus.toLowerCase()}`;
                alert(data.message);
                
                if (newStatus === 'Approved') {
                    detailsCell.innerHTML = 'Completed';
                } else {
                    detailsCell.innerHTML = `<button class="view-btn" onclick="showAdoptionApplication(${adoptionId})">View Application</button>`;
                }
            } else {
                alert(`Error updating status for Adoption Application #${adoptionId}: ${data.message}. Please refresh the page.`);
                selectElement.value = originalStatus === 'Pending' ? '' : originalStatus;
            }
        })
        .catch(error => {
            alert(`Network error occurred while updating status for Adoption Application #${adoptionId}: ${error.message}.`);
            selectElement.value = originalStatus === 'Pending' ? '' : originalStatus;
        });
    }

    // 5. Dynamic Form Generation for Adding New Records
    function openAddModal(type) {
        const formFieldsDiv = document.getElementById('addFormFields');
        const form = document.getElementById('addForm');
        const modalTitle = document.getElementById('addModalTitle');
        document.getElementById('addType').value = type;
        formFieldsDiv.innerHTML = '';
        
        form.onsubmit = saveNewRecord; 

        if (type === 'rehomed') {
            modalTitle.textContent = 'Add New Rehomed Pet';
            formFieldsDiv.innerHTML = `
                <label for="petKey">PetKey (from Pets table)</label>
                <input type="text" id="petKey" name="petKey" placeholder="e.g., 1, 2, 3..." required>
                <label for="dateRehomed">Date Rehomed</label>
                <input type="date" id="dateRehomed" name="dateRehomed" value="${new Date().toISOString().split('T')[0]}" required>
                <label for="adopterName">Adopter Name</label>
                <input type="text" id="adopterName" name="adopterName" required>
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes"></textarea>
                `;
        } else if (type === 'daily') {
            modalTitle.textContent = 'Add New Daily Care Record';
            
            let caretakerOptions = '';
            <?php foreach ($caretakers_list as $caretaker) { ?>
                caretakerOptions += `<option value="<?php echo htmlspecialchars($caretaker['FullName']); ?>"><?php echo htmlspecialchars($caretaker['FullName']); ?></option>`;
            <?php } ?>

            formFieldsDiv.innerHTML = `
                <label for="petKey_care">PetKey (from Pets table)</label>
                <input type="number" id="petKey_care" name="petKey" placeholder="e.g., 1, 2, 3..." required>
                <label for="caretaker">Caretaker Assigned</label>
                <select id="caretaker" name="caretaker" required>
                    <option value="">-- Select Caretaker --</option>
                    ${caretakerOptions}
                </select>
                <label for="feeding">Feeding Schedule</label>
                <input type="text" id="feeding" name="feeding" required>
                <label for="exercise">Exercise / Walk Schedule</label>
                <input type="text" id="exercise" name="exercise">
                <label for="medical">Medical Needs</label>
                <textarea id="medical" name="medical"></textarea>
                <label for="hygiene">Hygiene</label>
                <input type="text" id="hygiene" name="hygiene">
                <label for="behavior">Behavior Notes</label>
                <textarea id="behavior" name="behavior"></textarea>
                <label for="datePickup">Date of Pickup</label>
                <input type="date" id="datePickup" name="datePickup">
                <label for="dateUpdated">Date Updated</label>
                <input type="date" id="dateUpdated" name="dateUpdated" value="${new Date().toISOString().split('T')[0]}" required>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="Start">Start</option>
                    <option value="Working">Working</option>
                    <option value="Done">Done</option>
                </select>
            `;
        } else if (type === 'sustento') {
            modalTitle.textContent = 'Add New Owner Support Log';
            formFieldsDiv.innerHTML = `
                <label for="petKey_support">PetKey (from Pets table)</label>
                <input type="number" id="petKey_support" name="petKey" placeholder="e.g., 1, 2, 3..." required>
                <label for="ownerName">Owner Name / Contact</label>
                <input type="text" id="ownerName" name="ownerName" required>
                <label for="supportType">Type of Support</label>
                <input type="text" id="supportType" name="supportType" required>
                <label for="quantity">Quantity / Amount</label>
                <input type="text" id="quantity" name="quantity">
                <label for="dateSupport">Date of Support</label>
                <input type="date" id="dateSupport" name="dateSupport" value="${new Date().toISOString().split('T')[0]}" required>
                <label for="remarks">Remarks / Notes</label>
                <textarea id="remarks" name="remarks"></textarea>
            `;
        }
        openModal('addModal');
    }

    // 6. Generic Save Function (AJAX) - FIXED RELOAD LOGIC
    function saveNewRecord(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        
        formData.append('action', 'save_new_record'); 

        fetch('rehoming.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            const contentType = response.headers.get("content-type");
            if (contentType && contentType.indexOf("application/json") !== -1) {
                return response.json();
            } else {
                return response.text().then(text => {
                    throw new Error("Server did not return JSON. Full response: " + text.substring(0, 200) + '...');
                });
            }
        })
        .then(data => {
            if (data.success) {
                alert(data.message); 
                closeModal('addModal');
                // *** Ito ang magre-reload kapag SUCCESSFUL talaga ***
                location.reload(); 
            } else {
                // Display the DETAILED error message from PHP/MySQL
                alert(`Error saving record: ${data.message}`);
            }
        })
        .catch(error => {
            alert(`A critical network or server processing error occurred. Check browser console for details. Error: ${error.message}`);
            console.error("AJAX Error:", error);
        });
    }
    
    // Close modal when clicking outside
    window.onclick = function(e) {
      if (e.target == document.getElementById("applicationModal")) closeModal('applicationModal');
      if (e.target == document.getElementById("addModal")) closeModal('addModal');
    };
    
    // --- Filter and Sort Logic (Shared function framework) ---
    function getCellSortValue(row, colIndex, isDateSort) {
        const cell = row.querySelector(`td:nth-child(${colIndex + 1})`);
        if (!cell) return null;
        
        if (isDateSort) {
            return cell.dataset.date ? new Date(cell.dataset.date) : new Date(0); 
        }
        return cell.textContent.trim(); 
    }

    function sortRows(table, sortType) {
        const tbody = table.querySelector('tbody');
        if (!tbody) return;
        
        const rows = Array.from(tbody.querySelectorAll('tr'));
        let sortColumnIndex = -1; 
        let isAscending = true;
        let isDateSort = false;
        let isNumericSort = false;

        if (sortType === 'idAsc') { sortColumnIndex = 0; isAscending = true; isNumericSort = true; }
        else if (sortType === 'idDesc') { sortColumnIndex = 0; isAscending = false; isNumericSort = true; }
        else if (sortType === 'dateAsc' || sortType === 'dateDesc') {
            isDateSort = true;
            isAscending = sortType === 'dateAsc';
            const tableId = table.id;
            if (tableId === 'petsTable') sortColumnIndex = 4; 
            else if (tableId === 'applicationsTable') sortColumnIndex = 1; 
            else if (tableId === 'adoptionTable') sortColumnIndex = 1; 
            else if (tableId === 'dailyTable') sortColumnIndex = 8; 
            else if (tableId === 'sustentoTable') sortColumnIndex = 4; 
        } else {
            return; 
        }
        
        if (sortColumnIndex === -1) return;

        rows.sort((a, b) => {
            const valA = getCellSortValue(a, sortColumnIndex, isDateSort);
            const valB = getCellSortValue(b, sortColumnIndex, isDateSort);

            let comparison = 0;
            if (isDateSort) {
                comparison = valA - valB;
            } else if (isNumericSort) {
                const numA = parseFloat(valA.replace(/[^0-9.]/g, '')) || 0;
                const numB = parseFloat(valB.replace(/[^0-ind.]/g, '')) || 0;
                comparison = numA - numB;
            } else {
                comparison = valA.localeCompare(valB, undefined, {sensitivity: 'base'});
            }
            
            return isAscending ? comparison : -comparison;
        });

        rows.forEach(row => tbody.appendChild(row));
    }
    
    function filterTable(tableId, searchInputId, filterSelectId, searchColumnIndex, filterColumnIndex) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const rows = table.querySelector('tbody').querySelectorAll('tr');
        const searchTerm = document.getElementById(searchInputId).value.toLowerCase();
        const filterValue = document.getElementById(filterSelectId).value;

        rows.forEach(row => {
            let showRow = true;
            const cells = row.querySelectorAll('td');

            if (searchTerm && cells[searchColumnIndex]) {
                const text = cells[searchColumnIndex].textContent.toLowerCase();
                if (!text.includes(searchTerm)) {
                    showRow = false;
                }
            }

            if (filterValue !== 'all' && cells[filterColumnIndex]) {
                let status = cells[filterColumnIndex].textContent.trim();
                if (status === "") status = "Pending";

                if (filterValue.startsWith('status-')) {
                    if (status.toLowerCase() !== filterValue.replace('status-', '').toLowerCase()) {
                         showRow = false;
                    }
                } 
                else if (filterValue.toLowerCase() !== status.toLowerCase()) {
                    showRow = false;
                }
            }

            row.style.display = showRow ? '' : 'none';
        });

        sortRows(table, filterValue);
    }

    // Specific filter/sort calls
    function applyPetFiltersAndSort() {
        filterTable('petsTable', 'petSearch', 'petFilter', 0, -1); 
    }

    function applyAppFilters() {
        filterTable('applicationsTable', 'appSearch', 'appFilter', 0, 4); 
    }

    function applyAdoptionFilters() {
        filterTable('adoptionTable', 'adoptionSearch', 'adoptionFilter', 0, 4); 
    }
    
    function applyCareFiltersAndSort() {
        const activeTab = document.querySelector('#caretaking .nav-button.active');
        if (!activeTab) return;
        
        const activeTabId = activeTab.dataset.subtab;

        if (activeTabId === 'daily') {
            filterTable('dailyTable', 'careSearch', 'careFilter', 0, 9); 
        } else if (activeTabId === 'sustento') {
            filterTable('sustentoTable', 'careSearch', 'careFilter', 0, -1); 
        }
    }
    
    document.addEventListener('DOMContentLoaded', () => {
        const activeSubTab = document.querySelector('.nav-button.active');
        if (activeSubTab) {
            updateCaretakingAddButton(activeSubTab.dataset.subtab);
        }
        applyPetFiltersAndSort();
        applyAppFilters();
        applyAdoptionFilters();
        applyCareFiltersAndS(); 
    });

</script>
</body>
</html>