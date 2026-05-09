<?php
/**
 * Tickets API (Data Cleaning Service)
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

require_once __DIR__ . '/../models/Ticket.php';

// Start session for authentication
session_start();

$ticket = new Ticket();
$response = ['success' => false, 'message' => ''];

try {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'create':
            handleCreateTicket($ticket);
            break;
            
        case 'list':
            handleListTickets($ticket);
            break;
            
        case 'get':
            handleGetTicket($ticket);
            break;
            
        case 'update':
            handleUpdateTicket($ticket);
            break;
            
        case 'update_status':
            handleUpdateStatus($ticket);
            break;
            
        case 'delete':
            handleDeleteTicket($ticket);
            break;
            
        case 'user_tickets':
            handleUserTickets($ticket);
            break;
            
        case 'stats':
            handleTicketStats($ticket);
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

function handleCreateTicket($ticket) {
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
    
    if (!$data || !isset($data['description'])) {
        http_response_code(400);
        $response['message'] = 'Description is required';
        echo json_encode($response);
        return;
    }
    
    $userId = $_SESSION['user_id'];
    $description = trim($data['description']);
    
    if (empty($description)) {
        http_response_code(400);
        $response['message'] = 'Description cannot be empty';
        echo json_encode($response);
        return;
    }
    
    if (strlen($description) < 10) {
        http_response_code(400);
        $response['message'] = 'Description must be at least 10 characters long';
        echo json_encode($response);
        return;
    }
    
    $ticketId = $ticket->create($userId, $description);
    
    if ($ticketId) {
        $response['success'] = true;
        $response['message'] = 'Ticket created successfully';
        $response['ticket_id'] = $ticketId;
        http_response_code(201);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to create ticket';
    }
    
    echo json_encode($response);
}

function handleListTickets($ticket) {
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
    
    $tickets = $ticket->getAll($status, $limit, $offset);
    
    $response['success'] = true;
    $response['message'] = 'Tickets retrieved successfully';
    $response['data'] = $tickets;
    http_response_code(200);
    
    echo json_encode($response);
}

function handleGetTicket($ticket) {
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
        $response['message'] = 'Ticket ID is required';
        echo json_encode($response);
        return;
    }
    
    $ticketData = $ticket->getById($id);
    
    if ($ticketData) {
        // Check if user owns this ticket or is admin
        if ($ticketData['user_id'] != $_SESSION['user_id'] && $_SESSION['user_role'] !== 'admin') {
            http_response_code(403);
            $response['message'] = 'Access denied';
            echo json_encode($response);
            return;
        }
        
        $response['success'] = true;
        $response['message'] = 'Ticket retrieved successfully';
        $response['data'] = $ticketData;
        http_response_code(200);
    } else {
        http_response_code(404);
        $response['message'] = 'Ticket not found';
    }
    
    echo json_encode($response);
}

function handleUpdateTicket($ticket) {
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
    
    if (!$data || !isset($data['id']) || !isset($data['description']) || !isset($data['status'])) {
        http_response_code(400);
        $response['message'] = 'Ticket ID, description, and status are required';
        echo json_encode($response);
        return;
    }
    
    $id = intval($data['id']);
    $description = trim($data['description']);
    $status = $data['status'];
    
    $validStatuses = ['pending', 'in_progress', 'completed', 'cancelled'];
    if (!in_array($status, $validStatuses)) {
        http_response_code(400);
        $response['message'] = 'Invalid status. Valid statuses: ' . implode(', ', $validStatuses);
        echo json_encode($response);
        return;
    }
    
    if (empty($description)) {
        http_response_code(400);
        $response['message'] = 'Description cannot be empty';
        echo json_encode($response);
        return;
    }
    
    $result = $ticket->update($id, $description, $status);
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'Ticket updated successfully';
        http_response_code(200);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to update ticket';
    }
    
    echo json_encode($response);
}

function handleUpdateStatus($ticket) {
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
        $response['message'] = 'Ticket ID and status are required';
        echo json_encode($response);
        return;
    }
    
    $id = intval($data['id']);
    $status = $data['status'];
    
    $validStatuses = ['pending', 'in_progress', 'completed', 'cancelled'];
    if (!in_array($status, $validStatuses)) {
        http_response_code(400);
        $response['message'] = 'Invalid status. Valid statuses: ' . implode(', ', $validStatuses);
        echo json_encode($response);
        return;
    }
    
    $result = $ticket->updateStatus($id, $status);
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'Ticket status updated successfully';
        http_response_code(200);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to update ticket status';
    }
    
    echo json_encode($response);
}

function handleDeleteTicket($ticket) {
    global $response;
    
    // Check if user is admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        $response['message'] = 'Admin access required';
        echo json_encode($response);
        return;
    }
    
    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
        http_response_code(405);
        $response['message'] = 'Method not allowed';
        echo json_encode($response);
        return;
    }
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        $response['message'] = 'Ticket ID is required';
        echo json_encode($response);
        return;
    }
    
    $result = $ticket->delete($id);
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'Ticket deleted successfully';
        http_response_code(200);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to delete ticket';
    }
    
    echo json_encode($response);
}

function handleUserTickets($ticket) {
    global $response;
    
    // Check if user is authenticated
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        $response['message'] = 'Authentication required';
        echo json_encode($response);
        return;
    }
    
    $userId = $_SESSION['user_id'];
    $status = $_GET['status'] ?? null;
    $limit = $_GET['limit'] ?? 20;
    $offset = $_GET['offset'] ?? 0;
    
    $tickets = $ticket->getByUser($userId, $status, $limit, $offset);
    
    $response['success'] = true;
    $response['message'] = 'User tickets retrieved successfully';
    $response['data'] = $tickets;
    http_response_code(200);
    
    echo json_encode($response);
}

function handleTicketStats($ticket) {
    global $response;
    
    // Check if user is admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        $response['message'] = 'Admin access required';
        echo json_encode($response);
        return;
    }
    
    $stats = $ticket->getStats();
    
    $response['success'] = true;
    $response['message'] = 'Ticket statistics retrieved successfully';
    $response['data'] = $stats;
    http_response_code(200);
    
    echo json_encode($response);
}
?>
