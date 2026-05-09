<?php
/**
 * User Model Class
 * Data-Hub University Mini-Project
 */

require_once __DIR__ . '/../config/db.php';

class User {
    private $db;
    private $table = 'users';
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // Register new user
    public function register($name, $email, $password, $role = 'client') {
        $sql = "INSERT INTO {$this->table} (name, email, password, role) VALUES (?, ?, ?, ?)";
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$name, $email, $hashedPassword, $role]);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Registration failed: " . $e->getMessage());
        }
    }
    
    // Login user
    public function login($email, $password) {
        $sql = "SELECT * FROM {$this->table} WHERE email = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                unset($user['password']); // Remove password from response
                return $user;
            }
            return false;
        } catch (PDOException $e) {
            throw new Exception("Login failed: " . $e->getMessage());
        }
    }
    
    // Get user by ID
    public function getById($id) {
        $sql = "SELECT id, name, email, role, created_at FROM {$this->table} WHERE id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Failed to get user: " . $e->getMessage());
        }
    }
    
    // Get all users (admin only)
    public function getAll() {
        $sql = "SELECT id, name, email, role, created_at FROM {$this->table} ORDER BY created_at DESC";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Failed to get users: " . $e->getMessage());
        }
    }
    
    // Update user
    public function update($id, $name, $email, $role = null) {
        if ($role) {
            $sql = "UPDATE {$this->table} SET name = ?, email = ?, role = ? WHERE id = ?";
            $params = [$name, $email, $role, $id];
        } else {
            $sql = "UPDATE {$this->table} SET name = ?, email = ? WHERE id = ?";
            $params = [$name, $email, $id];
        }
        
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            throw new Exception("Failed to update user: " . $e->getMessage());
        }
    }
    
    // Delete user (admin only)
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            throw new Exception("Failed to delete user: " . $e->getMessage());
        }
    }
    
    // Check if email exists
    public function emailExists($email, $excludeId = null) {
        if ($excludeId) {
            $sql = "SELECT id FROM {$this->table} WHERE email = ? AND id != ?";
            $params = [$email, $excludeId];
        } else {
            $sql = "SELECT id FROM {$this->table} WHERE email = ?";
            $params = [$email];
        }
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            throw new Exception("Failed to check email: " . $e->getMessage());
        }
    }
    
    // Get user statistics (admin dashboard)
    public function getStats() {
        $sql = "SELECT 
                    COUNT(*) as total_users,
                    COUNT(CASE WHEN role = 'client' THEN 1 END) as total_clients,
                    COUNT(CASE WHEN role = 'admin' THEN 1 END) as total_admins,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as new_users_this_month
                FROM {$this->table}";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Failed to get user stats: " . $e->getMessage());
        }
    }
}
