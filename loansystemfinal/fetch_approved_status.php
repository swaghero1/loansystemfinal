<?php
session_start();
require_once "db_connect.php";

if(!isset($_SESSION['user_id'])) exit("Unauthorized");

if(!isset($_GET['id'])) exit("Loan ID missing");

$loan_id = (int)$_GET['id'];

// Fetch approved loan for this user
$stmt = $conn->prepare("SELECT * FROM loan WHERE id=? AND user_id=? AND status='approved'");
$stmt->bind_param("ii",$loan_id,$_SESSION['user_id']);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();
if(!$loan) exit("Loan not found");

// Generate months
$start = new DateTime($loan['start_date']);
$end = new DateTime($loan['end_date']);
$months = [];
while($start <= $end){
    $months[] = $start->format("Y-m-d");
    $start->modify("+1 month");
}

// Fetch existing payments
$payments = [];
$stmt2 = $conn->prepare("SELECT * FROM payments WHERE loan_id=?");
$stmt2->bind_param("i",$loan_id);
$stmt2->execute();
$res2 = $stmt2->get_result();
while($row = $res2->fetch_assoc()){
    $payments[$row['month']] = $row['status'];
}

// Insert missing months
foreach($months as $month){
    if(!isset($payments[$month])){
        $stmt3 = $conn->prepare("INSERT INTO payments (loan_id, month) VALUES (?,?)");
        $stmt3->bind_param("is",$loan_id,$month);
        $stmt3->execute();
        $payments[$month]='not paid';
    }
}
?>

<h2>Loan Payment Status</h2>
<p><strong>Loan:</strong> <?=htmlspecialchars($loan['kindofloan'])?></p>
<p><strong>Amount:</strong> ₱<?=number_format($loan['loan_amount'],2)?></p>

<table style="width:100%; border-collapse: collapse; margin-top:10px;">
<tr>
    <th style="padding:8px; border:1px solid #ccc;">Month</th>
    <th style="padding:8px; border:1px solid #ccc;">Paid</th>
    <th style="padding:8px; border:1px solid #ccc;">Not Paid</th>
</tr>

<?php foreach($months as $month): ?>
<tr>
<td style="padding:8px; border:1px solid #ccc;"><?=date("M Y", strtotime($month))?></td>
<td style="padding:8px; border:1px solid #ccc;">
    <button 
        style="background:#22c55e;color:white;padding:5px 10px;border:none;border-radius:5px;"
        onclick="updatePayment(<?=$loan_id?>,'<?=$month?>','paid')" 
        id="paid_<?=$month?>"
        <?=($payments[$month]=='paid')?'disabled':''?>>
        Paid
    </button>
</td>
<td style="padding:8px; border:1px solid #ccc;">
    <button 
        style="background:#ef4444;color:white;padding:5px 10px;border:none;border-radius:5px;"
        onclick="updatePayment(<?=$loan_id?>,'<?=$month?>','not paid')" 
        id="unpaid_<?=$month?>"
        <?=($payments[$month]=='not paid')?'disabled':''?>>
        Not Paid
    </button>
</td>
</tr>
<?php endforeach; ?>
</table>

<script>
function updatePayment(loanId, month, status){
    fetch('update_payment_user.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'loan_id='+loanId+'&month='+month+'&status='+status
    })
    .then(res=>res.text())
    .then(resp=>{
        if(resp=='success'){
            document.getElementById('paid_'+month).disabled = (status=='paid');
            document.getElementById('unpaid_'+month).disabled = (status=='not paid');
        } else {
            alert('Failed to update payment.');
        }
    });
}
</script>
