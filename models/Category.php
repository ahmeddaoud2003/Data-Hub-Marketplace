<?php
/**
 * Category Model Class
 * Data-Hub University Mini-Project
 */

require_once __DIR__ . '/../config/db.php';

class Category {
    private $db;
    private $table = 'categories';
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // Create new category
    public function create($name, $description) {
        $sql = "INSERT INTO {$this->table} (name, description) VALUES (?, ?)";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$name, $description]);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Failed to create category: " . $e->getMessage());
        }
    }
    
    // Get all categories
    public function getAll() {
        $sql = "SELECT c.*, COUNT(d.id) as dataset_count 
                FROM {$this->table} c 
                LEFT JOIN datasets d ON c.id = d.category_id 
                GROUP BY c.id 
                ORDER BY c.name";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Failed to get categories: " . $e->getMessage());
        }
    }
    
    // Get category by ID
    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Failed to get category: " . $e->getMessage());
        }
    }
    
    // Update category
    public function update($id, $name, $description) {
        $sql = "UPDATE {$this->table} SET name = ?, description = ? WHERE id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$name, $description, $id]);
        } catch (PDOException $e) {
            throw new Exception("Failed to update category: " . $e->getMessage());
        }
    }
    
    // Delete category
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            throw new Exception("Failed to delete category: " . $e->getMessage());
        }
    }
    
    // Check if category name exists
    public function nameExists($name, $excludeId = null) {
        if ($excludeId) {
            $sql = "SELECT id FROM {$this->table} WHERE name = ? AND id != ?";
            $params = [$name, $excludeId];
        } else {
            $sql = "SELECT id FROM {$this->table} WHERE name = ?";
            $params = [$name];
        }
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            throw new Exception("Failed to check category name: " . $e->getMessage());
        }
    }
}
