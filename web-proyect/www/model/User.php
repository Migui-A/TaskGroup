<?php
require_once __DIR__ . '/Database.php';

class User {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance();
    }

    public function login($email, $password) {
        $sql = "SELECT * FROM usuario WHERE email = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && $user['passwd'] === $password) {
            return $user;
        }
        return null;
    }
}
?>
