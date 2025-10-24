<?php
// =================================================================
// 1. PHP INITIAL SETUP AND AJAX HANDLER
// =================================================================

// ⚠️ RECOMMENDED: Temporary Enable Error Reporting (Remove once live)
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

session_start();

header('Content-Type: text/html');

// Database Connection Settings (***PALITAN ANG CREDENTIALS DITO***)
$servername = "localhost"; // Usually 'localhost'
$username = "root";       // Your actual DB username
$password = "";           // Your actual DB password
$dbname = "rrmsp_db";     // Your actual DB name

// Connect to MySQL
if (!($conn = new mysqli($servername, $username, $password, $dbname))) {
    // If connection fails here, we cannot proceed, so die.
    die("Database Connection failed: " . $conn->connect_error);
}

// --- Helper Functions ---

function fetch_data($conn, $sql) {
    // Execute query and check for errors
    $result = $conn->query($sql);
    if (!$result) {
        // Log the exact error and the SQL query for debugging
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
    // Formats as ₱1,234 (no decimal places)
    return '₱' . number_format($amount, 0, '.', ',');
}

// Using prepared statements to prevent SQL Injection
function get_monthly_chart_data($conn, $requested_month_year) {
    if (empty($requested_month_year) || strtotime($requested_month_year) === false) {
        $requested_month_year = date('Y-m');
    }

    $start_of_month = date('Y-m-01', strtotime($requested_month_year));
    $end_of_month = date('Y-m-t', strtotime($requested_month_year));

    // SQL with placeholders (?)
    $sql_chart_data = "SELECT donation_date, SUM(amount) AS daily_total 
                       FROM donations 
                       WHERE donation_date BETWEEN ? AND ? 
                       GROUP BY donation_date 
                       ORDER BY donation_date ASC";
    
    // Prepare the statement
    if (!($stmt = $conn->prepare($sql_chart_data))) {
        error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error);
        return [];
    }

    // Bind parameters (s for string)
    if (!$stmt->bind_param("ss", $start_of_month, $end_of_month)) {
        error_log("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);
        $stmt->close();
        return [];
    }
    
    // Execute the statement
    if (!$stmt->execute()) {
        error_log("Execute failed: (" . $stmt->errno . ") " . $stmt->error);
        $stmt->close();
        return [];
    }
    
    $result_chart_data = $stmt->get_result();
    
    // Build the full month map (all days, even without donations)
    $date_map = [];
    $current_time_itr = strtotime($start_of_month);
    $end_time_itr = strtotime($end_of_month);

    while ($current_time_itr <= $end_time_itr) {
        $date = date('Y-m-d', $current_time_itr);
        $label = date('j', $current_time_itr); 
        $date_map[$date] = ['label' => $label, 'total' => 0];
        $current_time_itr = strtotime('+1 day', $current_time_itr);
    }

    if ($result_chart_data) {
        while ($row = $result_chart_data->fetch_assoc()) {
            if (isset($date_map[$row['donation_date']])) {
                $date_map[$row['donation_date']]['total'] = (float)$row['daily_total'];
            }
        }
    }
    
    $stmt->close(); // Close the statement

    return [
        'labels' => array_column($date_map, 'label'),
        'data' => array_column($date_map, 'total'),
        'month_year' => date('Y-m', strtotime($requested_month_year)),
        'month_name' => date('F Y', strtotime($requested_month_year))
    ];
}


// --- CRITICAL AJAX Handler for Chart Data ---
if (isset($_GET['chart_month'])) {
    ob_clean(); 
    header('Content-Type: application/json');

    try {
        if ($conn->connect_error) {
            throw new Exception("Database connection failed during AJAX call: " . $conn->connect_error);
        }

        $chart_data_response = get_monthly_chart_data($conn, $_GET['chart_month']);
        
        if (empty($chart_data_response) && !empty($_GET['chart_month'])) {
             http_response_code(500);
             echo json_encode(['error' => 'Database query failed or returned no data unexpectedly.']);
             $conn->close();
             exit;
        }

        echo json_encode($chart_data_response);
        
    } catch (Exception $e) {
        http_response_code(500);
        error_log("Server error fetching chart data: " . $e->getMessage()); 
        echo json_encode(['error' => 'Server error fetching chart data.']);
    }
    
    $conn->close();
    exit; 
}


// =================================================================
// 2. MAIN PAGE DATA FETCH
// =================================================================

ob_end_flush(); 

$current_date = date('Y-m-d'); 
$current_month = date('Y-m', strtotime($current_date));
$last_month = date('Y-m', strtotime("$current_month -1 month"));
$current_week_start = date('Y-m-d', strtotime('last monday', strtotime($current_date))); 
$current_week_end = date('Y-m-d', strtotime('sunday', strtotime($current_date))); 
$yesterday = date('Y-m-d', strtotime("$current_date -1 day"));

// --- Summary Statistics ---
$sql_total = "SELECT SUM(amount) AS total FROM donations";
$stats['total_donation'] = fetch_data($conn, $sql_total)[0]['total'] ?? 0;

$sql_last_month = "SELECT SUM(amount) AS total FROM donations WHERE DATE_FORMAT(donation_date, '%Y-%m') = '$last_month'";
$last_month_total = fetch_data($conn, $sql_last_month)[0]['total'] ?? 0;
$stats['diff_last_month'] = $stats['total_donation'] - $last_month_total;

$sql_this_month = "SELECT SUM(amount) AS total FROM donations WHERE DATE_FORMAT(donation_date, '%Y-%m') = '$current_month'";
$stats['donation_this_month'] = fetch_data($conn, $sql_this_month)[0]['total'] ?? 0;

$sql_yesterday = "SELECT SUM(amount) AS total FROM donations WHERE donation_date = '$yesterday'";
$yesterday_total = fetch_data($conn, $sql_yesterday)[0]['total'] ?? 0;
$diff_yesterday_calc = ($stats['donation_this_month'] - $yesterday_total); 
$stats['percent_change_yesterday'] = number_format(($yesterday_total > 0) ? ($diff_yesterday_calc / $yesterday_total) * 100 : 0, 2);


$sql_this_week = "SELECT SUM(amount) AS total, COUNT(DISTINCT name) AS donors FROM donations 
                  WHERE donation_date BETWEEN '$current_week_start' AND '$current_week_end'";
$week_data = fetch_data($conn, $sql_this_week)[0];
$stats['donation_this_week'] = $week_data['total'] ?? 0;
// FIX: Assign the donors count to the stat variable
$stats['donors_this_week'] = $week_data['donors'] ?? 0; 

// Uses distinct names from the 'donations' table as the donor counter
$sql_total_donors = "SELECT COUNT(DISTINCT name) AS total FROM donations"; 
$stats['total_donors'] = fetch_data($conn, $sql_total_donors)[0]['total'] ?? 0;

// Uses distinct names from the 'donations' table for comparison
$sql_last_month_donors = "SELECT COUNT(DISTINCT name) AS total FROM donations WHERE DATE_FORMAT(donation_date, '%Y-%m') = '$last_month'";
$last_month_donors = fetch_data($conn, $sql_last_month_donors)[0]['total'] ?? 0;
$percent_change_donors = ($last_month_donors > 0) ? (($stats['total_donors'] - $last_month_donors) / $last_month_donors) * 100 : 0;
$stats['percent_change_donors'] = number_format($percent_change_donors, 2);


// --- Donation History and Top Donors (ADJUSTED FOR YOUR TABLE COLUMNS) ---

// FIX: Uses 'expenses' column name from the 'donations' table.
$sql_history = "SELECT 
                    name AS donor_name,       
                    mobile AS contact_number,  
                    amount, 
                    expenses,                  
                    donation_date 
                FROM donations
                ORDER BY donation_date DESC";
$history = fetch_data($conn, $sql_history);


// FIX: Calculates Top Donors based on the 'name' column.
$sql_top_donors = "SELECT name AS donor_name, SUM(amount) AS total_donated 
                   FROM donations
                   GROUP BY name 
                   ORDER BY total_donated DESC 
                   LIMIT 3";
$top_donors = fetch_data($conn, $sql_top_donors);


// --- Chart Setup Data ---
$sql_available_months = "SELECT DISTINCT DATE_FORMAT(donation_date, '%Y-%m') AS month_year 
                          FROM donations 
                          ORDER BY month_year ASC";
$available_months_result = fetch_data($conn, $sql_available_months);
$available_months = array_column($available_months_result, 'month_year');

if (!empty($available_months)) {
    if (in_array($current_month, $available_months)) {
        $initial_chart_month = $current_month;
    } else {
        $initial_chart_month = end($available_months);
    }
} else {
    $initial_chart_month = date('Y-m'); 
}

$chart_data = get_monthly_chart_data($conn, $initial_chart_month);


// Prepare JSON payload for JavaScript
$json_data = json_encode([
    "stats" => $stats,
    "history" => $history,
    "top_donors" => $top_donors,
    "chart" => $chart_data,
    "available_months" => $available_months,
    "initial_month" => $initial_chart_month
]);

$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Donation Management</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    body {
        margin: 0;
        padding: 0 20px;
        font-family: Arial,sans-serif;
        background: #f9f7f6;
        overflow-x: hidden;
    }
    h2,h3{
        margin: 0;
    }
    /* Stat cards */
    .stats-row {
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        margin: 0 0 30px 0;
        padding-top: 20px;
    }
    .stat-card {
        flex: 1;
        min-width: 220px;
        background: #fff;
        padding: 5px 20px 5px 25px;
        border-radius: 5px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        position: relative;
    }
    .stat-value {
        font-size: 32px;
        font-weight: 700;
        margin: 0;
    }

    /* Main row: Left + Right column */
    .main-row {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .left-col {
        flex: 2;
        min-width: 400px;
        display: flex;
        flex-direction: column;
        /* FINAL CSS FIX: Ensure left column has space */
        min-height: 500px; 
    }

    .right-col {
        flex: 1;
        min-width: 550px;
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    /* Search bar */
    .section-header {
        display: flex;
        flex-wrap: wrap;             
        align-items: center;
        gap: 10px;
        margin-bottom: 15px;
    }

    .search-bar {
        display: flex;
        align-items: center;
        background: #fff;
        border-radius: 5px;
        padding: 4px 10px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        height: 40px;
        flex: 1;                    
        max-width: 100%;    
        min-width: 250px;  
    }

    .search-actions {
        display: flex;
        gap: 10px;
        flex: 1;                        
        min-width: 200px;           
        justify-content: flex-end;
    }


    .search-actions select,
    .search-actions button {
        flex: 1; 
        min-width: 40px; 
        max-width: 105px; 
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 14px;
        transition: width 0.3s ease;
    }

    
    .search-bar input {
        flex: 1;
        justify-items: left;
        border: none;
        outline: none;
        padding: 8px 12px;
        font-size: 14px;
        color: #333;  
        min-width: 80px; 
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

    .search-actions .find {
        display: flex;
        align-items: center;
        gap: 6px;
        background: #cd8c5f;
        color: #fff;
        border: none;
        border-radius: 25px;
        padding: 6px 14px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
    }
    /* Donation Table */
    .table-wrapper {
        max-height: 480px;   
        overflow-y: auto;  
        display: block;    
        /* CRITICAL FIX: Ensure wrapper takes full width */
        width: 100%; 
        /* ADDED: Ensures it grows to fill vertical space in left-col */
        flex-grow: 1;
    }

    table {
        /* CRITICAL FIX: Ensure table takes full width of wrapper */
        width: 100%;
        border-collapse:collapse;
        background:#fff;
        border-radius: 2px;
        box-shadow:0 2px 6px rgba(0,0,0,0.08);
    }
    thead {
        background:#d3a37c;
        color:#fff;
        cursor:pointer;
        /* Ensures header stays visible when scrolling */
        position: sticky;
        top: 0;
        z-index: 10;
    }
    table tr {height: 50px;}

    th,td {
        padding:12px 15px;
        text-align:left;
    }
    tbody tr {
        border-bottom:1px solid #eee;
    }

    .chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 16px;
        margin-bottom: 5px;
    }
    .chart-header h3 {
        font-size: 20px;
        font-weight: 700;
    }
    .chart-nav {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    /* Style for Nav Buttons */
    .chart-nav button {
        padding: 6px 10px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 14px;
        background-color: #fff;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 5px;
        transition: background-color 0.2s;
    }
    .chart-nav button:hover:not(:disabled) {
        background-color: #eee;
    }
    .chart-nav button:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    #currentMonthName {
        font-size: 16px;
        min-width: 120px; 
        text-align: center;
        font-weight: 600;
    }

    .chart-box,
    .top-donor {
        background: #fff;
        border-radius: 5px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        padding: 10px 18px;
    }

    .chart-box {
        height: 200px;
        padding-top: 15px;
    }
    .chart-box canvas {
        width: 100% !important;
        height: 100% !important;
    }

    /*Top Donor*/
    .top-donor {
        height: 190px;
        padding-top: 5px;
    }

    .leaderboard {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .donor {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 6px;
        background: #fdfdfd;
        border: 1px solid #eee;
        border-radius: 8px;
    }

    .donor-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .donor-info img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
    }

    .rank {
        background: #cd8c5f;
        color: #fff;
        font-weight: bold;
        font-size: 13px;
        border-radius: 50%;
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .donor-name {
        font-size: 15px;
        font-weight: 600;
    }

    .donation {
        text-align: right;
    }

    .donation span {
        font-size: 12px;
        color: #777;
        display: block;
        margin-right: 20px;
    }

    .donation strong {
        font-size: 16px;
        color: #333;
        margin-right: 20px;
    }
    .navbar-action-btn {
        color: #cd8c5f;
        margin-left: 77%; 
        background-color: #fff;
        display: flex;
        padding: 6px 8px;
        font-size: 20px;
        margin-top: -50px;
        font-weight: bold;
        border-radius: 5px;
        cursor: pointer;
        gap: 10px; 
        text-decoration: none;
        transition: color 0.2s ease; 
    }
    .navbar-action-btn:hover {
        background: #cd8c5f;
        color: #fff;
        box-shadow: 2 4px 4px rgba(0, 0, 0, 0.2);
    }


</style>
</head>
<body>

    <div class="stats-row">
      <div class="stat-card">
        <p style="color:#868686;font-weight:550;">Total Donation</p>
        <div style="display:flex;align-items:center;gap:12px;">
          <span class="stat-value"><?= format_currency($stats['total_donation']) ?></span>
          <small style="color:#555;font-size:14px;margin-top:12px;">Updated 10m ago</small>
        </div>
        <?php $color = $stats['diff_last_month'] >= 0 ? '#317f43' : '#c0392b'; ?>
        <p style="margin-top:10px;font-weight:600;color:<?= $color ?>;">
            <?= ($stats['diff_last_month'] >= 0 ? '+' : '') . format_currency(abs($stats['diff_last_month'])) ?> than last month
        </p>
      </div>
      <div class="stat-card">
        <p style="color:#868686;font-weight:550;">Donation This Month</p>
        <div style="display:flex;align-items:center;gap:12px;">
          <span class="stat-value"><?= format_currency($stats['donation_this_month']) ?></span>
          <small style="color:#555;font-size:14px;margin-top:12px;">Updated 30m ago</small>
        </div>
        <?php $color = $stats['percent_change_yesterday'] >= 0 ? '#317f43' : '#c0392b'; ?>
        <p style="margin-top:10px;font-weight:600;color:<?= $color ?>;">
            <?= ($stats['percent_change_yesterday'] >= 0 ? '+' : '') . abs($stats['percent_change_yesterday']) ?>% than yesterday
        </p>
        </div>
      <div class="stat-card">
        <p style="color:#868686;font-weight:550;">Donation This Week</p>
        <div style="display:flex;align-items:center;gap:12px;">
          <span class="stat-value"><?= format_currency($stats['donation_this_week']) ?></span>
          <small style="color:#555;font-size:14px;margin-top:12px;">Updated 5m ago</small>
        </div>
        <p style="margin-top:10px;font-weight:600;color:#317f43;">From <?= $stats['donors_this_week'] ?> donors (Mon–Sun)</p>
      </div>
      <div class="stat-card">
        <p style="color:#868686;font-weight:550;">Total Donors</p>
        <div style="display:flex;align-items:center;gap:12px;">
          <span class="stat-value"><?= $stats['total_donors'] ?></span>
          <small style="color:#555;font-size:14px;margin-top:12px;">Updated 10m ago</small>
        </div>
        <?php $color = $stats['percent_change_donors'] >= 0 ? '#317f43' : '#c0392b'; ?>
        <p style="margin-top:10px;font-weight:600;color:<?= $color ?>;">
            <?= ($stats['percent_change_donors'] >= 0 ? '+' : '') . abs($stats['percent_change_donors']) ?>% than last month
        </p>
      </div>
    </div>

    <div class="main-row">
      <div class="left-col">  

    <div class="section-header">
      <h3 style="font-size:20px; font-weight:700;">Donation History</h3>
      
    <div class="donation-controls"></div>
      <div id="searchBar" class="search-bar">
        <input type="text" id="searchInput" placeholder="Search..." oninput="applyFilters()"/> 
        <div class="search-actions">
          <div class="filter-wrapper">
            <i class="fas fa-filter"></i>
            <select id="filterColumn" onchange="applyFilters()"> 
              <option value="" disabled selected>All categories</option>
              <option value="0">Name</option>
              <option value="1">Contact Number</option>
              <option value="2">Amount</option>
              <option value="3">Expense</option>
              <option value="4">Date</option>
            </select>
          </div>
          <div class="filter-wrapper">
            <i class="fas fa-sort"></i>
            <select id="sortFilter" class="filter-select" onchange="applyFilters()"> 
              <option value="">Sort by</option>
              <option value="asc">Ascending</option>
              <option value="desc">Descending</option>
            </select>
          </div>
          <button class="find" onclick="applyFilters()">
            <i class="fas fa-search"></i>
          </button>
        </div>
      </div>
    </div>

  <div class="table-wrapper">
    <table id="donationTable">
      <thead>
        <tr>
          <th>Name</th>
          <th>Contact Number</th>
          <th>Amount</th>
          <th>Expense</th>
          <th>Date</th>
        </tr>
      </thead>
        <tbody>
        <?php 
        // Check if $history is not empty before iterating
        if (!empty($history)):
            foreach ($history as $row): 
        ?>
            <tr>
                <td><?= htmlspecialchars($row['donor_name']) ?></td>
                <td><?= htmlspecialchars($row['contact_number']) ?></td>
                <td><?= format_currency($row['amount']) ?></td>
                <td><?= htmlspecialchars($row['expenses']) ?></td> 
                <td><?= htmlspecialchars($row['donation_date']) ?></td>
            </tr>
        <?php 
            endforeach; 
        else:
        ?>
            <tr>
                <td colspan="5" style="text-align: center; color: #777;">No donation records found.</td>
            </tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="right-col">
    <div class="chart-header">
        <h3>Donation Trend</h3>
        <div class="chart-nav">
            <button id="prevMonthBtn" onclick="navigateMonth(-1)"><i class="fas fa-chevron-left"></i> Prev</button>
            <span id="currentMonthName">Loading...</span>
            <button id="nextMonthBtn" onclick="navigateMonth(1)">Next <i class="fas fa-chevron-right"></i></button>
        </div>
    </div>
    <div class="chart-box">
      <canvas id="donationChart"></canvas>
    </div>
    <h3 style="font-size:18px;font-weight:600;margin-bottom:15px;">Top Donors</h3>
    <a href="donation_reports.php" class="navbar-action-btn" title="View Donation Management Reports">
      <i class="fa-solid fa-chart-line"></i>
      <span>Reports</span>
    </a>
    <div class="top-donor">
      <div class="leaderboard">
        <?php foreach ($top_donors as $index => $donor): ?>
            <div class="donor">
              <div class="donor-info">
                <img src="https://via.placeholder.com/50" alt="Donor <?= $index + 1 ?>">
                <div class="rank"><?= $index + 1 ?></div>
                <div class="donor-name"><?= htmlspecialchars($donor['donor_name']) ?></div>
              </div>
              <div class="donation">
                <span>Donated</span>
                <strong><?= format_currency($donor['total_donated']) ?></strong>
              </div>
            </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<script>
  // Transfer PHP data to JavaScript
  const DASHBOARD_DATA = <?= $json_data ?>;

  // Global state for chart navigation
  let availableMonths = DASHBOARD_DATA.available_months; 
  let currentMonthIndex = availableMonths.indexOf(DASHBOARD_DATA.initial_month);

  // Fallback if no months are available (empty database)
  if (currentMonthIndex === -1 && availableMonths.length > 0) {
      currentMonthIndex = availableMonths.length - 1; 
  } else if (availableMonths.length === 0) {
      currentMonthIndex = -1; 
  }


  // Helper function to format currency
  const formatCurrency = (amount) => `₱${parseFloat(amount).toLocaleString('en-US', {minimumFractionDigits: 0, maximumFractionDigits: 0})}`;

  // Helper function to convert 'YYYY-MM' to 'Month YYYY'
  function formatMonthYear(monthYear) {
      if (!monthYear) return "No Data";
      const [year, month] = monthYear.split('-').map(Number);
      const monthNames = ["January", "February", "March", "April", "May", "June",
          "July", "August", "September", "October", "November", "December"
      ];
      return monthNames[month - 1] + " " + year;
  }

  function initializeChart(chartData) {
    const chartCtx = document.getElementById('donationChart').getContext('2d');
    
    if (window.donationChartInstance) {
      window.donationChartInstance.destroy();
    }
    
    let chartTitle = 'No Donation Data';
    if (chartData && chartData.month_name) {
        chartTitle = `Donations in ${chartData.month_name}`;
    }

    window.donationChartInstance = new Chart(chartCtx, {
      type: 'line',
      data: {
        labels: chartData.labels, 
        datasets: [{
          label: chartTitle,
          data: chartData.data,
          borderColor: '#cd8c5f',
          backgroundColor: 'rgba(205,140,95,0.2)',
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              callback: v => '₱' + v.toLocaleString('en-US', {minimumFractionDigits: 0})
            }
          },
          x: {
            title: {
              display: true,
              text: 'Day of Month'
            }
          }
        },
        plugins: {
          legend: {
            display: false
          }
        }
      }
    });
  }

  function updateButtonStates() {
      document.getElementById('prevMonthBtn').disabled = currentMonthIndex <= 0;
      document.getElementById('nextMonthBtn').disabled = currentMonthIndex >= availableMonths.length - 1;
  }

  async function updateChart(monthYear) {
      
      if (availableMonths.length === 0) {
          updateButtonStates();
          initializeChart({labels: [], data: [], month_name: 'No Data'});
          return;
      }

      document.getElementById('prevMonthBtn').disabled = true;
      document.getElementById('nextMonthBtn').disabled = true;
      document.getElementById('currentMonthName').textContent = "Loading...";
      
      try {
          // Calling donation.php for AJAX
          const url = `donation.php?chart_month=${monthYear}`; 
          const response = await fetch(url);
          
          if (!response.ok) {
              const errorText = await response.text();
              console.error("AJAX Failed - HTTP Error Status:", response.status, "Raw Server Response:", errorText);
              document.getElementById('currentMonthName').textContent = "Error Loading Data (See Console)";
              initializeChart({labels: [], data: [], month_name: 'Error'});
              throw new Error(`Server responded with status ${response.status}. Check console for raw error.`);
          }

          const data = await response.json();
          
          if (data.error) {
              console.error("AJAX Failed - PHP Error:", data.error);
              document.getElementById('currentMonthName').textContent = "Error Loading Data (See Console)";
              initializeChart({labels: [], data: [], month_name: 'Error'});
              throw new Error(data.error);
          }
          
          initializeChart(data);
          document.getElementById('currentMonthName').textContent = formatMonthYear(data.month_year);

      } catch (error) {
          console.error("Error fetching chart data:", error);
          alert("A critical error occurred while fetching chart data. Please check the browser console for details.");
      } finally {
          updateButtonStates();
      }
  }

  function updateUI() {
      if (currentMonthIndex < 0 || currentMonthIndex >= availableMonths.length) {
          document.getElementById('currentMonthName').textContent = "No Data";
          updateButtonStates();
          return;
      }

      const monthYear = availableMonths[currentMonthIndex];
      updateChart(monthYear); 
  }

  function navigateMonth(direction) {
      const newIndex = currentMonthIndex + direction;
      if (newIndex >= 0 && newIndex < availableMonths.length) {
          currentMonthIndex = newIndex;
          updateUI(); 
      }
  }

  // Table filter and search logic
  function applyFilters() {
    const searchValue = document.getElementById("searchInput").value.toLowerCase();
    const filterColumn = document.getElementById("filterColumn").value;
    const sortOrder = document.getElementById("sortFilter").value;
    const table = document.getElementById("donationTable");
    const rows = Array.from(table.getElementsByTagName("tbody")[0].rows);

    // === SEARCH + FILTER ===
    rows.forEach(row => {
      let cells = row.getElementsByTagName("td");
      let match = false;
      
      // Check if this is the "No records" row and ignore it for filtering
      if (cells.length === 1 && cells[0].getAttribute('colspan') === '5') {
          row.style.display = ""; // Always show the "No records" row
          return;
      }

      if (filterColumn === "" || searchValue === "") {
        // Search across all columns OR if search is empty, just check visibility
        for (let cell of cells) {
          if (cell.innerText.toLowerCase().includes(searchValue)) {
            match = true;
            break;
          }
        }
      } else {
        // Search in specific column only
        if (cells[filterColumn].innerText.toLowerCase().includes(searchValue)) {
          match = true;
        }
      }

      row.style.display = match ? "" : "none";
    });

    // === SORT ===
    if (sortOrder !== "") {
      const visibleRows = rows.filter(r => r.style.display !== "none" && r.cells.length > 1); // Exclude "No records" row

      visibleRows.sort((a, b) => {
        let colIndex = filterColumn === "" ? 0 : parseInt(filterColumn); 
        
        let valA = a.cells[colIndex].innerText.trim();
        let valB = b.cells[colIndex].innerText.trim();

        // Handle ₱ amounts (remove ₱ and , then parse as number)
        if (valA.includes("₱") || valB.includes("₱")) {
          valA = parseFloat(valA.replace(/[₱,]/g, ""));
          valB = parseFloat(valB.replace(/[₱,]/g, ""));
        }
        // Handle dates (YYYY-MM-DD)
        else if (/^\d{4}-\d{2}-\d{2}$/.test(valA) && /^\d{4}-\d{2}-\d{2}$/.test(valB)) {
          valA = new Date(valA);
          valB = new Date(valB);
        }
        // Otherwise compare as text
        else {
          valA = valA.toLowerCase();
          valB = valB.toLowerCase();
        }

        // Compare based on direction
        if (valA < valB) return sortOrder === "asc" ? -1 : 1;
        if (valA > valB) return sortOrder === "asc" ? 1 : -1;
        return 0;
      });

      // Reorder tbody rows
      const tbody = table.getElementsByTagName("tbody")[0];
      visibleRows.forEach(row => tbody.appendChild(row));
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
      // Apply filters and sorting on initial load (optional, but good practice)
      applyFilters(); 
      updateUI(); 
  });
</script>
</body>
</html>