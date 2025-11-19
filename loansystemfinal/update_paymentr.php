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

// Fetch approved loan
$stmt = $conn->prepare("SELECT * FROM loan WHERE id=? AND status='approved'");
$stmt->bind_param("i",$loan_id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$loan){
    echo "Approved loan not found";
    exit;
}

if(!$loan['start_date'] || !$loan['end_date']){
    echo "Loan does not have start or end dates set.";
    exit;
}

// Generate months
$start = new DateTime($loan['start_date']);
$end = new DateTime($loan['end_date']);
$months = [];
while($start <= $end){
    $months[] = $start->format("Y-m-d");
    $start->modify("+1 month");
}

// Fetch payments
$payments = [];
$stmt2 = $conn->prepare("SELECT * FROM payments WHERE loan_id=?");
$stmt2->bind_param("i",$loan_id);
$stmt2->execute();
$res2 = $stmt2->get_result();
while($row = $res2->fetch_assoc()){
    $payments[$row['month']] = $row['status'];
}
$stmt2->close();

// Insert missing months safely (avoid duplicates)
$stmtCheck = $conn->prepare("SELECT COUNT(*) as cnt FROM payments WHERE loan_id=? AND month=?");
$stmtInsert = $conn->prepare("INSERT INTO payments (loan_id, month, status) VALUES (?, ?, 'not paid')");

foreach($months as $month){
    $stmtCheck->bind_param("is", $loan_id, $month);
    $stmtCheck->execute();
    $count = $stmtCheck->get_result()->fetch_assoc()['cnt'];
    if($count == 0){
        $stmtInsert->bind_param("is", $loan_id, $month);
        $stmtInsert->execute();
        $payments[$month] = 'not paid';
    }
}

$stmtCheck->close();
$stmtInsert->close();
?>

<h2>Loan Payment Status</h2>
<p><strong>Loan Type:</strong> <?=htmlspecialchars($loan['kindofloan'])?></p>
<p><strong>Amount:</strong> ₱<?=number_format($loan['loan_amount'],2)?></p>

<table>
<tr>
<th>Month</th>
<th>Paid</th>
<th>Not Paid</th>
</tr>

<?php foreach($months as $month): 
    $month_id = str_replace('-', '_', $month); // Safe HTML ID
?>
<tr>
<td><?=date("M Y", strtotime($month))?></td>
<td>
    <button class="payment-btn payment-paid"
        onclick="updatePayment(<?=$loan_id?>,'<?=$month?>','paid')"
        id="paid_<?=$month_id?>"
        <?=($payments[$month]=='paid')?'disabled':''?>>
        Paid
    </button>
</td>
<td>
    <button class="payment-btn payment-unpaid"
        onclick="updatePayment(<?=$loan_id?>,'<?=$month?>','not paid')"
        id="unpaid_<?=$month_id?>"
        <?=($payments[$month]=='not paid')?'disabled':''?>>
        Not Paid
    </button>
</td>
</tr>
<?php endforeach; ?>
</table>

<script>
function updatePayment(loanId, month, status){
    fetch('update_payment.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'loan_id='+loanId+'&month='+month+'&status='+status
    }).then(res=>res.text())
    .then(resp=>{
        if(resp=='success'){
            const monthId = month.replace(/-/g,'_'); // Safe HTML ID
            document.getElementById('paid_'+monthId).disabled = (status=='paid');
            document.getElementById('unpaid_'+monthId).disabled = (status=='not paid');
        }else{
            alert('Failed to update payment.');
        }
    });
}
</script>
