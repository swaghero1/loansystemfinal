<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $birthdate = $_POST['birthdate'];
    $stmt = $conn->prepare("UPDATE users SET name=?, birthdate=? WHERE id=?");
    $stmt->bind_param("ssi", $name, $birthdate, $user_id);
    $stmt->execute();
    $msg = "Profile updated successfully.";
}

$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Profile - Hawak Kamay</title>
<style>
body{font-family:Inter,Arial;background:#f6f3ff;margin:0}
.container{max-width:600px;margin:40px auto;background:#fff;padding:25px;border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,0.05)}
input{width:100%;padding:10px;margin:8px 0;border:1px solid #ddd;border-radius:6px}
button{background:#6c3ac1;color:#fff;border:none;padding:10px 14px;border-radius:6px;cursor:pointer}
a{color:#6c3ac1;text-decoration:none}
.msg{color:green;margin-bottom:8px}
</style>
</head>
<body>
<div class="container">
  <h2>Your Profile</h2>
  <?php if(!empty($msg)):?><p class="msg"><?=$msg?></p><?php endif; ?>
  <form method="POST">
    <label>Name:</label>
    <input type="text" name="name" value="<?=htmlspecialchars($user['name'])?>" required>
    <label>Email:</label>
    <input type="text" value="<?=htmlspecialchars($user['email'])?>" disabled>
    <label>Birthdate:</label>
    <input type="date" name="birthdate" value="<?=htmlspecialchars($user['birthdate'])?>" required>
    <button type="submit">Save Changes</button>
  </form>
  <p><a href="user_dashboard.php">← Back to Dashboard</a></p>
</div>
</body>
</html>
