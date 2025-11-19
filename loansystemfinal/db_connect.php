<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "loansystemfinal";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("<h2 style='color:red;'>Database Connection Failed:</h2> " . htmlspecialchars($conn->connect_error));
}

if (!$conn->set_charset("utf8mb4")) {
    die("<h2 style='color:red;'>Error loading character set utf8mb4:</h2> " . htmlspecialchars($conn->error));
}
?>
