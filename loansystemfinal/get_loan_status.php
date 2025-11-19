<?php
require_once "db_connect.php";
$loan_id = (int)$_GET['loan_id'];
$payments = $conn->query("SELECT * FROM loan_payments WHERE loan_id=$loan_id ORDER BY month_index ASC");
if($payments->num_rows==0){ echo "<p>No payment records.</p>"; exit; }
echo "<table><tr><th>Month</th><th>Due Date</th><th>Status</th><th>Action</th></tr>";
while($p=$payments->fetch_assoc()){
    $monthName = date('F Y', strtotime($p['due_date']));
    echo "<tr>
    <td>$monthName</td>
    <td>{$p['due_date']}</td>
    <td id='status_{$p['id']}'>{$p['status']}</td>
    <td>
    <button onclick='updatePayment({$p['id']},\"paid\")'>Paid</button>
    <button onclick='updatePayment({$p['id']},\"unpaid\")'>Not Paid</button>
    </td>
    </tr>";
}
?>
<script>
function updatePayment(paymentId, status){
    fetch('update_payment.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'id='+paymentId+'&status='+status
    }).then(r=>r.text()).
