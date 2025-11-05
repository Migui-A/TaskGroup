<?php
class Database {
    private static $instance = null;
    private $conn;

    private $host = "localhost";
    private $user = "admin";
    private $pass = "adminpass";
    private $dbname = "taskgroup";

    private function __construct() {
        $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->dbname);

        if ($this->conn->connect_error) {
            die("❌ Error de conexión: " . $this->conn->connect_error);
        }
    }

    public static function getInstance() {
        if (!self::$instance) {
            self::$instance = new Database();
        }
        return self::$instance->conn;
    }
}
?>
