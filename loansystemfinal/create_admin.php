<?php
require_once "classes/database.php";

$db = (new Database())->connect();
$email = "admin@hawakkamay.local";
$password = "admin123";
$name = "Admin User";
$birthdate = "1990-01-01";
$age = (new DateTime())->diff(new DateTime($birthdate))->y;

$check = $db->prepare("SELECT id FROM users WHERE email=?");
$check->execute([$email]);
if ($check->fetch()) die("Admin already exists.");

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO users (name,email,password,birthdate,age,role) VALUES (?,?,?,?,?,'admin')");
$stmt->execute([$name,$email,$hash,$birthdate,$age]);

echo "✅ Admin created! Email: $email | Password: $password<br>Delete this file now.";
