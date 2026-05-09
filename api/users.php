<?php
/**
 * Users Management API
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

require_once __DIR__ . '/../models/User.php';

// Start session for authentication
session_start();

$user = new User();
$response = ['success' => false, 'message' => ''];

try {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'list':
            handleListUsers($user);
            break;
            
        case 'get':
            handleGetUser($user);
            break;
            
        case 'update':
            handleUpdateUser($user);
            break;
            
        case 'promote':
            handlePromoteUser($user);
            break;
            
        case 'demote':
            handleDemoteUser($user);
            break;
            
        case 'delete':
            handleDeleteUser($user);
            break;
            
        case 'stats':
            handleUserStats($user);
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

function handleListUsers($user) {
    global $response;
    
    // Check if user is admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        $response['message'] = 'Admin access required';
        echo json_encode($response);
        return;
    }
    
    $users = $user->getAll();
    
    $response['success'] = true;
    $response['message'] = 'Users retrieved successfully';
    $response['data'] = $users;
    http_response_code(200);
    
    echo json_encode($response);
}

function handleGetUser($user) {
    global $response;
    
    // Check if user is admin or requesting own profile
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        $response['message'] = 'Authentication required';
        echo json_encode($response);
        return;
    }
    
    $id = $_GET['id'] ?? $_SESSION['user_id'];
    
    // Non-admin users can only access their own profile
    if ($_SESSION['user_role'] !== 'admin' && $id != $_SESSION['user_id']) {
        http_response_code(403);
        $response['message'] = 'Access denied';
        echo json_encode($response);
        return;
    }
    
    $userData = $user->getById($id);
    
    if ($userData) {
        $response['success'] = true;
        $response['message'] = 'User retrieved successfully';
        $response['data'] = $userData;
        http_response_code(200);
    } else {
        http_response_code(404);
        $response['message'] = 'User not found';
    }
    
    echo json_encode($response);
}

function handleUpdateUser($user) {
    global $response;
    
    // Check if user is admin or updating own profile
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        $response['message'] = 'Authentication required';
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
    
    if (!$data || !isset($data['id']) || !isset($data['name']) || !isset($data['email'])) {
        http_response_code(400);
        $response['message'] = 'User ID, name, and email are required';
        echo json_encode($response);
        return;
    }
    
    $id = intval($data['id']);
    $name = trim($data['name']);
    $email = trim($data['email']);
    $role = $data['role'] ?? null;
    
    // Non-admin users can only update their own profile and cannot change role
    if ($_SESSION['user_role'] !== 'admin') {
        if ($id != $_SESSION['user_id']) {
            http_response_code(403);
            $response['message'] = 'Access denied';
            echo json_encode($response);
            return;
        }
        $role = null; // Prevent role change by non-admin users
    }
    
    if (empty($name) || empty($email) || $id <= 0) {
        http_response_code(400);
        $response['message'] = 'Invalid input data';
        echo json_encode($response);
        return;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        $response['message'] = 'Invalid email format';
        echo json_encode($response);
        return;
    }
    
    // Check if email already exists (excluding current user)
    if ($user->emailExists($email, $id)) {
        http_response_code(409);
        $response['message'] = 'Email already exists';
        echo json_encode($response);
        return;
    }
    
    $result = $user->update($id, $name, $email, $role);
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'User updated successfully';
        http_response_code(200);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to update user';
    }
    
    echo json_encode($response);
}

function handlePromoteUser($user) {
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
    
    if (!$data || !isset($data['id'])) {
        http_response_code(400);
        $response['message'] = 'User ID is required';
        echo json_encode($response);
        return;
    }
    
    $id = intval($data['id']);
    
    // Prevent self-promotion/demotion
    if ($id == $_SESSION['user_id']) {
        http_response_code(400);
        $response['message'] = 'Cannot modify your own role';
        echo json_encode($response);
        return;
    }
    
    // Get current user data
    $userData = $user->getById($id);
    if (!$userData) {
        http_response_code(404);
        $response['message'] = 'User not found';
        echo json_encode($response);
        return;
    }
    
    // Check if user is already admin
    if ($userData['role'] === 'admin') {
        http_response_code(400);
        $response['message'] = 'User is already an admin';
        echo json_encode($response);
        return;
    }
    
    $result = $user->update($id, $userData['name'], $userData['email'], 'admin');
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'User promoted to admin successfully';
        http_response_code(200);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to promote user';
    }
    
    echo json_encode($response);
}

function handleDemoteUser($user) {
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
    
    if (!$data || !isset($data['id'])) {
        http_response_code(400);
        $response['message'] = 'User ID is required';
        echo json_encode($response);
        return;
    }
    
    $id = intval($data['id']);
    
    // Prevent self-promotion/demotion
    if ($id == $_SESSION['user_id']) {
        http_response_code(400);
        $response['message'] = 'Cannot modify your own role';
        echo json_encode($response);
        return;
    }
    
    // Get current user data
    $userData = $user->getById($id);
    if (!$userData) {
        http_response_code(404);
        $response['message'] = 'User not found';
        echo json_encode($response);
        return;
    }
    
    // Check if user is already client
    if ($userData['role'] === 'client') {
        http_response_code(400);
        $response['message'] = 'User is already a client';
        echo json_encode($response);
        return;
    }
    
    $result = $user->update($id, $userData['name'], $userData['email'], 'client');
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'User demoted to client successfully';
        http_response_code(200);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to demote user';
    }
    
    echo json_encode($response);
}

function handleDeleteUser($user) {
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
        $response['message'] = 'User ID is required';
        echo json_encode($response);
        return;
    }
    
    // Prevent self-deletion
    if ($id == $_SESSION['user_id']) {
        http_response_code(400);
        $response['message'] = 'Cannot delete your own account';
        echo json_encode($response);
        return;
    }
    
    $result = $user->delete($id);
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'User deleted successfully';
        http_response_code(200);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to delete user';
    }
    
    echo json_encode($response);
}

function handleUserStats($user) {
    global $response;
    
    // Check if user is admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        $response['message'] = 'Admin access required';
        echo json_encode($response);
        return;
    }
    
    $stats = $user->getStats();
    
    $response['success'] = true;
    $response['message'] = 'User statistics retrieved successfully';
    $response['data'] = $stats;
    http_response_code(200);
    
    echo json_encode($response);
}
?>
