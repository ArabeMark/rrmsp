<?php
// =================================================================
// 1. PHP INITIAL SETUP AND DATABASE CONNECTION
// =================================================================

session_start();

// Database Connection Details (Adjust if necessary)
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "rrmsp_db"; 

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error); 
}

// --- Helper Functions ---

function fetch_data($conn, $sql) {
    $result = $conn->query($sql);
    if (!$result) {
        error_log("MySQL Error in fetch_data: " . $conn->error . " | SQL: " . $sql);
        return [];
    }
    if ($result->num_rows > 0) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

function format_currency($amount) {
    if (!is_numeric($amount)) $amount = 0;
    return '₱' . number_format($amount, 0, '.', ',');
}

// =================================================================
// 2. FETCH DATA FOR KPIs AND DETAILED REPORT
// =================================================================

// A. Fetch all donation records (for the detailed table)
$sql_donations = "
    SELECT 
        DonationID, 
        DonorName, 
        Type, 
        Amount, 
        DateReceived,
        Notes
    FROM Donation_report
    ORDER BY DateReceived DESC
";
$donations_data = fetch_data($conn, $sql_donations);
$total_records = count($donations_data);

// B. Calculate total monetary donations
$sql_total_cash = "
    SELECT SUM(Amount) AS TotalCash
    FROM Donation_report
    WHERE Type IN ('Cash', 'Gcash', 'Bank Transfer')
";
$result_cash = fetch_data($conn, $sql_total_cash);
$total_cash_donations = $result_cash[0]['TotalCash'] ?? 0;
$formatted_total_cash = format_currency($total_cash_donations);

// C. Calculate In-Kind Donation Count
$sql_in_kind_count = "
    SELECT COUNT(DonationID) AS InKindCount
    FROM Donation_report
    WHERE Type NOT IN ('Cash', 'Gcash', 'Bank Transfer')
";
$result_in_kind = fetch_data($conn, $sql_in_kind_count);
$in_kind_count = $result_in_kind[0]['InKindCount'] ?? 0;

// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donation Management Reports</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* General Styles */
        body { font-family: Arial, sans-serif; background: #f9f7f3; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        
        /* Header and Buttons */
        .header { display: flex; justify-content: left; align-items: center; gap: 20px; margin-bottom: 30px; }
        .header h2 {margin: 0; color: #000;}
        .back-btn { 
            background-color: #cd8c5f; 
            color: white; 
            border: none; 
            padding: 8px 15px; 
            border-radius: 5px; 
            cursor: pointer; 
            text-decoration: none; 
            font-size: 14px; 
            font-weight: bold; 
        }

        /* Report Sections */
        .report-section { 
            background: #ffffff; 
            padding: 20px; 
            margin-bottom: 30px; 
            border-radius: 8px; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.1); 
        }
        .report-section h3 { 
            color: #cd8c5f; 
            border-bottom: 2px solid #f0ece6; 
            padding-bottom: 10px; 
            margin-bottom: 20px; 
        }

        /* KPIs */
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .kpi-card { background: #f0ece6; padding: 20px; border-radius: 6px; text-align: center; }
        .kpi-card p { margin: 0; font-size: 14px; color: #555; }
        .kpi-card h4 { margin: 5px 0 0; font-size: 28px; color: #333; }
        .kpi-card.highlight { background: #e6f0e6; } /* Light green for cash */

        /* Table Styles */
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; font-size: 14px; }
        th { background-color: #cd8c5f; color: white; cursor: pointer; }
        tr:nth-child(even) { background-color: #f9f7f6; }
        
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <a href="donation.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Donation Management</a>
        <h2>Donation Management Reports</h2>
    </div>

    <div class="report-section">
        <h3>Summary Metrics</h3>
        <div class="kpi-grid">
            <div class="kpi-card highlight">
                <p>Total Cash Donations Received</p>
                <h4><?php echo $formatted_total_cash; ?></h4>
            </div>
            <div class="kpi-card">
                <p>Total Donation Records</p>
                <h4><?php echo number_format($total_records); ?></h4>
            </div>
            <div class="kpi-card">
                <p>Total In-Kind Donations</p>
                <h4><?php echo number_format($in_kind_count); ?></h4>
            </div>
            <div class="kpi-card">
                <p>Monetary Donations</p>
                <h4><?php 
                    $cash_count = $total_records - $in_kind_count;
                    echo number_format($cash_count); 
                ?> Records</h4>
            </div>
        </div>
    </div>
    
    <div class="report-section">
        <h3>Detailed Donation Log</h3>
        <?php if (!empty($donations_data)): ?>
        <table id="donationReportTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Donor Name</th>
                    <th>Type</th>
                    <th>Amount/Item</th>
                    <th>Date Received</th>
                    <th>Notes/Description</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($donations_data as $donation): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($donation['DonationID']); ?></td>
                        <td><?php echo htmlspecialchars($donation['DonorName']); ?></td>
                        <td><?php echo htmlspecialchars($donation['Type']); ?></td>
                        <td>
                            <?php 
                                // Display currency format for cash types, raw string for others
                                if (in_array($donation['Type'], ['Cash', 'Gcash', 'Bank Transfer'])) {
                                    echo format_currency($donation['Amount']);
                                } else {
                                    echo htmlspecialchars($donation['Amount']);
                                }
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($donation['DateReceived']); ?></td>
                        <td><?php echo htmlspecialchars($donation['Notes']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p>No donation records found to generate a detailed report.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>