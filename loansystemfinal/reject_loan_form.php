<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$loan_id = $_GET['loan_id'] ?? null;
if (!$loan_id) {
    header("Location: admin_dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = trim($_POST['reason'] ?? 'No reason provided');
    $stmt = $conn->prepare("UPDATE loan SET status='rejected', rejection_reason=? WHERE id=?");
    $stmt->bind_param("si", $reason, $loan_id);
    $stmt->execute();
    header("Location: admin_dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reject Loan | Hawak Kamay</title>
<style>
body { font-family: Arial, sans-serif; background: #f8f4ff; display: flex; justify-content: center; align-items: center; height: 100vh; }
form { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); width: 300px; text-align:center; }
textarea { width: 100%; padding: 10px; margin: 10px 0; border-radius: 5px; border:1px solid #ccc; }
button { background: red; color:white; border:none; padding:10px 15px; border-radius:5px; cursor:pointer; }
</style>
</head>
<body>
<form method="POST">
  <h2>Reject Loan Application</h2>
  <textarea name="reason" placeholder="Enter rejection reason" required></textarea>
  <button type="submit">Reject</button>
</form>
</body>
</html>
