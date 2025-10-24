<?php
// reports.php
session_start();

// 1. DATABASE CONNECTION DETAILS (Copied from animal.php)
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

// ----------------------------------------------------
// A. ANIMAL INVENTORY REPORT (Current Count)
// ----------------------------------------------------
$total_animals_in_care = 0;

// CORRECTED LINE: Added PetID to the SELECT list to resolve the "Undefined array key 'PetID'" error.
$sql_inventory = "SELECT PetKey, PetID, PetName, Species, Breed, Gender, Age, CurrentStatus, IntakeDate, PhotoPath 
                  FROM Pets 
                  WHERE CurrentStatus NOT IN ('Adopted', 'Deceased', 'Rehomed') 
                  ORDER BY IntakeDate ASC";
$result_inventory = $conn->query($sql_inventory);
$inventory_data = $result_inventory ? $result_inventory->fetch_all(MYSQLI_ASSOC) : [];
$total_animals_in_care = count($inventory_data);


// ----------------------------------------------------
// B. INTAKE AND OUTCOME REPORT (For the current year)
// ----------------------------------------------------
$current_year = date('Y');
$intake_outcome_metrics = [
    'TotalIntakes' => 0,
    'TotalAdoptions' => 0,
    'TotalReunifications' => 0, // Assuming this is part of the outcome status
    'TotalDeceased' => 0,
    'TotalOtherOutcomes' => 0,
    'LiveReleaseRate' => 0.0,
];

// Query 1: Total Intakes (Count all animals whose IntakeDate is this year)
$sql_intakes = "SELECT COUNT(PetKey) AS TotalIntakes 
                FROM Pets 
                WHERE YEAR(IntakeDate) = {$current_year}";
$result_intakes = $conn->query($sql_intakes);
if ($result_intakes) {
    $intake_outcome_metrics['TotalIntakes'] = $result_intakes->fetch_assoc()['TotalIntakes'] ?? 0;
}

// Query 2: Outcomes (Count specific CurrentStatus outcomes this year)
$sql_outcomes = "SELECT CurrentStatus, COUNT(PetKey) AS TotalCount 
                 FROM Pets 
                 WHERE YEAR(IntakeDate) = {$current_year} AND CurrentStatus IN ('Adopted', 'Deceased', 'Rehomed', 'Transferred')
                 GROUP BY CurrentStatus";
$result_outcomes = $conn->query($sql_outcomes);

if ($result_outcomes) {
    while($row = $result_outcomes->fetch_assoc()) {
        $status = $row['CurrentStatus'];
        $count = (int)$row['TotalCount'];
        
        if ($status === 'Adopted') {
            $intake_outcome_metrics['TotalAdoptions'] = $count;
        } elseif ($status === 'Rehomed') {
            $intake_outcome_metrics['TotalReunifications'] = $count; 
        } elseif ($status === 'Deceased') {
            $intake_outcome_metrics['TotalDeceased'] = $count;
        } else {
             $intake_outcome_metrics['TotalOtherOutcomes'] += $count;
        }
    }
}

// Calculate Live Release Rate (LRR)
$total_intakes = (int)$intake_outcome_metrics['TotalIntakes'];
$live_outcomes = (int)$intake_outcome_metrics['TotalAdoptions'] + (int)$intake_outcome_metrics['TotalReunifications'] + (int)$intake_outcome_metrics['TotalOtherOutcomes']; 

if ($total_intakes > 0) {
    $intake_outcome_metrics['LiveReleaseRate'] = ($live_outcomes / $total_intakes) * 100;
}


// ----------------------------------------------------
// C. LENGTH OF STAY REPORT
// ----------------------------------------------------
$avg_length_of_stay = 0;
$long_stay_threshold_days = 60;

// Query: Calculate Average Length of Stay (ALOS) for CURRENTLY HOUSED animals
$sql_alos = "SELECT AVG(DATEDIFF(CURDATE(), IntakeDate)) AS ALOS_Days 
             FROM Pets 
             WHERE CurrentStatus NOT IN ('Adopted', 'Deceased', 'Rehomed', 'Transferred')";
$result_alos = $conn->query($sql_alos);

if ($result_alos && $result_alos->num_rows > 0) {
    $avg_length_of_stay = round($result_alos->fetch_assoc()['ALOS_Days'] ?? 0, 1);
}

// Query: List of Long Stay Animals (More than 60 days)
$sql_long_stay = "SELECT PetID, PetName, Species, CurrentStatus, IntakeDate, DATEDIFF(CURDATE(), IntakeDate) AS DaysInCare
                  FROM Pets 
                  WHERE CurrentStatus NOT IN ('Adopted', 'Deceased', 'Rehomed', 'Transferred') 
                  AND DATEDIFF(CURDATE(), IntakeDate) >= {$long_stay_threshold_days}
                  ORDER BY DaysInCare DESC";
$result_long_stay = $conn->query($sql_long_stay);
$long_stay_data = $result_long_stay ? $result_long_stay->fetch_all(MYSQLI_ASSOC) : [];


// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Animal Management Reports</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Styles (same as previous response, omitted for brevity) */
        body { font-family: Arial, sans-serif; background: #f9f7f3; margin: 0; padding: 20px; }
        .header { display: flex; align-items: center; margin-bottom: 30px; }
        .header h2 { margin: 0; color: #333; }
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
        .inventory-count-table th, .long-stay-table th { text-align: left; }
    </style>
</head>
<body>
    <div class="header">
        <a href="animal.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Animals</a>
        <h2>Animal Management Reports</h2>
    </div>

    <div class="report-section">
        <h3>Intake and Outcome Summary (Year: <?php echo $current_year; ?>)</h3>
        <div class="kpi-grid">
            <div class="kpi-card" style="background: #e6f0e6;">
                <p>Total Intakes</p>
                <h4><?php echo number_format($intake_outcome_metrics['TotalIntakes']); ?></h4>
            </div>
            <div class="kpi-card">
                <p>Total Adoptions</p>
                <h4><?php echo number_format($intake_outcome_metrics['TotalAdoptions']); ?></h4>
            </div>
            <div class="kpi-card">
                <p>Total Other Live Outcomes (Rehomed/Transferred)</p>
                <h4><?php echo number_format($intake_outcome_metrics['TotalReunifications'] + $intake_outcome_metrics['TotalOtherOutcomes']); ?></h4>
            </div>
            <div class="kpi-card" style="background: #f0e6e6;">
                <p>Total Deceased</p>
                <h4><?php echo number_format($intake_outcome_metrics['TotalDeceased']); ?></h4>
            </div>
        </div>
        <div class="kpi-card" style="width: 300px; margin: 0 auto; background: #cd8c5f; color: white;">
            <p style="color: white; font-weight: bold;">LIVE RELEASE RATE (LRR)</p>
            <h4 style="color: white; font-weight: bold;"><?php echo number_format($intake_outcome_metrics['LiveReleaseRate'], 1); ?>%</h4>
        </div>
    </div>

    <div class="report-section">
        <h3>Length of Stay Analysis (Currently Housed Animals)</h3>
        <div class="kpi-grid">
            <div class="kpi-card" style="background: #f0ece6;">
                <p>Average Length of Stay (ALOS)</p>
                <h4><?php echo $avg_length_of_stay; ?> Days</h4>
            </div>
            <div class="kpi-card" style="background: #f0e6e6;">
                <p>Animals with Stay > <?php echo $long_stay_threshold_days; ?> Days</p>
                <h4><?php echo number_format(count($long_stay_data)); ?></h4>
            </div>
        </div>
        
        <h4>Long Stay Animals (Over <?php echo $long_stay_threshold_days; ?> Days)</h4>
        <?php if (!empty($long_stay_data)): ?>
        <table class="long-stay-table">
            <thead>
                <tr>
                    <th>Pet ID</th><th>Name</th><th>Species</th><th>Current Status</th><th>Intake Date</th><th>Days in Care</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($long_stay_data as $pet): ?>
                <tr>
                    <td><?php echo htmlspecialchars($pet['PetID']); ?></td>
                    <td><?php echo htmlspecialchars($pet['PetName']); ?></td>
                    <td><?php echo htmlspecialchars($pet['Species']); ?></td>
                    <td><?php echo htmlspecialchars($pet['CurrentStatus']); ?></td>
                    <td><?php echo htmlspecialchars($pet['IntakeDate']); ?></td>
                    <td style="text-align: center; font-weight: bold; color: #d9534f;"><?php echo htmlspecialchars($pet['DaysInCare']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p>No animals currently exceed the <?php echo $long_stay_threshold_days; ?> day threshold. Great job!</p>
        <?php endif; ?>
    </div>

    <div class="report-section">
        <h3>Current Animal Inventory (Total: <?php echo number_format($total_animals_in_care); ?>)</h3>
        <?php if (!empty($inventory_data)): ?>
        <table class="inventory-count-table">
            <thead>
                <tr>
                    <th>Pet ID</th><th>Name</th><th>Species</th><th>Breed</th><th>Gender</th><th>Age</th><th>Current Status</th><th>Intake Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inventory_data as $pet): ?>
                <tr>
                    <td><?php echo htmlspecialchars($pet['PetID']); ?></td> 
                    <td><?php echo htmlspecialchars($pet['PetName']); ?></td>
                    <td><?php echo htmlspecialchars($pet['Species']); ?></td>
                    <td><?php echo htmlspecialchars($pet['Breed']); ?></td>
                    <td><?php echo htmlspecialchars($pet['Gender']); ?></td>
                    <td><?php echo htmlspecialchars($pet['Age']); ?></td>
                    <td><?php echo htmlspecialchars($pet['CurrentStatus']); ?></td>
                    <td><?php echo htmlspecialchars($pet['IntakeDate']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p>The current inventory is empty.</p>
        <?php endif; ?>
    </div>

</body>
</html>