<?php
/**
 * Order Model Class
 * Data-Hub University Mini-Project
 */

require_once __DIR__ . '/../config/db.php';

class Order {
    private $db;
    private $table = 'orders';
    private $itemsTable = 'order_items';
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // Create new order with items
    public function create($userId, $items) {
        try {
            $this->db->beginTransaction();
            
            // Calculate total amount
            $totalAmount = 0;
            foreach ($items as $item) {
                $totalAmount += $item['price'];
            }
            
            // Insert order
            $sql = "INSERT INTO {$this->table} (user_id, total_amount, status) VALUES (?, ?, 'pending')";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId, $totalAmount]);
            $orderId = $this->db->lastInsertId();
            
            // Insert order items
            $itemSql = "INSERT INTO {$this->itemsTable} (order_id, dataset_id, price) VALUES (?, ?, ?)";
            $itemStmt = $this->db->prepare($itemSql);
            
            foreach ($items as $item) {
                $itemStmt->execute([$orderId, $item['dataset_id'], $item['price']]);
            }
            
            $this->db->commit();
            return $orderId;
            
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Failed to create order: " . $e->getMessage());
        }
    }
    
    // Get order by ID with items
    public function getById($id) {
        $sql = "SELECT o.*, u.name as user_name, u.email as user_email
                FROM {$this->table} o
                LEFT JOIN users u ON o.user_id = u.id
                WHERE o.id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            $order = $stmt->fetch();
            
            if ($order) {
                // Get order items
                $itemsSql = "SELECT oi.*, d.title as dataset_title, d.description as dataset_description
                            FROM {$this->itemsTable} oi
                            LEFT JOIN datasets d ON oi.dataset_id = d.id
                            WHERE oi.order_id = ?";
                $itemsStmt = $this->db->prepare($itemsSql);
                $itemsStmt->execute([$id]);
                $order['items'] = $itemsStmt->fetchAll();
            }
            
            return $order;
        } catch (PDOException $e) {
            throw new Exception("Failed to get order: " . $e->getMessage());
        }
    }
    
    // Get orders by user with items and dataset details
    public function getByUser($userId, $limit = null, $offset = 0) {
        $sql = "SELECT o.*, COUNT(oi.id) as item_count
                FROM {$this->table} o
                LEFT JOIN {$this->itemsTable} oi ON o.id = oi.order_id
                WHERE o.user_id = ?
                GROUP BY o.id
                ORDER BY o.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT ? OFFSET ?";
            $params = [$userId, $limit, $offset];
        } else {
            $params = [$userId];
        }
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $orders = $stmt->fetchAll();
            
            // Get items for each order with dataset details
            foreach ($orders as &$order) {
                $itemsSql = "SELECT oi.*, d.title as dataset_title, d.description as dataset_description, d.file_path as dataset_file
                            FROM {$this->itemsTable} oi
                            LEFT JOIN datasets d ON oi.dataset_id = d.id
                            WHERE oi.order_id = ?";
                $itemsStmt = $this->db->prepare($itemsSql);
                $itemsStmt->execute([$order['id']]);
                $order['items'] = $itemsStmt->fetchAll();
            }
            
            return $orders;
        } catch (PDOException $e) {
            throw new Exception("Failed to get user orders: " . $e->getMessage());
        }
    }
    
    // Get all orders (admin)
    public function getAll($status = null, $limit = null, $offset = 0) {
        $sql = "SELECT o.*, u.name as user_name, u.email as user_email, COUNT(oi.id) as item_count
                FROM {$this->table} o
                LEFT JOIN users u ON o.user_id = u.id
                LEFT JOIN {$this->itemsTable} oi ON o.id = oi.order_id";
        
        $params = [];
        
        if ($status) {
            $sql .= " WHERE o.status = ?";
            $params[] = $status;
        }
        
        $sql .= " GROUP BY o.id ORDER BY o.created_at DESC";
        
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
            throw new Exception("Failed to get orders: " . $e->getMessage());
        }
    }
    
    // Update order status
    public function updateStatus($id, $status) {
        $sql = "UPDATE {$this->table} SET status = ? WHERE id = ?";
        
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$status, $id]);
        } catch (PDOException $e) {
            throw new Exception("Failed to update order status: " . $e->getMessage());
        }
    }
    
    // Get order statistics
    public function getStats() {
        $sql = "SELECT 
                    COUNT(*) as total_orders,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders,
                    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_orders,
                    COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_orders,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as orders_this_month,
                    SUM(total_amount) as total_revenue,
                    AVG(total_amount) as average_order_value
                FROM {$this->table}";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetch();
        } catch (PDOException $e) {
            throw new Exception("Failed to get order stats: " . $e->getMessage());
        }
    }
    
    // Get monthly revenue (last 12 months)
    public function getMonthlyRevenue() {
        $sql = "SELECT 
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    COUNT(*) as order_count,
                    SUM(total_amount) as revenue
                FROM {$this->table}
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                ORDER BY month ASC";
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            throw new Exception("Failed to get monthly revenue: " . $e->getMessage());
        }
    }
}
