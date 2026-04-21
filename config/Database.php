<?php
/**
 * Database Configuration and Connection using MySQLi
 */
class Database {
    private $host = 'localhost';
    private $db_name = 'lms';
    private $db_user = 'root';
    private $db_pass = '';
    private $connection;

    public function connect() {
        if ($this->connection instanceof mysqli) {
            return $this->connection; // đã kết nối
        }

        $this->connection = new mysqli(
            $this->host,
            $this->db_user,
            $this->db_pass,
            $this->db_name
        );

        if ($this->connection->connect_error) {
            throw new Exception("Kết nối thất bại: " . $this->connection->connect_error);
        }

        if (!$this->connection->set_charset("utf8mb4")) {
            throw new Exception("Lỗi set charset: " . $this->connection->error);
        }

        return $this->connection;
    }

    public function getConnection(): mysqli {
        return $this->connect();
    }

    public function disconnect() {
        if ($this->connection) {
            $this->connection->close();
            $this->connection = null;
        }
    }
}