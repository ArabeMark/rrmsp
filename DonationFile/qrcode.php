<?php
session_start();
include "db.php"; 

// --- 1. HANDLE FORM SUBMISSION (Database Insertion) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ref_number'])) {
    
    // a. Validate the reference number (strip spaces first)
    $ref_number_raw = trim($_POST['ref_number']);
    // Strip spaces for storage/validation (must be 13 digits)
    $ref_number = str_replace(' ', '', $ref_number_raw);

    if (strlen($ref_number) !== 13 || !is_numeric($ref_number)) {
        $_SESSION['error'] = "Invalid Reference Number. It must be exactly 13 digits.";
        header("Location: qrcode.php");
        exit();
    }
    
    // b. Retrieve donation data from session
    if (!isset($_SESSION['pending_donation'])) {
        $_SESSION['error'] = "Session expired. Please start the donation again.";
        header("Location: donation.php");
        exit();
    }

    $donation_data = $_SESSION['pending_donation'];
    
    // c. Save donation data to the database
    $fname = $conn->real_escape_string($donation_data['fname']);
    $mobile = $conn->real_escape_string($donation_data['mobile']);
    $amount = $conn->real_escape_string($donation_data['amount']); 
    $expenses = $conn->real_escape_string($donation_data['expenses']);

// ✅ FIX: Set donor_id to 0 instead of null if it's a guest, 
// to satisfy the 'donor_id' NOT NULL constraint in the database.
$donor_id = $_SESSION['donor_id'] ?? 0;


    // ✅ Insert donation record
    // The bind_param type 'i' (integer) is correct for 0.
    $stmt = $conn->prepare("INSERT INTO donations (donor_id, name, mobile, amount, expenses, ref_number) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issdss", $donor_id, $fname, $mobile, $amount, $expenses, $ref_number);

    if ($stmt->execute()) {
        $new_donation_id = $conn->insert_id; 
        
        // d. Set session data for receipt
        // 🚨 FIX: Must set $_SESSION['donation'] for reciept.php to work.
        // Use the existing $donation_data and add the new details
        $_SESSION['donation'] = $donation_data; 
        $_SESSION['donation']['ref_number'] = $ref_number_raw;
        $_SESSION['donation']['donation_id'] = $new_donation_id;
        
        unset($_SESSION['pending_donation']); 

        // ✅ FIXED SPELLING
        header("Location: reciept.php");
        exit();
    } else {
        $_SESSION['error'] = "Database insertion failed: " . $stmt->error;
        header("Location: qrcode.php");
        exit();
    }
}


// --- 2. HANDLE PAGE LOAD (Displaying QR Code) ---

// Check if pending donation data exists
if (!isset($_SESSION['pending_donation'])) {
    header("Location: donation.php");
    exit();
}

$donation = $_SESSION['pending_donation'];

// Display any server-side errors (if submission failed)
$error_message = '';
if (isset($_SESSION['error'])) {
    $error_message = $_SESSION['error'];
    unset($_SESSION['error']);
}

// ✅ Extract donation details from session
$fname = htmlspecialchars($donation['fname']);
$lname = ""; 
$amount = htmlspecialchars($donation['amount']);
$mobile = htmlspecialchars($donation['mobile']); 

// Generate QR link data (cannot use donation ID yet, as it's not saved)
// ⚠️ CHANGE "http://localhost/your_project_folder/..." 
$qr_link_data = "GCash:09932584599;Amount:{$amount};Name:{$fname}";
$qr_link = "http://localhost/your_project_folder/verify_payment.php?" . urlencode($qr_link_data);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>GCash Payment</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f0eb;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .container {
            display: flex;
            background: white;
            border-radius: 10px;
            box-shadow: 0px 2px 6px rgba(0,0,0,0.15);
            overflow: hidden;
            max-width: 700px;
            width: 90%;
        }
        .qrcode {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f8f8f8;
            padding: 10px;
        }
        .details {
            flex: 1;
            padding: 20px;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .details h2 {
            margin: 0 0 10px 0;
            font-size: 22px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 8px;
        }
        .details p {
            font-size: 14px;
            margin: 8px 0;
        }
        
        /* Style for the reference number input */
        #refNoInput {
            padding: 10px;
            margin-top: 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
            text-align: center;
            width: 100%; /* Ensure input takes full width of form */
            box-sizing: border-box;
        }

        /* Error message style */
        .error-message {
            color: #ff0000;
            font-size: 12px;
            margin-top: 5px;
        }

        /* Base style for the button */
        .button {
            display: inline-block;
            margin-top: 15px;
            background: #cd8c5f;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border: none; /* Change from a to button or make it submit a form */
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            transition: background 0.3s;
        }
        .button:hover:not(:disabled) {
            background: #a96e47;
        }
        
        /* Style for the disabled state */
        .button:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="qrcode">
            <img src="../img/qrcode.jpg" style="width: 100%;" alt="QR Code">
        </div>

        <div class="details">
            <h2>GCash Payment</h2>
            <p><b>GCash Number:</b> 09932584599</p>
            <p>Hi <b><?= $fname ?></b>, please send ₱<?= $amount ?> via GCash using the QR code.</p>
            
            <?php if ($error_message): ?>
                <p class="error-message"><?= htmlspecialchars($error_message) ?></p>
            <?php endif; ?>

            <form method="POST">
                <input type="text" 
                       name="ref_number"
                       id="refNoInput" 
                       placeholder="Ref Number (Format: 0000 000 000000)"
                       oninput="checkRefNumber(this)"
                       maxlength="15"
                       required>
                
                <button type="submit" class="button" id="receiptButton" disabled>
                    I've Paid - See Receipt
                </button>
            </form>
        </div>
    </div>

<script>
// ✅ JAVASCRIPT LOGIC TO FORMAT, VALIDATE, AND TOGGLE BUTTON
const refNoInput = document.getElementById('refNoInput');
const receiptButton = document.getElementById('receiptButton');

// Function to handle formatting and validation
function checkRefNumber(input) {
    let value = input.value;
    
    // 1. Strip all non-digit characters to get the pure 13-digit number
    let cleanedValue = value.replace(/\D/g, '');
    let formattedValue = '';

    // 2. Apply the 4-3-6 formatting as the user types
    if (cleanedValue.length > 0) {
        // First 4 digits
        formattedValue += cleanedValue.substring(0, 4);
    }
    
    // Space and next 3 digits
    if (cleanedValue.length > 4) {
        formattedValue += ' ' + cleanedValue.substring(4, 7);
    }
    
    // Space and last 6 digits
    if (cleanedValue.length > 7) {
        formattedValue += ' ' + cleanedValue.substring(7, 13);
    }

    // 3. Update the input field with the formatted value
    input.value = formattedValue;
    
    // 4. Validation: Check if the stripped value has exactly 13 digits
    if (cleanedValue.length === 13) {
        // If valid, enable the button
        receiptButton.disabled = false;
    } else {
        // If not valid, disable the button
        receiptButton.disabled = true;
    }
}

// Initial check to ensure the button is disabled on page load
checkRefNumber(refNoInput);
</script>
</body>
</html>