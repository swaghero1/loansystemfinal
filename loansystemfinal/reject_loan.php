<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['loan_id'])) {
    $loan_id = (int)$_POST['loan_id'];
    $reason = trim($_POST['rejection_reason'] ?? 'No reason provided');

    $stmt = $conn->prepare("UPDATE loan SET status='rejected', rejection_reason=? WHERE id=?");
    $stmt->bind_param("si", $reason, $loan_id);
    $stmt->execute();
    $stmt->close();

    header("Location: admin_dashboard.php");
    exit;
}

// Show a simple form to input rejection reason
if (isset($_GET['loan_id'])) {
    $loan_id = (int)$_GET['loan_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reject Loan</title>
<style>
body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background: #f8f4ff; }
form { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
input, textarea, button { width: 100%; padding: 10px; margin: 8px 0; border-radius: 6px; border: 1px solid #ccc; }
button { background: #f44336; color: white; border: none; cursor: pointer; }
</style>
</head>
<body>
<form method="POST">
    <h2>Reject Loan ID <?= $loan_id ?></h2>
    <textarea name="rejection_reason" placeholder="Enter rejection reason..." required></textarea>
    <input type="hidden" name="loan_id" value="<?= $loan_id ?>">
    <button type="submit">Reject</button>
</form>
</body>
</html>
<?php
}
?>
