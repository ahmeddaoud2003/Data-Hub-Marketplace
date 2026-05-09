<?php
/**
 * Dataset Model Class
 * Data-Hub University Mini-Project
 */

require_once __DIR__ . '/../config/db.php';

class Dataset {
    private $db;
    private $table = 'datasets';
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // Create new dataset
    public function create($title, $description, $price, $filePath, $categoryId, $adminId) {
        $sql = "INSERT INTO {$this->table} (title, description, price, file_path, category_id, admin_id) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$title, $description, $price, $filePath, $categoryId, $adminId]);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Failed to create dataset: " . $e->getMessage());
        }
    }
    
    // Get dataset by ID
    public function getById($id) {
        $sql = "SELECT d.*, c.name as category_name, u.name as admin_name 
                FROM {$this->table} d 
                LEFT JOIN categories c ON d.category_id = c.id 
                LEFT JOIN users u ON d.admin_id = u.id 
                WHERE d.id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Failed to get dataset: " . $e->getMessage());
        }
    }
    
    // Get all datasets with filtering
    public function getAll($categoryId = null, $minPrice = null, $maxPrice = null, $search = null, $limit = null, $offset = 0) {
        $sql = "SELECT d.*, c.name as category_name, u.name as admin_name 
                FROM {$this->table} d 
                LEFT JOIN categories c ON d.category_id = c.id 
                LEFT JOIN users u ON d.admin_id = u.id 
                WHERE 1=1";
        
        $params = [];
        
        if ($categoryId) {
            $sql .= " AND d.category_id = ?";
            $params[] = $categoryId;
        }
        
        if ($minPrice !== null) {
            $sql .= " AND d.price >= ?";
            $params[] = $minPrice;
        }
        
        if ($maxPrice !== null) {
            $sql .= " AND d.price <= ?";
            $params[] = $maxPrice;
        }
        
        if ($search) {
            $sql .= " AND (d.title LIKE ? OR d.description LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        $sql .= " ORDER BY d.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Failed to get datasets: " . $e->getMessage());
        }
    }
    
    // Update dataset
    public function update($id, $title, $description, $price, $categoryId) {
        $sql = "UPDATE {$this->table} SET title = ?, description = ?, price = ?, category_id = ? WHERE id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$title, $description, $price, $categoryId, $id]);
        } catch (PDOException $e) {
            throw new Exception("Failed to update dataset: " . $e->getMessage());
        }
    }
    
    // Update dataset file
    public function updateFile($id, $filePath) {
        $sql = "UPDATE {$this->table} SET file_path = ? WHERE id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$filePath, $id]);
        } catch (PDOException $e) {
            throw new Exception("Failed to update dataset file: " . $e->getMessage());
        }
    }
    
    // Delete dataset
    public function delete($id) {
        // First get the dataset to remove the file
        $dataset = $this->getById($id);
        
        $sql = "DELETE FROM {$this->table} WHERE id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([$id]);
            
            // Remove file if deletion was successful
            if ($result && $dataset && file_exists($dataset['file_path'])) {
                unlink($dataset['file_path']);
            }
            
            return $result;
        } catch (PDOException $e) {
            throw new Exception("Failed to delete dataset: " . $e->getMessage());
        }
    }
    
    // Get datasets by admin
    public function getByAdmin($adminId) {
        $sql = "SELECT d.*, c.name as category_name 
                FROM {$this->table} d 
                LEFT JOIN categories c ON d.category_id = c.id 
                WHERE d.admin_id = ? 
                ORDER BY d.created_at DESC";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$adminId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Failed to get admin datasets: " . $e->getMessage());
        }
    }
    
    // Get dataset statistics
    public function getStats() {
        $sql = "SELECT 
                    COUNT(*) as total_datasets,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as new_datasets_this_month,
                    AVG(price) as average_price,
                    MIN(price) as min_price,
                    MAX(price) as max_price,
                    SUM(price) as total_value
                FROM {$this->table}";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Failed to get dataset stats: " . $e->getMessage());
        }
    }
    
    // Get popular datasets (most ordered)
    public function getPopular($limit = 5) {
        $sql = "SELECT d.*, c.name as category_name, COUNT(oi.id) as order_count
                FROM {$this->table} d
                LEFT JOIN order_items oi ON d.id = oi.dataset_id
                LEFT JOIN categories c ON d.category_id = c.id
                GROUP BY d.id
                ORDER BY order_count DESC, d.created_at DESC
                LIMIT ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Failed to get popular datasets: " . $e->getMessage());
        }
    }
    
    // Search datasets
    public function search($query, $limit = 10) {
        $sql = "SELECT d.*, c.name as category_name, u.name as admin_name
                FROM {$this->table} d 
                LEFT JOIN categories c ON d.category_id = c.id 
                LEFT JOIN users u ON d.admin_id = u.id 
                WHERE d.title LIKE ? OR d.description LIKE ? OR c.name LIKE ?
                ORDER BY d.created_at DESC
                LIMIT ?";
        
        $searchTerm = "%$query%";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Failed to search datasets: " . $e->getMessage());
        }
    }
}
