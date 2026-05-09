<?php
/**
 * Ticket Model Class (Data Cleaning Service)
 * Data-Hub University Mini-Project
 */

require_once __DIR__ . '/../config/db.php';

class Ticket {
    private $db;
    private $table = 'tickets_annotation';
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // Create new ticket
    public function create($userId, $description) {
        $sql = "INSERT INTO {$this->table} (user_id, description, status) VALUES (?, ?, 'pending')";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId, $description]);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Failed to create ticket: " . $e->getMessage());
        }
    }
    
    // Get ticket by ID
    public function getById($id) {
        $sql = "SELECT t.*, u.name as user_name, u.email as user_email
                FROM {$this->table} t
                LEFT JOIN users u ON t.user_id = u.id
                WHERE t.id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Failed to get ticket: " . $e->getMessage());
        }
    }
    
    // Get tickets by user
    public function getByUser($userId, $status = null, $limit = null, $offset = 0) {
        $sql = "SELECT * FROM {$this->table} WHERE user_id = ?";
        $params = [$userId];
        
        if ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY created_at DESC";
        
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
            throw new Exception("Failed to get user tickets: " . $e->getMessage());
        }
    }
    
    // Get all tickets (admin)
    public function getAll($status = null, $limit = null, $offset = 0) {
        $sql = "SELECT t.*, u.name as user_name, u.email as user_email
                FROM {$this->table} t
                LEFT JOIN users u ON t.user_id = u.id";
        
        $params = [];
        
        if ($status) {
            $sql .= " WHERE t.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY t.created_at DESC";
        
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
            throw new Exception("Failed to get tickets: " . $e->getMessage());
        }
    }
    
    // Update ticket status
    public function updateStatus($id, $status) {
        $sql = "UPDATE {$this->table} SET status = ? WHERE id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$status, $id]);
        } catch (PDOException $e) {
            throw new Exception("Failed to update ticket status: " . $e->getMessage());
        }
    }
    
    // Update ticket
    public function update($id, $description, $status) {
        $sql = "UPDATE {$this->table} SET description = ?, status = ? WHERE id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$description, $status, $id]);
        } catch (PDOException $e) {
            throw new Exception("Failed to update ticket: " . $e->getMessage());
        }
    }
    
    // Delete ticket
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            throw new Exception("Failed to delete ticket: " . $e->getMessage());
        }
    }
    
    // Get ticket statistics
    public function getStats() {
        $sql = "SELECT 
                    COUNT(*) as total_tickets,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_tickets,
                    COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_tickets,
                    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_tickets,
                    COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_tickets,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as tickets_this_month
                FROM {$this->table}";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Failed to get ticket stats: " . $e->getMessage());
        }
    }
    
    // Get tickets by status count
    public function getStatusCounts() {
        $sql = "SELECT status, COUNT(*) as count
                FROM {$this->table}
                GROUP BY status
                ORDER BY count DESC";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Failed to get status counts: " . $e->getMessage());
        }
    }
}
