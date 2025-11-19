<?php
require_once "db_connect.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $conn->prepare("SELECT * FROM loan WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$loan){ echo "Loan not found."; exit; }

$user_id = $loan['user_id'];
$stmt2 = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt2->bind_param("i",$user_id);
$stmt2->execute();
$user = $stmt2->get_result()->fetch_assoc();
$stmt2->close();

$docs = [];
$stmt3 = $conn->prepare("SELECT * FROM loan_files WHERE loan_id=?");
$stmt3->bind_param("i",$id);
$stmt3->execute();
$docs = $stmt3->get_result();
$stmt3->close();
?>
<h2><?=htmlspecialchars($user['fullname'])?></h2>
<p><b>Loan Type:</b> <?=htmlspecialchars($loan['kindofloan'])?></p>
<p><b>Amount:</b> ₱<?=number_format($loan['loan_amount'],2)?></p>
<p><b>Monthly Payment:</b> ₱<?=number_format($loan['monthly_payment'],2)?></p>
<p><b>Months to Pay:</b> <?=$loan['months_to_pay']?></p>
<p><b>Status:</b> <?=ucfirst($loan['status'])?></p>

<h3>Uploaded Documents:</h3>
<?php if($docs->num_rows>0): ?>
  <?php while($d=$docs->fetch_assoc()): ?>
    <div>
      <p><?=htmlspecialchars($d['file_name'])?></p>
      <img src="uploads/<?=htmlspecialchars($d['file_path'])?>" class="preview" onclick="showPhoto('uploads/<?=htmlspecialchars($d['file_path'])?>')">
    </div>
  <?php endwhile; ?>
<?php else: ?>
  <p>No uploaded documents found.</p>
<?php endif; ?>
