<?php
session_start();
require_once "db_connect.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Fetch user by email
    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Verify password
        if (password_verify($password, $user["password"])) {

            // Clean role and store in session
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["name"] = $user["name"];
            $_SESSION["role"] = trim($user["role"]);

            // Redirect based on role
            if ($_SESSION['role'] === 'admin') {
                header("Location: admin_dashboard.php");
                exit;
            } elseif ($_SESSION['role'] === 'loaner') {
                header("Location: user_dashboard.php");
                exit;
            } else {
                $error = "Unknown user role.";
            }

        } else {
            $error = "Invalid password.";
        }

    } else {
        $error = "No user found with that email.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | Hawak Kamay</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
body { font-family: Poppins, sans-serif; background: linear-gradient(135deg,#0f001f,#2b0057); color:white; display:flex; justify-content:center; align-items:center; height:100vh; margin:0; }
form { background: rgba(0,0,0,0.5); padding:40px; border-radius:20px; display:flex; flex-direction:column; gap:15px; width:300px; }
input { padding:10px; border-radius:10px; border:none; }
button { padding:10px; border-radius:10px; border:none; background:#8b5cf6; color:white; font-weight:bold; cursor:pointer; }
.error { color:#ef4444; font-weight:bold; text-align:center; }
</style>
</head>
<body>

<form method="POST">
    <h2 style="text-align:center;">Login</h2>
    <?php if($error): ?>
        <div class="error"><?=htmlspecialchars($error)?></div>
    <?php endif; ?>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit">Login</button>
</form>

</body>
</html>
