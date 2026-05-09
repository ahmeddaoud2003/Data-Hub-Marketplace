<?php
/**
 * Orders API
 * Data-Hub University Mini-Project
 * Returns JSON responses only
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Dataset.php';

// Start session for authentication
session_start();

$order = new Order();
$dataset = new Dataset();
$response = ['success' => false, 'message' => ''];

try {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'create':
            handleCreateOrder($order, $dataset);
            break;
            
        case 'list':
            handleListOrders($order);
            break;
            
        case 'get':
            handleGetOrder($order);
            break;
            
        case 'update_status':
            handleUpdateStatus($order);
            break;
            
        case 'user_orders':
            handleUserOrders($order);
            break;
            
        case 'stats':
            handleOrderStats($order);
            break;
            
        case 'monthly_revenue':
            handleMonthlyRevenue($order);
            break;
            
        default:
            http_response_code(400);
            $response['message'] = 'Invalid action';
            echo json_encode($response);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    $response['message'] = $e->getMessage();
    echo json_encode($response);
}

function handleCreateOrder($order, $dataset) {
    global $response;
    
    // Check if user is authenticated
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        $response['message'] = 'Authentication required';
        echo json_encode($response);
        return;
    }
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        $response['message'] = 'Method not allowed';
        echo json_encode($response);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['items']) || !is_array($data['items']) || empty($data['items'])) {
        http_response_code(400);
        $response['message'] = 'Order items are required';
        echo json_encode($response);
        return;
    }
    
    $userId = $_SESSION['user_id'];
    $items = [];
    
    // Validate each item and get current prices
    foreach ($data['items'] as $item) {
        if (!isset($item['dataset_id'])) {
            http_response_code(400);
            $response['message'] = 'Dataset ID is required for each item';
            echo json_encode($response);
            return;
        }
        
        $datasetData = $dataset->getById($item['dataset_id']);
        
        if (!$datasetData) {
            http_response_code(404);
            $response['message'] = 'Dataset not found: ' . $item['dataset_id'];
            echo json_encode($response);
            return;
        }
        
        $items[] = [
            'dataset_id' => $item['dataset_id'],
            'price' => $datasetData['price']
        ];
    }
    
    $orderId = $order->create($userId, $items);
    
    if ($orderId) {
        $response['success'] = true;
        $response['message'] = 'Order created successfully';
        $response['order_id'] = $orderId;
        http_response_code(201);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to create order';
    }
    
    echo json_encode($response);
}

function handleListOrders($order) {
    global $response;
    
    // Check if user is admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        $response['message'] = 'Admin access required';
        echo json_encode($response);
        return;
    }
    
    $status = $_GET['status'] ?? null;
    $limit = $_GET['limit'] ?? 20;
    $offset = $_GET['offset'] ?? 0;
    
    $orders = $order->getAll($status, $limit, $offset);
    
    $response['success'] = true;
    $response['message'] = 'Orders retrieved successfully';
    $response['data'] = $orders;
    http_response_code(200);
    
    echo json_encode($response);
}

function handleGetOrder($order) {
    global $response;
    
    // Check if user is authenticated
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        $response['message'] = 'Authentication required';
        echo json_encode($response);
        return;
    }
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        $response['message'] = 'Order ID is required';
        echo json_encode($response);
        return;
    }
    
    $orderData = $order->getById($id);
    
    if ($orderData) {
        // Check if user owns this order or is admin
        if ($orderData['user_id'] != $_SESSION['user_id'] && $_SESSION['user_role'] !== 'admin') {
            http_response_code(403);
            $response['message'] = 'Access denied';
            echo json_encode($response);
            return;
        }
        
        $response['success'] = true;
        $response['message'] = 'Order retrieved successfully';
        $response['data'] = $orderData;
        http_response_code(200);
    } else {
        http_response_code(404);
        $response['message'] = 'Order not found';
    }
    
    echo json_encode($response);
}

function handleUpdateStatus($order) {
    global $response;
    
    // Check if user is admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        $response['message'] = 'Admin access required';
        echo json_encode($response);
        return;
    }
    
    if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
        http_response_code(405);
        $response['message'] = 'Method not allowed';
        echo json_encode($response);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['id']) || !isset($data['status'])) {
        http_response_code(400);
        $response['message'] = 'Order ID and status are required';
        echo json_encode($response);
        return;
    }
    
    $id = intval($data['id']);
    $status = $data['status'];
    
    $validStatuses = ['pending', 'completed', 'cancelled'];
    if (!in_array($status, $validStatuses)) {
        http_response_code(400);
        $response['message'] = 'Invalid status. Valid statuses: ' . implode(', ', $validStatuses);
        echo json_encode($response);
        return;
    }
    
    $result = $order->updateStatus($id, $status);
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'Order status updated successfully';
        http_response_code(200);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to update order status';
    }
    
    echo json_encode($response);
}

function handleUserOrders($order) {
    global $response;
    
    // Check if user is authenticated
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        $response['message'] = 'Authentication required';
        echo json_encode($response);
        return;
    }
    
    $userId = $_SESSION['user_id'];
    $limit = $_GET['limit'] ?? 20;
    $offset = $_GET['offset'] ?? 0;
    
    $orders = $order->getByUser($userId, $limit, $offset);
    
    $response['success'] = true;
    $response['message'] = 'User orders retrieved successfully';
    $response['data'] = $orders;
    http_response_code(200);
    
    echo json_encode($response);
}

function handleOrderStats($order) {
    global $response;
    
    // Check if user is admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        $response['message'] = 'Admin access required';
        echo json_encode($response);
        return;
    }
    
    $stats = $order->getStats();
    
    $response['success'] = true;
    $response['message'] = 'Order statistics retrieved successfully';
    $response['data'] = $stats;
    http_response_code(200);
    
    echo json_encode($response);
}

function handleMonthlyRevenue($order) {
    global $response;
    
    // Check if user is admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        $response['message'] = 'Admin access required';
        echo json_encode($response);
        return;
    }
    
    $revenue = $order->getMonthlyRevenue();
    
    $response['success'] = true;
    $response['message'] = 'Monthly revenue retrieved successfully';
    $response['data'] = $revenue;
    http_response_code(200);
    
    echo json_encode($response);
}
?>
