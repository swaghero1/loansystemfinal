<?php
require_once "db_connect.php";

class Loan {
    private $conn;

    public function __construct() {
        global $conn;
        $this->conn = $conn;
    }

    // Fetch all loans (for admin)
    public function getAllLoans() {
        $stmt = $this->conn->prepare("SELECT loan.*, users.name, users.email FROM loan 
                                      JOIN users ON loan.user_id = users.id 
                                      ORDER BY loan.created_at DESC");
        $stmt->execute();
        return $stmt->get_result();
    }

    // Fetch loans by user ID
    public function getByUserId($user_id) {
        $stmt = $this->conn->prepare("SELECT * FROM loan WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result();
    }

    // Approve loan
    public function approveLoan($loan_id) {
        $stmt = $this->conn->prepare("UPDATE loan SET status = 'approved' WHERE id = ?");
        $stmt->bind_param("i", $loan_id);
        return $stmt->execute();
    }

    // Reject loan with reason
    public function rejectLoan($loan_id, $reason = 'No reason provided') {
        $stmt = $this->conn->prepare("UPDATE loan SET status = 'rejected', rejection_reason = ? WHERE id = ?");
        $stmt->bind_param("si", $reason, $loan_id);
        return $stmt->execute();
    }

    // Fetch single loan by ID
    public function getById($loan_id) {
        $stmt = $this->conn->prepare("SELECT * FROM loan WHERE id = ?");
        $stmt->bind_param("i", $loan_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}
