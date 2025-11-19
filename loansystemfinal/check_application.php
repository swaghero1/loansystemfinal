<?php
session_start();
require_once "db_connect.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin'){
    echo "Access denied";
    exit;
}

if(!isset($_GET['id'])){
    echo "No loan selected.";
    exit;
}

$loan_id = (int)$_GET['id'];

// Fetch loan
$stmt = $conn->prepare("SELECT l.*, u.name, u.email FROM loan l JOIN users u ON l.user_id=u.id WHERE l.id=?");
$stmt->bind_param("i",$loan_id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$loan){
    echo "Loan not found.";
    exit;
}
?>

<h2>Application Details</h2>
<p><strong>Name:</strong> <?=htmlspecialchars($loan['name'])?></p>
<p><strong>Email:</strong> <?=htmlspecialchars($loan['email'])?></p>
<p><strong>Loan Type:</strong> <?=htmlspecialchars($loan['kindofloan'])?></p>
<p><strong>Amount:</strong> ₱<?=number_format($loan['loan_amount'],2)?></p>
<p><strong>Phone:</strong> <?=htmlspecialchars($loan['phone_number'])?></p>
<p><strong>Address:</strong> <?=htmlspecialchars($loan['address'])?></p>

<h3>Uploaded Documents</h3>
<div>
<?php
$docs = ['valid_id'=>'Valid ID','id_with_address'=>'ID with Address','certificate_of_employment'=>'Certificate of Employment'];
foreach($docs as $field=>$label){
    if(!empty($loan[$field])){
        echo "<p>$label: <a href='{$loan[$field]}' target='_blank'>View</a></p>";
    } else {
        echo "<p>$label: Not uploaded</p>";
    }
}
?>
</div>

<h3>Actions</h3>
<form method="POST" action="admin_dashboard.php">
    <input type="hidden" name="approve_id" value="<?=$loan_id?>">
    <button type="submit" class="approve">Approve</button>
</form>

<form method="POST" action="admin_dashboard.php" style="margin-top:10px;">
    <input type="hidden" name="reject_id" value="<?=$loan_id?>">
    <input type="text" name="rejection_reason" placeholder="Reason for rejection" required>
    <button type="submit" class="reject">Reject</button>
</form>
