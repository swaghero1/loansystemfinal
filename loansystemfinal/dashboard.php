<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Approve loan
if (isset($_POST['approve'])) {
    $loan_id = (int)$_POST['loan_id'];
    $stmt = $conn->prepare("UPDATE loan SET status='approved' WHERE id=?");
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
}

// Reject loan
if (isset($_POST['reject'])) {
    $loan_id = (int)$_POST['loan_id'];
    $reason = trim($_POST['rejection_reason'] ?? 'No reason provided');
    $stmt = $conn->prepare("UPDATE loan SET status='rejected', rejection_reason=? WHERE id=?");
    $stmt->bind_param("si", $reason, $loan_id);
    $stmt->execute();
}

// Fetch loans
$loansQuery = $conn->query("SELECT l.*, u.name, u.email FROM loan l JOIN users u ON l.user_id = u.id ORDER BY l.date_applied DESC");
$loans = $loansQuery->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard | Hawak Kamay</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
body{margin:0;font-family:Poppins,sans-serif;background:#f8f4ff;color:#000}
header{background:#000;color:white;padding:20px 40px;display:flex;justify-content:space-between;align-items:center}
.logout-btn{background:#8b5cf6;border:none;color:white;padding:10px 20px;border-radius:30px;font-weight:bold;cursor:pointer}
.container{padding:20px;max-width:1200px;margin:20px auto}
.section{background:white;padding:20px;margin-bottom:20px;border-radius:10px;box-shadow:0 4px 10px rgba(0,0,0,0.1)}
h2{margin-top:0}
.loan-card{padding:15px;border:1px solid #ddd;margin-bottom:10px;border-radius:8px;background:#fafafa;display:flex;justify-content:space-between;align-items:center}
button{padding:8px 12px;background:#6c3ac1;color:white;border:none;border-radius:6px;cursor:pointer}
button:hover{background:#360060}
.popup{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);display:none;justify-content:center;align-items:center}
.popup-content{background:white;padding:20px;border-radius:10px;width:90%;max-width:600px;position:relative}
.close-btn{position:absolute;top:10px;right:15px;font-size:20px;font-weight:bold;cursor:pointer}
</style>
</head>
<body>
<header>
<h1>Admin Dashboard</h1>
<form method="POST" action="logout.php">
    <button class="logout-btn">Logout</button>
</form>
</header>

<div class="container">
<h2>Pending Loans</h2>
<div class="section">
<?php foreach ($loans as $loan):
    if ($loan['status'] !== 'pending') continue; ?>
    <div class="loan-card">
        <div>
            <strong><?=htmlspecialchars($loan['name'])?></strong> - <?=htmlspecialchars($loan['kindofloan'])?><br>
            ₱<?=number_format($loan['loan_amount'],2)?> | <?=htmlspecialchars($loan['email'])?>
        </div>
        <button onclick="showPopup(<?= $loan['id'] ?>)">Check Application</button>
    </div>
<?php endforeach; ?>
</div>

<h2>Approved Loans</h2>
<div class="section">
<?php foreach ($loans as $loan):
    if ($loan['status'] !== 'approved') continue; ?>
    <div class="loan-card">
        <div>
            <strong><?=htmlspecialchars($loan['name'])?></strong> - <?=htmlspecialchars($loan['kindofloan'])?><br>
            ₱<?=number_format($loan['loan_amount'],2)?> | <?=htmlspecialchars($loan['email'])?>
        </div>
    </div>
<?php endforeach; ?>
</div>

<h2>Rejected Loans</h2>
<div class="section">
<?php foreach ($loans as $loan):
    if ($loan['status'] !== 'rejected') continue; ?>
    <div class="loan-card">
        <div>
            <strong><?=htmlspecialchars($loan['name'])?></strong> - <?=htmlspecialchars($loan['kindofloan'])?><br>
            ₱<?=number_format($loan['loan_amount'],2)?> | <?=htmlspecialchars($loan['email'])?><br>
            <b>Reason:</b> <?=htmlspecialchars($loan['rejection_reason'])?>
        </div>
    </div>
<?php endforeach; ?>
</div>
</div>

<!-- Popup -->
<div class="popup" id="popup">
    <div class="popup-content" id="popup-content">
        <span class="close-btn" onclick="closePopup()">&times;</span>
        <div id="popup-body"></div>
    </div>
</div>

<script>
function showPopup(loanId){
    fetch('view_application.php?loan_id=' + loanId)
    .then(res=>res.text())
    .then(html=>{
        document.getElementById('popup-body').innerHTML = html;
        document.getElementById('popup').style.display = 'flex';
    });
}

function closePopup(){
    document.getElementById('popup').style.display = 'none';
}
</script>
</body>
</html>
