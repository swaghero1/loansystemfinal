<?php
// kpi_report.php - Printable KPI Report in Table Form (Graphs replaced by tables)
session_start();
require_once "db_connect.php";

// Auth check (admin only)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Helper functions
function e($s){ return htmlspecialchars($s ?? '', ENT_QUOTES); }
function getCount($conn, $query) {
    $res = $conn->query($query);
    $row = $res->fetch_assoc();
    return (int)($row['total'] ?? 0);
}
function percentChange($curr, $prev) {
    if ($prev == 0) return $curr > 0 ? 100 : 0;
    return round((($curr - $prev) / $prev) * 100);
}

// --- Fetch KPIs ---
$currMonth = date('Y-m');
$prevMonth = date('Y-m', strtotime('-1 month'));

$kpis['total_users'] = getCount($conn, "SELECT COUNT(*) AS total FROM users");
$kpis['total_users_prev'] = getCount($conn, "SELECT COUNT(*) AS total FROM users WHERE DATE_FORMAT(created_at, '%Y-%m') = '$prevMonth'");

$kpis['total_loans'] = getCount($conn, "SELECT COUNT(*) AS total FROM loan");
$kpis['total_loans_curr'] = getCount($conn, "SELECT COUNT(*) AS total FROM loan WHERE DATE_FORMAT(date_applied, '%Y-%m') = '$currMonth'");
$kpis['total_loans_prev'] = getCount($conn, "SELECT COUNT(*) AS total FROM loan WHERE DATE_FORMAT(date_applied, '%Y-%m') = '$prevMonth'");

$kpis['approved_loans'] = getCount($conn, "SELECT COUNT(*) AS total FROM loan WHERE status='approved'");
$kpis['approved_loans_curr'] = getCount($conn, "SELECT COUNT(*) AS total FROM loan WHERE status='approved' AND DATE_FORMAT(start_date, '%Y-%m') = '$currMonth'");
$kpis['approved_loans_prev'] = getCount($conn, "SELECT COUNT(*) AS total FROM loan WHERE status='approved' AND DATE_FORMAT(start_date, '%Y-%m') = '$prevMonth'");

$kpis['paid_payments'] = getCount($conn, "SELECT COUNT(*) AS total FROM payments WHERE status='paid'");
$kpis['paid_payments_curr'] = getCount($conn, "SELECT COUNT(*) AS total FROM payments WHERE status='paid' AND DATE_FORMAT(month, '%Y-%m') = '$currMonth'");
$kpis['paid_payments_prev'] = getCount($conn, "SELECT COUNT(*) AS total FROM payments WHERE status='paid' AND DATE_FORMAT(month, '%Y-%m') = '$prevMonth'");

// --- Fetch data for tables ---
// Loan Types
$loanQuery = $conn->query("SELECT kindofloan, COUNT(*) AS total FROM loan GROUP BY kindofloan");
$loanTypes = [];
$loanCounts = [];
while ($row = $loanQuery->fetch_assoc()) {
    $loanTypes[] = $row['kindofloan'];
    $loanCounts[] = $row['total'];
}

// User Age Distribution
$ageQuery = $conn->query("
    SELECT 
        CASE 
            WHEN TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) BETWEEN 18 AND 25 THEN '18-25'
            WHEN TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) BETWEEN 26 AND 35 THEN '26-35'
            WHEN TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) BETWEEN 36 AND 45 THEN '36-45'
            WHEN TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) BETWEEN 46 AND 60 THEN '46-60'
            ELSE '60+' 
        END AS age_group,
        COUNT(*) AS total
    FROM users
    GROUP BY age_group
");
$ageGroups = [];
$ageCounts = [];
while ($row = $ageQuery->fetch_assoc()) {
    $ageGroups[] = $row['age_group'];
    $ageCounts[] = $row['total'];
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>KPI Report | Hawak Kamay</title>
<style>
body { font-family: Poppins, sans-serif; background:#fff; color:#111; margin:0; padding:20px; }
h2, h3 { text-align:center; color:#4b0082; margin-bottom:20px; }
table { width:100%; border-collapse: collapse; margin-bottom:30px; }
th, td { border: 1px solid #333; padding:10px; text-align:center; }
th { background:#f0f0f0; font-size:1.1em; }
td { font-size:1em; }
button#printBtn { background:#3b82f6; color:white; padding:10px 20px; border:none; border-radius:6px; cursor:pointer; display:block; margin:20px auto; }
@media print {
    button#printBtn { display:none; }
}
</style>
</head>
<body>

<h2>Hawak Kamay - KPI Report</h2>

<!-- KPI Table -->
<table>
    <thead>
        <tr>
            <th>Symbol</th>
            <th>KPI</th>
            <th>Value</th>
            <th>% Change</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>👥</td>
            <td>Total Users</td>
            <td><?= number_format($kpis['total_users']) ?></td>
            <td><?= percentChange($kpis['total_users'], $kpis['total_users_prev']) ?>%</td>
        </tr>
        <tr>
            <td>💰</td>
            <td>Total Loans</td>
            <td><?= number_format($kpis['total_loans']) ?></td>
            <td><?= percentChange($kpis['total_loans_curr'], $kpis['total_loans_prev']) ?>%</td>
        </tr>
        <tr>
            <td>✅</td>
            <td>Approved Loans</td>
            <td><?= number_format($kpis['approved_loans']) ?></td>
            <td><?= percentChange($kpis['approved_loans_curr'], $kpis['approved_loans_prev']) ?>%</td>
        </tr>
        <tr>
            <td>💵</td>
            <td>Paid Payments</td>
            <td><?= number_format($kpis['paid_payments']) ?></td>
            <td><?= percentChange($kpis['paid_payments_curr'], $kpis['paid_payments_prev']) ?>%</td>
        </tr>
    </tbody>
</table>

<!-- Loan Types Table -->
<h3>Loan Types</h3>
<table>
    <thead>
        <tr>
            <th>Loan Type</th>
            <th>Count</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($loanTypes as $i => $type): ?>
        <tr>
            <td><?= e($type) ?></td>
            <td><?= (int)$loanCounts[$i] ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- User Age Distribution Table -->
<h3>User Age Distribution</h3>
<table>
    <thead>
        <tr>
            <th>Age Group</th>
            <th>Count</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($ageGroups as $i => $group): ?>
        <tr>
            <td><?= e($group) ?></td>
            <td><?= (int)$ageCounts[$i] ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<button id="printBtn" onclick="window.print()">Print Report</button>

</body>
</html>
