<?php
class User {
    private $conn;

    public function __construct() {
        require_once "db_connect.php";
        $this->conn = $conn;
    }

    // Get user by ID
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Update user profile
    public function updateProfile($id, $name, $birthdate) {
        $stmt = $this->conn->prepare("UPDATE users SET name=?, birthdate=? WHERE id=?");
        $stmt->bind_param("ssi", $name, $birthdate, $id);
        return $stmt->execute();
    }
}
?>
