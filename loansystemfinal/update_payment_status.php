<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "unauthorized";
    exit;
}

if (!isset($_POST['loan_id'], $_POST['month'], $_POST['status'])) {
    echo "invalid";
    exit;
}

$loan_id = (int)$_POST['loan_id'];
$month = $_POST['month'];
$status = $_POST['status']; // 'paid' or 'unpaid'

// Check if record exists
$stmt = $conn->prepare("SELECT id FROM loan_payments WHERE loan_id=? AND month=?");
$stmt->bind_param("is", $loan_id, $month);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update
    $stmt = $conn->prepare("UPDATE loan_payments SET status=? WHERE loan_id=? AND month=?");
    $stmt->bind_param("sis", $status, $loan_id, $month);
} else {
    // Insert
    $stmt = $conn->prepare("INSERT INTO loan_payments (loan_id, month, status) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $loan_id, $month, $status);
}
$stmt->execute();
$stmt->close();
echo "success";
