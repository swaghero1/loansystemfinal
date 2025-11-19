<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "Unauthorized";
    exit;
}

if (!isset($_GET['id'])) {
    echo "Invalid loan ID";
    exit;
}

$loan_id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT l.*, u.name, u.email FROM loan l JOIN users u ON l.user_id = u.id WHERE l.id=?");
$stmt->bind_param("i", $loan_id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$loan) {
    echo "Loan not found.";
    exit;
}
?>

<h2>Loan Application</h2>
<p><b>Applicant Name:</b> <?=htmlspecialchars($loan['name'])?></p>
<p><b>Email:</b> <?=htmlspecialchars($loan['email'])?></p>
<p><b>Loan Type:</b> <?=htmlspecialchars($loan['kindofloan'])?></p>
<p><b>Loan Amount:</b> ₱<?=number_format($loan['loan_amount'],2)?></p>
<p><b>Phone:</b> <?=htmlspecialchars($loan['phone_number'])?></p>
<p><b>Address:</b> <?=htmlspecialchars($loan['address'])?></p>

<h3>Uploaded Documents</h3>
<?php
$docs = [
    'Valid ID' => $loan['valid_id'],
    'ID with Address' => $loan['id_with_address'],
    'Certificate of Employment' => $loan['certificate_of_employment']
];

foreach ($docs as $label => $filePath) {
    if ($filePath) {
        echo "<p>$label: <a href='#' onclick=\"window.open('".$filePath."','_blank','width=800,height=600')\">View</a></p>";
    } else {
        echo "<p>$label: Not uploaded</p>";
    }
}
?>

<form method="POST" action="admin_dashboard.php">
    <input type="hidden" name="approve_id" value="<?=$loan['id']?>">
    <button type="submit">Approve</button>
</form>

<form method="POST" action="admin_dashboard.php">
    <input type="hidden" name="reject_id" value="<?=$loan['id']?>">
    <input type="text" name="rejection_reason" placeholder="Reason for rejection">
    <button type="submit">Reject</button>
</form>
