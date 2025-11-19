<?php
session_start();
require_once "db_connect.php";

$error = "";
$success = "";

if (isset($_POST['signup'])) { // matches your modal form button
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $birthdate = $_POST['birthdate'];
    $role = $_POST['role'];

    if (!$birthdate) {
        $error = "Please enter your birthdate.";
    } else {
        $today = new DateTime();
        $dob = new DateTime($birthdate);
        $age = $today->diff($dob)->y;

        if ($age < 18) {
            $error = "You must be at least 18 years old to sign up.";
        } else {
            // check if email exists
            $check = $conn->prepare("SELECT id FROM users WHERE email=?");
            $check->bind_param("s", $email);
            $check->execute();
            $result = $check->get_result();
            $check->close();

            if ($result->num_rows > 0) {
                $error = "Email already registered.";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, birthdate, role, profile_photo) VALUES (?, ?, ?, ?, ?, 'default.png')");
                $stmt->bind_param("sssss", $name, $email, $hashedPassword, $birthdate, $role);

                if ($stmt->execute()) {
                    $success = "Account created successfully. You can now log in.";
                } else {
                    $error = "Something went wrong. Please try again.";
                }
                $stmt->close();
            }
        }
    }
}
?>

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign Up - Hawak-Kamay Loaning Services</title>
<style>
body { font-family: Arial,sans-serif; background:#f8f4ff; display:flex; justify-content:center; align-items:center; height:100vh; }
form { background:#fff; padding:30px; border-radius:8px; box-shadow:0 4px 10px rgba(0,0,0,0.1); width:300px; }
h2 { text-align:center; color:#4b0082; }
input, select { width:100%; padding:10px; margin:8px 0; border:1px solid #ccc; border-radius:4px; }
button { width:100%; padding:10px; background:#4b0082; color:white; border:none; border-radius:4px; cursor:pointer; }
button:hover { background:#360060; }
p { text-align:center; }
.error { color:red; font-size:0.9em; text-align:center; }
.success { color:green; font-size:0.9em; text-align:center; }
</style>
</head>
<body>
<form method="post">
<h2>Sign Up</h2>
<input type="text" name="name" placeholder="Full Name" required>
<input type="email" name="email" placeholder="Email" required>
<input type="password" name="password" placeholder="Password" required>

<!-- Birthdate input (replaces age) -->
<input type="date" name="birthdate" placeholder="Birthdate" required
       max="<?= date('Y-m-d', strtotime('-18 years')) ?>">

<select name="role" required>
<option value="">Select Role</option>
<option value="loaner">Loaner</option>
<option value="admin">Admin</option>
</select>
<button type="submit">Sign Up</button>
<p>Already have an account? <a href="login.php">Login</a></p>
<?php if ($error): ?><p class="error"><?= $error ?></p><?php endif; ?>
<?php if ($success): ?><p class="success"><?= $success ?></p><?php endif; ?>
</form>
</body>
</html>
