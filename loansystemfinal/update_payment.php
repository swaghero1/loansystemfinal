<?php
session_start();
require_once "db_connect.php";

// Ensure admin only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

// Validate POST data
if (!isset($_POST['loan_id'], $_POST['month'], $_POST['status'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing required fields"]);
    exit;
}

$loan_id = (int)$_POST['loan_id'];
$month = $_POST['month']; // should be Y-m-d format
$status = strtolower($_POST['status']) === 'paid' ? 'paid' : 'not paid';

// Update the payment status
$stmt = $conn->prepare("UPDATE payments SET status=? WHERE loan_id=? AND month=?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Prepare failed: ".$conn->error]);
    exit;
}

$stmt->bind_param("sis", $status, $loan_id, $month);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Execute failed: ".$stmt->error]);
}

$stmt->close();
$conn->close();
