<?php
require_once "db_connect.php";
$id = (int)$_GET['id'];
$payments = $conn->query("SELECT * FROM loan_payments WHERE loan_id=$id ORDER BY month ASC");
if($payments->num_rows==0){
    echo "<p>No payment records found.</p>";
}else{
    echo "<table border='1' cellpadding='5'><tr><th>Month</th><th>Paid</th><th>Unpaid</th></tr>";
    while($p = $payments->fetch_assoc()){
        echo "<tr>";
        echo "<td>".$p['month']."</td>";
        echo "<td><button id='statusBtn".$p['id']."_paid' onclick=\"updatePayment(".$p['id'].",'paid')\" ".($p['status']=='paid'?'disabled':'').">Paid</button></td>";
        echo "<td><button id='statusBtn".$p['id']."_unpaid' onclick=\"updatePayment(".$p['id'].",'unpaid')\" ".($p['status']=='unpaid'?'disabled':'').">Unpaid</button></td>";
        echo "</tr>";
    }
    echo "</table>";
}
