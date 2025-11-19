<?php
require_once 'db_connect.php';
$loan_id = (int)$_GET['loan_id'];
$loan = $conn->query("SELECT loan.*, users.name, users.email FROM loan JOIN users ON loan.user_id=users.id WHERE loan.id=$loan_id")->fetch_assoc();

echo '<h3>Application by '.$loan['name'].' ('.$loan['email'].')</h3>';
echo '<p>Loan Type: '.$loan['kindofloan'].' | ₱'.number_format($loan['loan_amount'],2).'</p>';
echo '<p>Phone: '.$loan['phone_number'].'</p>';
echo '<p>Address: '.$loan['address'].'</p>';
echo '<p><a href="'.$loan['valid_id'].'" target="_blank">View Valid ID</a></p>';
echo '<p><a href="'.$loan['id_with_address'].'" target="_blank">View ID with Address</a></p>';
echo '<p><a href="'.$loan['certificate_of_employment'].'" target="_blank">View Certificate of Employment</a></p>';
echo '<p>
<a href="admin_dashboard.php?approve='.$loan['id'].'"><button style="background:green;color:white;">Approve</button></a>
<a href="admin_dashboard.php?reject='.$loan['id'].'&reason=Not Qualified"><button style="background:red;color:white;">Reject</button></a>
<button onclick="closeApplicationModal()">Close</button>
</p>';
?>
