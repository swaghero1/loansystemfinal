<?php
session_start();
require_once "classes/loan.php";

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

$loanObj = new Loan();
$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $kind = $_POST['kindofloan'];
  $amount = $_POST['loan_amount'];
  $phone = $_POST['phone'];
  $address = $_POST['address'];
  $months_to_pay = $_POST['months_to_pay'];

  $valid_id = $_FILES['valid_id']['name'];
  $id_with_address = $_FILES['id_with_address']['name'];
  $certificate = $_FILES['certificate']['name'];

  move_uploaded_file($_FILES['valid_id']['tmp_name'], "uploads/" . $valid_id);
  move_uploaded_file($_FILES['id_with_address']['tmp_name'], "uploads/" . $id_with_address);
  move_uploaded_file($_FILES['certificate']['tmp_name'], "uploads/" . $certificate);

  $loanObj->applyLoan($_SESSION['user_id'], $kind, $amount, $phone, $address, $valid_id, $id_with_address, $certificate, $months_to_pay);
  $msg = "Loan application submitted successfully!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Apply Loan</title>
<style>
body{font-family:Arial,sans-serif;margin:0;background:#f8f6ff}
.container{max-width:550px;margin:40px auto;background:#fff;padding:30px;border-radius:10px;box-shadow:0 4px 15px rgba(0,0,0,0.1)}
h2{color:#4b0082;text-align:center}
input,select{width:100%;padding:10px;margin:8px 0;border:1px solid #ccc;border-radius:6px}
button{background:#6c3ac1;color:#fff;padding:10px;border:none;border-radius:6px;width:100%;cursor:pointer}
button:hover{background:#4b0082}
.msg{color:green;text-align:center}
</style>
</head>
<body>
<div class="container">
  <h2>Apply for a Loan</h2>
  <?php if($msg): ?><p class="msg"><?=$msg?></p><?php endif; ?>
  <form method="POST" enctype="multipart/form-data">
    <label>Kind of Loan:</label>
    <select name="kindofloan" required>
      <option value="personal">Personal Loan (5% - 7%)</option>
      <option value="business">Business Loan (6% - 8%)</option>
      <option value="home">Home Loan (4.5% - 6.5%)</option>
      <option value="auto">Auto Loan (5% - 7.5%)</option>
      <option value="education">Educational Loan (3.5% - 5.5%)</option>
    </select>

    <label>Loan Amount (₱):</label>
    <input type="number" name="loan_amount" required min="1000">

    <label>Phone Number:</label>
    <input type="text" name="phone" required>

    <label>Address:</label>
    <input type="text" name="address" required>

    <label>Months to Pay:</label>
    <input type="number" name="months_to_pay" required min="1" max="60">

    <label>Valid ID:</label>
    <input type="file" name="valid_id" required>

    <label>ID with Address:</label>
    <input type="file" name="id_with_address" required>

    <label>Certificate of Employment:</label>
    <input type="file" name="certificate" required>

    <button type="submit">Submit Application</button>
  </form>
  <p><a href="user_dashboard.php">← Back to Dashboard</a></p>
</div>
</body>
</html>
