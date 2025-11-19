<?php
class NotificationSystem {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    // 1. In-App Notification
    public function notify($userId, $type, $title, $message) {
        $stmt = $this->conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $userId, $type, $title, $message);
        $stmt->execute();
    }

    // 2. Email Notification
    public function sendEmail($toEmail, $subject, $templateName, $placeholders = []) {
        // Define template path
        $templatePath = __DIR__ . "/email_templates/" . $templateName . ".html";
        
        // Default body
        $body = "Notification: $subject"; 

        if (file_exists($templatePath)) {
            $body = file_get_contents($templatePath);
            foreach ($placeholders as $key => $value) {
                $body = str_replace("{" . $key . "}", $value, $body);
            }
        } else {
             // Fallback if template missing
             foreach($placeholders as $k=>$v) $body .= "\n$k: $v";
        }

        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: Hawak Kamay <no-reply@hawakkamay.local>" . "\r\n";

        $sent = @mail($toEmail, $subject, $body, $headers);
        
        // Log it
        $status = $sent ? 'sent' : 'failed';
        $stmt = $this->conn->prepare("INSERT INTO email_logs (recipient_email, subject, status) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $toEmail, $subject, $status);
        $stmt->execute();
    }

    // 3. Notify Admins
    public function notifyAdmins($type, $title, $message) {
        $res = $this->conn->query("SELECT id FROM users WHERE role='admin'");
        while($row = $res->fetch_assoc()){
            $this->notify($row['id'], $type, $title, $message);
        }
    }
}
?>