<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: index.php");
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['loan_id'])) {
  $loan_id = (int) $_POST['loan_id'];
  $stmt = $conn->prepare("UPDATE loan SET status = 'approved', rejection_reason = NULL WHERE id = ?");
  $stmt->bind_param("i", $loan_id);
  $stmt->execute();
  $stmt->close();
}

header("Location: admin_dashboard.php");
exit;
