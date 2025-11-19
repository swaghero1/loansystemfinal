<?php
require_once 'db_connect.php';
$id = (int)$_POST['id'];
$status = $_POST['status'];
$stmt = $conn->prepare("UPDATE loan_payments SET status=? WHERE id=?");
$stmt->bind_param("si",$status,$id);
$stmt->execute();
?>
