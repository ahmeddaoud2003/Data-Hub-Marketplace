<?php
/**
 * Database Configuration - PDO Connection
 * Data-Hub University Mini-Project
 */

class Database {
    private $host = 'localhost';
    private $db_name = 'data_hub';
    private $username = 'root';
    private $password = '';
    private $charset = 'utf8mb4';
    
    private $pdo;
    private static $instance = null;
    
    // Singleton pattern to ensure single connection
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset={$this->charset}";
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => false
        ];
        
        try {
            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            // Log error and return JSON response for API consistency
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Database connection failed',
                'error' => $e->getMessage()
            ]);
            exit;
        }
    }
    
    // Get PDO instance
    public function getConnection() {
        return $this->pdo;
    }
    
    // Prepare and execute query with error handling
    public function query($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Query execution failed',
                'error' => $e->getMessage()
            ]);
            exit;
        }
    }
    
    // Get last inserted ID
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }
    
    // Begin transaction
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }
    
    // Commit transaction
    public function commit() {
        return $this->pdo->commit();
    }
    
    // Rollback transaction
    public function rollBack() {
        return $this->pdo->rollBack();
    }
    
    // Prevent cloning of singleton instance
    private function __clone() {}
    
    // Prevent unserialization of singleton instance
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}
