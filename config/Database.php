<?php
if (!class_exists('Database')) {
    class Database {
        public $conn;
        public function getConnection() {
            $local = __DIR__ . '/local.php';
            if (is_file($local)) require_once $local;
            $dsn = getenv('DB_DSN') ?: 'mysql:host=' . (getenv('DB_HOST') ?: 'localhost') . ';dbname=' . (getenv('DB_NAME') ?: 'hostel_db') . ';charset=utf8mb4';
            $this->conn = new PDO($dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASSWORD') ?: '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            return $this->conn;
        }
    }
}