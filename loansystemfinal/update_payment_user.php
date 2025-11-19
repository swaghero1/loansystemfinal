<?php
session_start();
require_once "db_connect.php";

if(!isset($_SESSION['user_id'])) exit("Unauthorized");

$loan_id = $_POST['loan_id'] ?? '';
$month = $_POST['month'] ?? '';
$status = $_POST['status'] ?? '';

if(!$loan_id || !$month || !in_array($status,['paid','not paid'])) exit('Invalid');

$loan_id = (int)$loan_id;

// Ensure loan belongs to this user
$stmt = $conn->prepare("SELECT * FROM loan WHERE id=? AND user_id=?");
$stmt->bind_param("ii",$loan_id,$_SESSION['user_id']);
$stmt->execute();
if(!$stmt->get_result()->fetch_assoc()) exit('Unauthorized');

// Update payment
$stmt2 = $conn->prepare("UPDATE payments SET status=? WHERE loan_id=? AND month=?");
$stmt2->bind_param("sis",$status,$loan_id,$month);
$stmt2->execute();
echo "success";
