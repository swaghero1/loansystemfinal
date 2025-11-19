<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id'])) exit('Unauthorized');

$user_id = $_SESSION['user_id'];

if (!isset($_GET['id'])) exit('Loan ID missing');

$loan_id = (int)$_GET['id'];

// Check if this loan belongs to the user
$stmt = $conn->prepare("SELECT * FROM loan WHERE id=? AND user_id=? AND status='approved'");
$stmt->bind_param("ii", $loan_id, $user_id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();

if (!$loan) {
    echo "Approved loan not found.";
    exit;
}

// Generate months
$start = new DateTime($loan['start_date']);
$end = new DateTime($loan['end_date']);
$months = [];
while ($start <= $end) {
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

// Insert missing months
foreach($months as $month){
    if(!isset($payments[$month])){
        $stmt3 = $conn->prepare("INSERT INTO payments (loan_id, month) VALUES (?, ?)");
        $stmt3->bind_param("is",$loan_id,$month);
        $stmt3->execute();
        $payments[$month] = 'not paid';
    }
}
?>

<h2>Loan Payment Status</h2>
<p><strong>Loan Type:</strong> <?=htmlspecialchars($loan['kindofloan'])?></p>
<p><strong>Amount:</strong> ₱<?=number_format($loan['loan_amount'],2)?></p>

<table style="width:100%; border-collapse: collapse; margin-top:10px;">
<tr>
    <th style="padding:8px; border:1px solid #ccc;">Month</th>
    <th style="padding:8px; border:1px solid #ccc;">Status</th>
</tr>

<?php foreach($months as $month): ?>
<tr>
<td style="padding:8px; border:1px solid #ccc;"><?=date("M Y", strtotime($month))?></td>
<td style="padding:8px; border:1px solid #ccc;">
    <span style="color:<?=($payments[$month]=='paid')?'green':'red'?>; font-weight:bold;">
        <?= ucfirst($payments[$month]); ?>
    </span>
</td>
</tr>
<?php endforeach; ?>
</table>
