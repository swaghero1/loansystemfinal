<?php
session_start();
require_once "db_connect.php";
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) { 
    echo json_encode(['count' => 0, 'data' => []]); 
    exit; 
}

$uid = $_SESSION['user_id'];

// 1. Get Unread Count
$countQuery = $conn->query("SELECT COUNT(*) as c FROM notifications WHERE user_id = $uid AND is_read = 0");
$unreadCount = $countQuery->fetch_assoc()['c'];

// 2. Get Latest 5 Notifications
$listQuery = $conn->query("SELECT * FROM notifications WHERE user_id = $uid ORDER BY created_at DESC LIMIT 5");
$notifications = $listQuery->fetch_all(MYSQLI_ASSOC);

echo json_encode([
    'count' => $unreadCount, 
    'data' => $notifications
]);
?>