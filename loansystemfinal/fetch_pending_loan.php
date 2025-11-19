<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "Unauthorized";
    exit;
}

if (!isset($_GET['id'])) {
    echo "Loan ID missing";
    exit;
}

$loan_id = (int)$_GET['id'];
$stmt = $conn->prepare("SELECT l.*, u.name, u.email FROM loan l JOIN users u ON l.user_id=u.id WHERE l.id=?");
$stmt->bind_param("i", $loan_id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();
if (!$loan) {
    echo "Loan not found";
    exit;
}
?>

<h2>Loan Details</h2>
<p><strong>User:</strong> <?=htmlspecialchars($loan['name'])?> (<?=htmlspecialchars($loan['email'])?>)</p>
<p><strong>Loan Type:</strong> <?=htmlspecialchars($loan['kindofloan'])?></p>
<p><strong>Amount:</strong> ₱<?=number_format($loan['loan_amount'],2)?></p>
<p><strong>Phone:</strong> <?=htmlspecialchars($loan['phone_number'])?></p>
<p><strong>Address:</strong> <?=htmlspecialchars($loan['address'])?></p>

<h3>Uploaded Documents</h3>
<ul>
    <?php if($loan['valid_id']): ?>
        <li>Valid ID: <a href="<?=htmlspecialchars($loan['valid_id'])?>" target="_blank">View</a></li>
    <?php endif; ?>
    <?php if($loan['id_with_address']): ?>
        <li>ID with Address: <a href="<?=htmlspecialchars($loan['id_with_address'])?>" target="_blank">View</a></li>
    <?php endif; ?>
    <?php if($loan['certificate_of_employment']): ?>
        <li>Certificate of Employment: <a href="<?=htmlspecialchars($loan['certificate_of_employment'])?>" target="_blank">View</a></li>
    <?php endif; ?>
</ul>

<div style="margin-top:20px;">
    <a href="admin_dashboard.php?approve=<?=$loan['id']?>" class="approve-btn">Approve</a>
    <button class="reject-btn" onclick="rejectLoan(<?=$loan['id']?>)">Reject</button>
</div>

<script>
function rejectLoan(id){
    let reason = prompt("Enter rejection reason:");
    if(reason){
        window.location = "admin_dashboard.php?reject="+id+"&reason="+encodeURIComponent(reason);
    }
}
</script>
