<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") exit;

$id = (int)$_GET['id'];
$stmt = $conn->prepare("SELECT l.*, u.name, u.email FROM loan l JOIN users u ON l.user_id=u.id WHERE l.id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$loan) exit;

?>
<h3><?= htmlspecialchars($loan['kindofloan']) ?> by <?= htmlspecialchars($loan['name']) ?></h3>
<p>Loan Amount: ₱<?= number_format($loan['loan_amount'],2) ?></p>
<p>Phone: <?= htmlspecialchars($loan['phone_number']) ?></p>
<p>Address: <?= htmlspecialchars($loan['address']) ?></p>
<p>Months to pay: <?= $loan['months_to_pay'] ?></p>
<p>Monthly Payment: ₱<?= number_format($loan['monthly_payment'],2) ?></p>
<p>Date Applied: <?= $loan['date_applied'] ?></p>
<p>Start Date: <?= $loan['start_date'] ?></p>
<p>End Date: <?= $loan['end_date'] ?></p>
<hr>
<h4>Uploaded Documents:</h4>
<?php if($loan['valid_id']): ?>
<p><a href="<?= $loan['valid_id'] ?>" target="_blank">Valid ID</a></p>
<?php endif; ?>
<?php if($loan['id_with_address']): ?>
<p><a href="<?= $loan['id_with_address'] ?>" target="_blank">ID with Address</a></p>
<?php endif; ?>
<?php if($loan['certificate_of_employment']): ?>
<p><a href="<?= $loan['certificate_of_employment'] ?>" target="_blank">Certificate of Employment</a></p>
<?php endif; ?>
<hr>
<form method="POST" action="admin_dashboard.php">
<input type="hidden" name="approve_id" value="<?= $loan['id'] ?>">
<button type="submit">Approve</button>
</form>
<form method="POST" action="admin_dashboard.php" style="margin-top:5px;">
<input type="hidden" name="reject_id" value="<?= $loan['id'] ?>">
<input type="text" name="rejection_reason" placeholder="Reason for rejection" required>
<button type="submit">Reject</button>
</form>
