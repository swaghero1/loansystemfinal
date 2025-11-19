<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin'){
    exit('Unauthorized');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $conn->prepare("SELECT * FROM loan WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();

if(!$loan){
    echo "<p>No application found.</p>";
    exit;
}
?>
<h3>Application Details</h3>
<p><strong>Loan Type:</strong> <?=htmlspecialchars($loan['kindofloan'])?></p>
<p><strong>Amount:</strong> ₱<?=number_format($loan['loan_amount'],2)?></p>
<p><strong>Phone:</strong> <?=htmlspecialchars($loan['phone_number'])?></p>
<p><strong>Address:</strong> <?=htmlspecialchars($loan['address'])?></p>
<p><strong>Date Applied:</strong> <?=$loan['date_applied']?></p>

<h4>Uploaded Documents</h4>
<?php 
$docs = ['valid_id'=>'Valid ID','id_with_address'=>'ID with Address','certificate_of_employment'=>'Certificate of Employment'];
foreach($docs as $field=>$label){
    if(!empty($loan[$field])){
        echo "<p>$label: <button onclick=\"openDocPopup('".$loan[$field]."')\">View</button></p>";
    }
}
?>

<div style="margin-top:15px;">
    <a href="admin_dashboard.php?approve=<?=$loan['id']?>"><button class="approve">Approve</button></a>
    <a href="admin_dashboard.php?reject=<?=$loan['id']?>"><button class="reject">Reject</button></a>
</div>
