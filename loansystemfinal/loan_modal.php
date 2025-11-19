<?php
require_once "db_connect.php";

if(!isset($_GET['id'])) exit;
$loan_id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT l.*, u.name, u.email FROM loan l JOIN users u ON l.user_id=u.id WHERE l.id=?");
$stmt->bind_param("i", $loan_id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$loan) exit;
?>
<h2><?=htmlspecialchars($loan['kindofloan'])?> - <?=htmlspecialchars($loan['name'])?></h2>
<p>Email: <?=htmlspecialchars($loan['email'])?></p>
<p>Amount: ₱<?=number_format($loan['loan_amount'],2)?></p>
<p>Phone: <?=htmlspecialchars($loan['phone_number'])?></p>
<p>Address: <?=htmlspecialchars($loan['address'])?></p>
<label>Valid ID:</label>
<?php if($loan['valid_id']): ?><img src="<?=htmlspecialchars($loan['valid_id'])?>"><?php endif; ?>
<label>ID with Address:</label>
<?php if($loan['id_with_address']): ?><img src="<?=htmlspecialchars($loan['id_with_address'])?>"><?php endif; ?>
<label>Certificate of Employment:</label>
<?php if($loan['certificate_of_employment']): ?><img src="<?=htmlspecialchars($loan['certificate_of_employment'])?>"><?php endif; ?>

<form method="POST" action="admin_dashboard.php">
    <input type="hidden" name="approve_id" value="<?=$loan['id']?>">
    <button type="submit" class="approve-btn">Approve</button>
</form>

<form method="POST" action="admin_dashboard.php">
    <label>Rejection Reason:</label>
    <textarea name="rejection_reason" placeholder="Enter reason for rejection"></textarea>
    <input type="hidden" name="reject_id" value="<?=$loan['id']?>">
    <button type="submit" class="reject-btn">Reject</button>
</form>
