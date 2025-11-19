<?php
// admin_dashboard.php - final combined admin page (single file, inline CSS)
// Requirements: db_connect.php must create $conn (mysqli). Tables: users, loan, payments.

session_start();
require_once "db_connect.php";



// --- Most Popular Loan Types ---
$loanQuery = $conn->query("SELECT kindofloan, COUNT(*) AS total FROM loan GROUP BY kindofloan");
$loanTypes = [];
$loanCounts = [];
while ($row = $loanQuery->fetch_assoc()) {
    $loanTypes[] = $row['kindofloan'];
    $loanCounts[] = $row['total'];
}

// --- User Age Distribution ---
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

// Auth
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

function e($s){ return htmlspecialchars($s ?? '', ENT_QUOTES); }

// --------------------
// AJAX: update payment status (mark paid / not paid)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_payment') {
    $payment_id = isset($_POST['payment_id']) ? (int)$_POST['payment_id'] : 0;
    $status_in = isset($_POST['status']) && strtolower($_POST['status']) === 'paid' ? 'paid' : 'not paid';
    if ($payment_id > 0) {
        $stmt = $conn->prepare("UPDATE payments SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status_in, $payment_id);
        $ok = $stmt->execute();
        $stmt->close();
        echo $ok ? 'success' : 'error';
    } else {
        echo 'error';
    }
    exit;
}

// --------------------
// Approve loan: mark approved, set start_date and end_date, generate payments if missing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_loan_id'])) {
    $loan_id = (int)$_POST['approve_loan_id'];

    // Set approved and start/end dates
    $stmt = $conn->prepare("UPDATE loan SET status='approved', start_date = CURDATE(), end_date = DATE_ADD(CURDATE(), INTERVAL months_to_pay MONTH) WHERE id = ?");
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
    $stmt->close();

    // Get months_to_pay and start_date
    $stmt2 = $conn->prepare("SELECT months_to_pay, start_date FROM loan WHERE id = ?");
    $stmt2->bind_param("i", $loan_id);
    $stmt2->execute();
    $loanInfo = $stmt2->get_result()->fetch_assoc();
    $stmt2->close();

    $months = (int)($loanInfo['months_to_pay'] ?? 12);
    $start_date = $loanInfo['start_date'] ?: date('Y-m-01');

    // Insert months if not exist
    for ($i = 1; $i <= $months; $i++) {
        $month_date = date('Y-m-01', strtotime("+".($i-1)." months", strtotime($start_date)));
        $chk = $conn->prepare("SELECT id FROM payments WHERE loan_id = ? AND month = ? LIMIT 1");
        $chk->bind_param("is", $loan_id, $month_date);
        $chk->execute();
        $res = $chk->get_result();
        if ($res->num_rows == 0) {
            $ins = $conn->prepare("INSERT INTO payments (loan_id, month, status) VALUES (?, ?, 'not paid')");
            $ins->bind_param("is", $loan_id, $month_date);
            $ins->execute();
            $ins->close();
        }
        $chk->close();
    }

    // redirect to avoid repost
    header("Location: admin_dashboard.php");
    exit;
}

// --------------------
// Reject loan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_loan_id'])) {
    $loan_id = (int)$_POST['reject_loan_id'];
    $reason = trim($_POST['rejection_reason'] ?? 'No reason provided');
    $stmt = $conn->prepare("UPDATE loan SET status='rejected', rejection_reason = ? WHERE id = ?");
    $stmt->bind_param("si", $reason, $loan_id);
    $stmt->execute();
    $stmt->close();
    header("Location: admin_dashboard.php");
    exit;
}

// --------------------
// GET fragment: view application (returns HTML fragment)
if (isset($_GET['view_application']) && isset($_GET['id'])) {
    $loan_id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT l.*, u.name AS user_name, u.email AS user_email, u.birthdate AS user_birthdate, u.profile_photo AS user_photo FROM loan l JOIN users u ON l.user_id = u.id WHERE l.id = ? LIMIT 1");
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
    $loan = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$loan) {
        echo "<p>Loan not found.</p>";
        exit;
    }

    // display fragment
    ?>
    <div style="font-family:Poppins, sans-serif; color:#111;">
      <h2 style="margin-top:0; color:#4b0082;">Application — <?= e($loan['user_name']) ?></h2>
      <div style="display:flex;gap:14px;align-items:center;">
        <?php if (!empty($loan['user_photo']) && (file_exists(__DIR__ . '/' . $loan['user_photo']) || file_exists(__DIR__ . '/uploads/' . $loan['user_photo']))): 
              $src = file_exists(__DIR__ . '/' . $loan['user_photo']) ? $loan['user_photo'] : 'uploads/'.$loan['user_photo'];
        ?>
          <img src="<?= e($src) ?>" alt="Profile" style="width:90px;height:90px;border-radius:50%;object-fit:cover;">
        <?php endif; ?>
        <div>
          <p><strong>Email:</strong> <?= e($loan['user_email']) ?></p>
          <p><strong>Birthdate:</strong> <?= e($loan['user_birthdate']) ?></p>
        </div>
      </div>

      <hr>

      <p><strong>Loan Type:</strong> <?= e($loan['kindofloan']) ?></p>
      <p><strong>Amount:</strong> ₱<?= number_format($loan['loan_amount'],2) ?></p>
      <p><strong>Months to Pay:</strong> <?= e($loan['months_to_pay']) ?></p>
      <p><strong>Monthly Payment:</strong> ₱<?= number_format($loan['monthly_payment'] ?? 0, 2) ?></p>
      <p><strong>Date Applied:</strong> <?= e($loan['date_applied']) ?></p>
      <p><strong>Status:</strong> <?= e(ucfirst($loan['status'])) ?></p>
      <?php if (!empty($loan['rejection_reason'])): ?>
        <p><strong>Rejection Reason:</strong> <?= e($loan['rejection_reason']) ?></p>
      <?php endif; ?>

      <hr>

      <h3>Uploaded Documents</h3>
      <div style="display:flex;flex-wrap:wrap;gap:12px;">
        <?php
        $docs = [
            'Valid ID' => $loan['valid_id'] ?? '',
            'ID with Address' => $loan['id_with_address'] ?? '',
            'Certificate of Employment' => $loan['certificate_of_employment'] ?? ''
        ];
        foreach ($docs as $label => $path):
            $exists = !empty($path) && (file_exists(__DIR__ . '/' . $path) || file_exists(__DIR__ . '/uploads/' . $path));
            if ($exists) {
                $src = file_exists(__DIR__ . '/' . $path) ? $path : 'uploads/' . $path;
            } else $src = '';
        ?>
            <div style="width:48%; background:#f9f9ff; padding:10px; border-radius:8px; text-align:center;">
              <strong><?= e($label) ?></strong><br>
              <?php if ($exists): ?>
                <img src="<?= e($src) ?>" alt="<?= e($label) ?>" style="max-width:140px;border-radius:8px;cursor:pointer;border:2px solid #ddd;margin-top:8px;" onclick="openImageModal('<?= e($src) ?>')"><br>
                <button style="margin-top:6px;padding:6px 10px;border-radius:6px;border:none;background:#3b82f6;color:white;cursor:pointer;" onclick="openImageModal('<?= e($src) ?>')">View</button>
              <?php else: ?>
                <p style="color:gray;margin-top:10px;">No file uploaded</p>
              <?php endif; ?>
            </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php
    exit;
}

// --------------------
// GET fragment: view status (payments) (returns HTML fragment)
if (isset($_GET['view_status']) && isset($_GET['id'])) {
    $loan_id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT l.*, u.name AS user_name FROM loan l JOIN users u ON l.user_id = u.id WHERE l.id = ? LIMIT 1");
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
    $loan = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$loan) {
        echo "<p>Loan not found.</p>";
        exit;
    }

    $stmt2 = $conn->prepare("SELECT id, month, status FROM payments WHERE loan_id = ? ORDER BY month ASC");
    $stmt2->bind_param("i", $loan_id);
    $stmt2->execute();
    $payments = $stmt2->get_result();
    $stmt2->close();

    ?>
    <div style="font-family:Poppins, sans-serif; color:#111;">
      <h2 style="margin-top:0; color:#4b0082;"><?= e($loan['user_name']) ?> — <?= e($loan['kindofloan']) ?> (₱<?= number_format($loan['loan_amount'],2) ?>)</h2>
      <p><strong>Monthly Payments (₱<?= number_format($loan['monthly_payment'],2) ?> each):</strong></p>
      <div style="margin-top:10px;">
        <?php while ($p = $payments->fetch_assoc()):
            $displayMonth = date("M Y", strtotime($p['month']));
            $amount = number_format($loan['monthly_payment'],2);
            $paid = ($p['status'] === 'paid');
        ?>
          <div id="payment_row_<?= (int)$p['id'] ?>" style="display:flex;align-items:center;justify-content:space-between;padding:8px;border-radius:8px;margin-bottom:6px;background:#f7f7fb;">
            <div style="<?= $paid ? 'color:gray;opacity:0.85;font-weight:700;' : 'font-weight:600;' ?>">
                <?= e($displayMonth) ?> — ₱<?= $amount ?> — <?= strtoupper(e($p['status'])) ?>
            </div>
            <div class="payment-actions">
              <?php if ($paid): ?>
                <button disabled style="background:#9ca3af;color:white;padding:6px 10px;border-radius:6px;border:none;">Paid</button>
                <button onclick="togglePayment(<?= (int)$p['id'] ?>,'not paid')" style="background:#ef4444;color:white;padding:6px 10px;border-radius:6px;border:none;margin-left:6px;">Mark Not Paid</button>
              <?php else: ?>
                <button onclick="togglePayment(<?= (int)$p['id'] ?>,'paid')" style="background:#22c55e;color:white;padding:6px 10px;border-radius:6px;border:none;">Mark Paid</button>
              <?php endif; ?>
            </div>
          </div>
        <?php endwhile; ?>
      </div>
    </div>
    <?php
    exit;
}  

// LOGOUT
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// --------------------
// Fetch loan lists for main page
$statuses = ['pending','approved','rejected'];
$loans = [];
foreach ($statuses as $s) {
    $stmt = $conn->prepare("SELECT * FROM loan WHERE status = ? ORDER BY date_applied DESC");
    $stmt->bind_param("s", $s);
    $stmt->execute();
    $loans[$s] = $stmt->get_result();
    $stmt->close();
} 


/// --------------------
// KPI Stats with % change
$kpis = [];

function getCount($conn, $query) {
    $res = $conn->query($query);
    $row = $res->fetch_assoc();
    return (int)($row['total'] ?? 0);
}

// current month (this month)
$currMonth = date('Y-m');
$prevMonth = date('Y-m', strtotime('-1 month'));

// total users
$kpis['total_users'] = getCount($conn, "SELECT COUNT(*) AS total FROM users");
$kpis['total_users_prev'] = getCount($conn, "SELECT COUNT(*) AS total FROM users WHERE DATE_FORMAT(created_at, '%Y-%m') = '$prevMonth'");

// total loans
$kpis['total_loans'] = getCount($conn, "SELECT COUNT(*) AS total FROM loan");
$kpis['total_loans_curr'] = getCount($conn, "SELECT COUNT(*) AS total FROM loan WHERE DATE_FORMAT(date_applied, '%Y-%m') = '$currMonth'");
$kpis['total_loans_prev'] = getCount($conn, "SELECT COUNT(*) AS total FROM loan WHERE DATE_FORMAT(date_applied, '%Y-%m') = '$prevMonth'");

// approved loans
$kpis['approved_loans'] = getCount($conn, "SELECT COUNT(*) AS total FROM loan WHERE status='approved'");
$kpis['approved_loans_curr'] = getCount($conn, "SELECT COUNT(*) AS total FROM loan WHERE status='approved' AND DATE_FORMAT(start_date, '%Y-%m') = '$currMonth'");
$kpis['approved_loans_prev'] = getCount($conn, "SELECT COUNT(*) AS total FROM loan WHERE status='approved' AND DATE_FORMAT(start_date, '%Y-%m') = '$prevMonth'");

// paid payments
$kpis['paid_payments'] = getCount($conn, "SELECT COUNT(*) AS total FROM payments WHERE status='paid'");
$kpis['paid_payments_curr'] = getCount($conn, "SELECT COUNT(*) AS total FROM payments WHERE status='paid' AND DATE_FORMAT(month, '%Y-%m') = '$currMonth'");
$kpis['paid_payments_prev'] = getCount($conn, "SELECT COUNT(*) AS total FROM payments WHERE status='paid' AND DATE_FORMAT(month, '%Y-%m') = '$prevMonth'");

// helper function for % difference
function percentChange($curr, $prev) {
    if ($prev == 0) return $curr > 0 ? 100 : 0;
    return round((($curr - $prev) / $prev) * 100);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">  
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<title>Admin Dashboard | Hawak Kamay</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
/* Inline CSS kept intentionally consistent with your UI */
body { margin:0; font-family:Poppins, sans-serif; background: linear-gradient(135deg,#0f001f,#2b0057); color:white; }
header{background:#000;padding:20px 40px;display:flex;justify-content:space-between;align-items:center;}
.logout-btn{background:#8b5cf6;border:none;color:white;padding:10px 20px;border-radius:30px;font-weight:bold;cursor:pointer;}
.container{padding:20px;}
.section{margin-bottom:40px;}
h2{margin-bottom:10px;}
.loan-card{background:rgba(255,255,255,0.05);padding:15px;margin-bottom:10px;border-radius:15px;}
button{cursor:pointer;border-radius:6px;border:none;padding:6px 12px;margin-right:5px;}
.btn-approve{background:#22c55e;color:white;}
.btn-reject{background:#ef4444;color:white;}
.btn-check{background:#3b82f6;color:white;}
.payment-btn{padding:5px 10px;border-radius:5px;color:white;margin-left:6px;}
.payment-paid{background:#22c55e;}
.payment-unpaid{background:#ef4444;}
.preview{max-width:140px;border-radius:8px;cursor:pointer;border:2px solid #ddd;margin-top:8px;}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);justify-content:center;align-items:center;z-index:1000}
.modal .modal-content{background:white;color:black;padding:20px;border-radius:10px;max-width:900px;width:92%;max-height:90%;overflow:auto;position:relative}
.modal .close{position:absolute;right:12px;top:8px;cursor:pointer;font-weight:bold;background:none;border:none;font-size:18px;padding:8px;border-radius:6px;}
.img-preview{max-width:100%;border-radius:8px;}  

.kpi-section {
  display: flex;
  justify-content: space-between;
  align-items: stretch;
  flex-wrap: wrap;
  gap: 20px;
  margin: 20px 0;
}

.kpi-card {
  flex: 1 1 calc(25% - 20px);
  background:rgba(0,0,0,0.7);
  border-radius: 12px;
  padding: 25px 20px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.05);
  text-align: center;
  transition: all 0.25s ease;
}

.kpi-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.kpi-card h3 {
  font-size: 2em;
  font-weight: 700;
  color: #ffffffff;
  margin-bottom: 6px;
}

.kpi-card p {
  color: #6b7280;
  font-size: 1em;
  margin: 0;
}

.kpi-change { display: none; }


.kpi-change.up {
  background: rgba(34,197,94,0.15);
  color: #16a34a;
}

.kpi-change.down {
  background: rgba(239,68,68,0.15);
  color: #dc2626;
}

/* Responsive layout */
@media (max-width: 1024px) {
  .kpi-card { flex: 1 1 calc(50% - 20px); }
}

@media (max-width: 600px) {
  .kpi-card { flex: 1 1 100%; }
}

.charts-row {
  display: flex;
  justify-content: space-around;
  flex-wrap: wrap;
  gap: 20px;
  margin-top: 30px;
}

.chart-container {
  flex: 1 1 45%;
  max-width: 500px;
  background:rgba(0,0,0,0.7);
  padding: 20px;
  border-radius: 15px;
  
}

.chart-container h3 {
  text-align: center;
  margin-bottom: 15px;
  font-weight: 600;
  color: #ffffffff;
}  


</style>
</head>
<body>
<header>
  <h1>Hawak Kamay - Admin</h1>
  <form method="post"><button class="logout-btn" name="logout">Logout</button></form>
</header>  



 

<div class="charts-row">
  <div class="chart-container">
    <h3>Most Popular Loan Types</h3>
    <canvas id="loanChart"></canvas>
  </div>
  <div class="chart-container">
    <h3>User Age Distribution</h3>
    <canvas id="ageChart"></canvas>
  </div>
</div>

<div class="kpi-section">
  <div class="kpi-card">
    <h3><?= number_format($kpis['total_users']) ?></h3>
    <p>Total Users</p>
    <span class="kpi-change <?= percentChange($kpis['total_users'], $kpis['total_users_prev']) >= 0 ? 'up' : 'down' ?>">
      <?= percentChange($kpis['total_users'], $kpis['total_users_prev']) ?>%
    </span>
  </div>
  <div class="kpi-card">
    <h3><?= number_format($kpis['total_loans']) ?></h3>
    <p>Total Loans</p>
    <span class="kpi-change <?= percentChange($kpis['total_loans_curr'], $kpis['total_loans_prev']) >= 0 ? 'up' : 'down' ?>">
      <?= percentChange($kpis['total_loans_curr'], $kpis['total_loans_prev']) ?>%
    </span>
  </div>
  <div class="kpi-card">
    <h3><?= number_format($kpis['approved_loans']) ?></h3>
    <p>Approved Loans</p>
    <span class="kpi-change <?= percentChange($kpis['approved_loans_curr'], $kpis['approved_loans_prev']) >= 0 ? 'up' : 'down' ?>">
      <?= percentChange($kpis['approved_loans_curr'], $kpis['approved_loans_prev']) ?>%
    </span>
  </div>
  <div class="kpi-card">
    <h3><?= number_format($kpis['paid_payments']) ?></h3>
    <p>Paid Payments</p>
    <span class="kpi-change <?= percentChange($kpis['paid_payments_curr'], $kpis['paid_payments_prev']) >= 0 ? 'up' : 'down' ?>">
      <?= percentChange($kpis['paid_payments_curr'], $kpis['paid_payments_prev']) ?>%
    </span>
  </div>
</div>  



<div style="text-align:center; margin-bottom:30px;">
    <button onclick="printKPIReport()" style="padding:10px 20px; font-size:16px; border:none; border-radius:6px; background:#4b0082; color:white; cursor:pointer;">
        🖨️ Print KPIs
    </button>
</div>


<div class="container">
  <!-- Pending -->
  <div class="section">
    <h2>Pending Loans</h2>
    <?php if ($loans['pending']->num_rows === 0): ?>
      <p>No pending loans.</p>
    <?php else: while ($loan = $loans['pending']->fetch_assoc()): ?>
      <div class="loan-card">
        <p><strong><?= e($loan['kindofloan']) ?></strong> — ₱<?= number_format($loan['loan_amount'],2) ?></p>
        <div style="margin-top:8px;">
          <form method="post" style="display:inline;">
            <input type="hidden" name="approve_loan_id" value="<?= (int)$loan['id'] ?>">
            <button type="submit" class="btn-approve">Approve</button>
          </form>
          <form method="post" style="display:inline;">
            <input type="hidden" name="reject_loan_id" value="<?= (int)$loan['id'] ?>">
            <input type="text" name="rejection_reason" placeholder="Reason" required style="padding:6px;border-radius:6px;border:1px solid #ccc;">
            <button type="submit" class="btn-reject">Reject</button>
          </form>
          <button class="btn-check" onclick="openViewApplication(<?= (int)$loan['id'] ?>)">View Application</button>
        </div>
      </div>
    <?php endwhile; endif; ?>
  </div>

  <!-- Approved -->
  <div class="section">
    <h2>Approved Loans</h2>
    <?php if ($loans['approved']->num_rows === 0): ?>
      <p>No approved loans.</p>
    <?php else: while ($loan = $loans['approved']->fetch_assoc()):
        // fetch borrower name
        $stmtU = $conn->prepare("SELECT name FROM users WHERE id = ? LIMIT 1");
        $stmtU->bind_param("i", $loan['user_id']);
        $stmtU->execute();
        $userRow = $stmtU->get_result()->fetch_assoc();
        $stmtU->close();
    ?>
      <div class="loan-card">
        <p><strong><?= e($loan['kindofloan']) ?></strong> — ₱<?= number_format($loan['loan_amount'],2) ?></p>
        <p><strong>Loaner:</strong> <?= e($userRow['name'] ?? 'Unknown') ?></p>
        <div style="margin-top:8px;">
          <button class="btn-check" onclick="openViewStatus(<?= (int)$loan['id'] ?>)">View Status</button>
        </div>
      </div>
    <?php endwhile; endif; ?>
  </div>

  <!-- Rejected -->
  <div class="section">
    <h2>Rejected Loans</h2>
    <?php if ($loans['rejected']->num_rows === 0): ?>
      <p>No rejected loans.</p>
    <?php else: while ($loan = $loans['rejected']->fetch_assoc()): ?>
      <div class="loan-card">
        <p><strong><?= e($loan['kindofloan']) ?></strong> — ₱<?= number_format($loan['loan_amount'],2) ?></p>
        <p><strong>Reason:</strong> <?= e($loan['rejection_reason']) ?></p>
      </div>
    <?php endwhile; endif; ?>
  </div>
</div>

<!-- App modal (re-used for application or status fragments) -->
<div id="appModal" class="modal">
  <div class="modal-content">
    <button class="close" onclick="closeAppModal()">×</button>
    <div id="appModalContent">Loading...</div>
  </div>
</div>

<!-- Image modal -->
<div id="imgModal" class="modal" onclick="closeImgModal()">
  <div class="modal-content" onclick="event.stopPropagation()">
    <button class="close" onclick="closeImgModal()">×</button>
    <div style="text-align:center;"><img id="imgModalImg" src="" alt="Preview" class="img-preview"></div>
  </div>
</div>

<script>
// View application (pending)
function openViewApplication(id) {
    const cont = document.getElementById('appModalContent');
    document.getElementById('appModal').style.display = 'flex';
    cont.innerHTML = 'Loading...';
    fetch('admin_dashboard.php?view_application=1&id=' + encodeURIComponent(id))
      .then(r => r.text())
      .then(html => cont.innerHTML = html)
      .catch(e => cont.innerHTML = '<p>Failed to load application details.</p>');
}
function closeAppModal(){ document.getElementById('appModal').style.display = 'none'; }

// View status (approved)
function openViewStatus(id) {
    const cont = document.getElementById('appModalContent');
    document.getElementById('appModal').style.display = 'flex';
    cont.innerHTML = 'Loading payments...';
    fetch('admin_dashboard.php?view_status=1&id=' + encodeURIComponent(id))
      .then(r => r.text())
      .then(html => cont.innerHTML = html)
      .catch(e => cont.innerHTML = '<p>Failed to load status.</p>');
}

// Image preview
function openImageModal(src) {
    document.getElementById('imgModalImg').src = src;
    document.getElementById('imgModal').style.display = 'flex';
}
function closeImgModal(){ document.getElementById('imgModal').style.display = 'none'; }

// Toggle payment via AJAX
function togglePayment(paymentId, status) {
    const row = document.getElementById('payment_row_' + paymentId);
    if (row) row.style.opacity = '0.6';
    const data = new URLSearchParams();
    data.append('action','update_payment');
    data.append('payment_id', paymentId);
    data.append('status', status);

    fetch('admin_dashboard.php', {
        method:'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: data.toString()
    }).then(r => r.text()).then(txt => {
        if (txt.trim() === 'success') {
            // update UI in-place
            if (row) {
                const labelDiv = row.querySelector('div');
                const actions = row.querySelector('.payment-actions');
                if (status === 'paid') {
                    if (labelDiv) { labelDiv.style.color = 'gray'; labelDiv.style.opacity = '0.85'; }
                    if (actions) actions.innerHTML = '<button disabled style="background:#9ca3af;color:white;padding:6px 10px;border-radius:6px;border:none;">Paid</button> <button onclick="togglePayment(' + paymentId + ',\'not paid\')" style="background:#ef4444;color:white;padding:6px 10px;border-radius:6px;border:none;margin-left:6px;">Mark Not Paid</button>';
                } else {
                    if (labelDiv) { labelDiv.style.color = ''; labelDiv.style.opacity = ''; }
                    if (actions) actions.innerHTML = '<button onclick="togglePayment(' + paymentId + ',\'paid\')" style="background:#22c55e;color:white;padding:6px 10px;border-radius:6px;border:none;">Mark Paid</button>';
                }
                row.style.opacity = '1';
            }
        } else {
            alert('Error updating payment. Refresh and try again.');
            if (row) row.style.opacity = '1';
        }
    }).catch(e=>{
        alert('Network error. Try again.');
        if (row) row.style.opacity = '1';
    });
}  


document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".kpi-card h3").forEach(el => {
    const target = +el.textContent.replace(/,/g, '');
    el.textContent = "0";
    let count = 0;
    const step = target / 40;
    const interval = setInterval(() => {
      count += step;
      if (count >= target) {
        el.textContent = target.toLocaleString();
        clearInterval(interval);
      } else {
        el.textContent = Math.floor(count).toLocaleString();
      }
    }, 25);
  });
});

const loanData = {
  labels: <?= json_encode($loanTypes) ?>,
  datasets: [{
    label: "Loan Types",
    data: <?= json_encode($loanCounts) ?>,
    backgroundColor: ["#4e73df", "#1cc88a", "#36b9cc", "#f6c23e", "#e74a3b"]
  }]
};

const ageData = {
  labels: <?= json_encode($ageGroups) ?>,
  datasets: [{
    label: "User Age Groups",
    data: <?= json_encode($ageCounts) ?>,
    backgroundColor: ["#ff6384", "#36a2eb", "#ffce56", "#4bc0c0", "#9966ff"]
  }]
};

new Chart(document.getElementById("loanChart"), {
  type: "pie",
  data: loanData
});

new Chart(document.getElementById("ageChart"), {
  type: "pie",
  data: ageData
});  

function printKPIReport() {
    // Open the printable KPI report in a new window
    const reportWindow = window.open('kpi_report.php', '_blank');
    
    // Wait for the new window to load, then trigger print
    reportWindow.onload = function() {
        reportWindow.focus();
        reportWindow.print();
    };
}



</script>
</body>
</html>
