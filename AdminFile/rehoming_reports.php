<?php
// rehoming_reports.php (FINAL FIX - Using backticks and ensuring snake_case for all columns in both query and fetch)
session_start();

// 1. DATABASE CONNECTION DETAILS
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "rrmsp_db"; 

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$current_year = date('Y');

// ====================================================
// SECTION 1: REHOMING APPLICATION METRICS
// ====================================================
$app_metrics = ['TotalApplications' => 0, 'TotalAdoptions' => 0, 'PendingApplications' => 0, 'AdoptionRate' => 0.0];

// A. Count all applications (Column: Status)
$sql_app_count = "SELECT `Status`, COUNT(*) AS TotalCount FROM RehomingApplications GROUP BY `Status`";
$result_app_count = $conn->query($sql_app_count);

if ($result_app_count) {
    while($row = $result_app_count->fetch_assoc()) {
        $app_metrics['TotalApplications'] += $row['TotalCount'];
        
        // Count applications that are in a pending state
        if (strcasecmp($row['Status'], 'Pending') == 0 || strcasecmp($row['Status'], 'Review') == 0) {
            $app_metrics['PendingApplications'] += $row['TotalCount'];
        }
    }
}

// B. Total Completed Adoptions (From RehomedPets table)
$sql_completed = "SELECT COUNT(*) AS TotalAdoptions FROM RehomedPets WHERE YEAR(DateRehomed) = {$current_year}";
$result_completed = $conn->query($sql_completed);
if ($result_completed) {
    $app_metrics['TotalAdoptions'] = $result_completed->fetch_assoc()['TotalAdoptions'] ?? 0;
}

// C. Adoption Rate: Completed Adoptions / Total Applications
if ($app_metrics['TotalApplications'] > 0) {
    $app_metrics['AdoptionRate'] = ($app_metrics['TotalAdoptions'] / $app_metrics['TotalApplications']) * 100;
}

// D. List of Pending Applications
// Using only known working columns (ApplicationID, SubmissionDate, ApplicantName)
$sql_pending_list = "SELECT ApplicationID, SubmissionDate, ApplicantName 
                     FROM RehomingApplications 
                     WHERE Status IN ('Pending', 'Review') 
                     ORDER BY SubmissionDate DESC";
$result_pending_list = $conn->query($sql_pending_list);

// CRITICAL: If the query fails, output the exact MySQL error message.
if (!$result_pending_list) {
    die("<h1>DATABASE QUERY FAILED!</h1>
         <p><strong>MySQL Error:</strong> " . $conn->error . "</p>
         <p><strong>ACTION:</strong> Please check the spelling of SubmissionDate or ApplicantName in your RehomingApplications table.</p>");
}

$pending_applications_data = $result_pending_list->fetch_all(MYSQLI_ASSOC) ?? [];


// ====================================================
// SECTION 2: REHOMED PETS LIST
// ====================================================
$sql_rehomed_list = "SELECT 
                        p.PetID, 
                        p.PetName, 
                        p.Species, 
                        p.Breed, 
                        rp.DateRehomed, 
                        rp.AdopterName, 
                        rp.Notes
                    FROM RehomedPets rp
                    JOIN Pets p ON rp.PetKey = p.PetKey
                    ORDER BY p.PetID ASC";
$result_rehomed_list = $conn->query($sql_rehomed_list);
$rehomed_pets_data = $result_rehomed_list ? $result_rehomed_list->fetch_all(MYSQLI_ASSOC) : [];


// ====================================================
// SECTION 3: CARETAKING/SUPPORT LOGS
// ====================================================
// Table name is confirmed: 'caretaking'
$caretaking_table_name = 'caretaking'; 

// CRITICAL FIX: Using backticks for all snake_case column names based on the structure.
$sql_care_logs = "SELECT 
                    `pet_id`,
                    `owner_name`, 
                    `type_of_support`, 
                    `quantity_amount`, 
                    `date_of_support`,
                    `remarks_notes`
                  FROM {$caretaking_table_name}
                  WHERE YEAR(`date_of_support`) = {$current_year}
                  ORDER BY `date_of_support` DESC";

$result_care_logs = $conn->query($sql_care_logs);

// Handle potential column error
$total_care_logs = 0;
if (!$result_care_logs) {
    $care_logs_data = [];
    $care_logs_error = $conn->error; 
} else {
    $care_logs_data = $result_care_logs->fetch_all(MYSQLI_ASSOC) ?? [];
    $total_care_logs = count($care_logs_data);
    $care_logs_error = null;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rehoming Management Reports</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Shared CSS Styles (omitted for brevity) */
        body { font-family: Arial, sans-serif; background: #f9f7f3; margin: 0; padding: 20px; }
        .header { display: flex; align-items: center; margin-bottom: 30px; }
        .back-btn { background-color: #cd8c5f; color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; margin-right: 20px; text-decoration: none; font-size: 14px; font-weight: bold; }
        .report-section { background: #ffffff; padding: 20px; margin-bottom: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .report-section h3 { color: #cd8c5f; border-bottom: 2px solid #f0ece6; padding-bottom: 10px; margin-bottom: 20px; }
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .kpi-card { background: #f0ece6; padding: 20px; border-radius: 6px; text-align: center; }
        .kpi-card p { margin: 0; font-size: 14px; color: #555; }
        .kpi-card h4 { margin: 5px 0 0; font-size: 28px; color: #333; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; font-size: 14px; }
        th { background-color: #cd8c5f; color: white; text-align: center; }
        tr:nth-child(even) { background-color: #f9f7f6; }
        .note { color: #d9534f; font-style: italic; font-size: 14px; }
    </style>
</head>
<body>
    <div class="header">
        <a href="rehoming.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to rehoming management</a>
        <h2>Rehoming Management Reports</h2>
    </div>

    <div class="report-section">
        <h3>Application and Adoption Metrics (Year: <?php echo $current_year; ?>)</h3>
        <p>Includes Rehoming Applications and Adoption Applications combined.</p>
        <div class="kpi-grid">
            <div class="kpi-card" style="background: #e6f0e6;">
                <p>Total Applications Received</p>
                <h4><?php echo number_format($app_metrics['TotalApplications']); ?></h4>
            </div>
            <div class="kpi-card">
                <p>Total Adoptions Completed (This Year)</p>
                <h4><?php echo number_format($app_metrics['TotalAdoptions']); ?></h4>
            </div>
            <div class="kpi-card">
                <p>Pending Applications</p>
                <h4><?php echo number_format($app_metrics['PendingApplications']); ?></h4>
            </div>
            <div class="kpi-card" style="background: #cd8c5f; color: white;">
                <p style="color: white; font-weight: bold;">Adoption Success Rate</p>
                <h4 style="color: white; font-weight: bold;"><?php echo number_format($app_metrics['AdoptionRate'], 1); ?>%</h4>
            </div>
        </div>
    </div>
    
    <div class="report-section">
        <h3>Pending Applications List</h3>
        <?php if (!empty($pending_applications_data)): ?>
        <table>
            <thead><tr><th>Application ID</th><th>Applicant Name</th><th>Application Date</th></tr></thead>
            <tbody>
                <?php foreach ($pending_applications_data as $app): ?>
                <tr>
                    <td><?php echo htmlspecialchars($app['ApplicationID'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($app['ApplicantName'] ?? 'Unknown'); ?></td>
                    <td><?php echo htmlspecialchars($app['SubmissionDate'] ?? 'N/A'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?><p>No pending applications for review.</p><?php endif; ?>
    </div>

    <div class="report-section">
        <h3>Rehomed Pets Registry</h3>
        <p>A list of all pets successfully rehomed.</p>
        <?php if (!empty($rehomed_pets_data)): ?>
        <table>
            <thead><tr><th>Pet ID</th><th>Name</th><th>Species</th><th>Breed</th><th>Adopter Name</th><th>Date Rehomed</th><th>Notes</th></tr></thead>
            <tbody>
                <?php foreach ($rehomed_pets_data as $pet): ?>
                <tr>
                    <td><?php echo htmlspecialchars($pet['PetID'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($pet['PetName'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($pet['Species'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($pet['Breed'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($pet['AdopterName'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($pet['DateRehomed'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($pet['Notes'] ?? ''); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?><p>No pets have been marked as rehomed yet.</p><?php endif; ?>
    </div>

    <div class="report-section">
        <h3>Caretaking and Support Logs (Total Logs: <?php echo number_format($total_care_logs); ?>)</h3>
        <?php if ($care_logs_error): ?>
            <p class="note">**DATABASE ERROR:** May problema sa Caretaking Logs query.</p>
            <p class="note">MySQL Error: <?php echo htmlspecialchars($care_logs_error); ?></p>
            <p class="note">**CRITICAL:** Kung mag-error pa rin ito, ang **`caretaking`** table ay maaaring wala sa database na **`rrmsp_db`** o hindi pa tama ang spelling ng table name. Ang lahat ng column names ay tama na batay sa istruktura ng table.</p>
        <?php elseif (!empty($care_logs_data)): ?>
        <table>
            <thead><tr><th>Pet ID</th><th>Owner Name/Contact</th><th>Type of Support</th><th>Qty/Amount</th><th>Date of Support</th><th>Remarks</th></tr></thead>
            <tbody>
                <?php foreach ($care_logs_data as $log): ?>
                <tr>
                    <td><?php echo htmlspecialchars($log['pet_id'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($log['owner_name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($log['type_of_support'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($log['quantity_amount'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($log['date_of_support'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($log['remarks_notes'] ?? ''); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?><p>No caretaking or support logs found for this year.</p><?php endif; ?>
    </div>
</body>
</html>