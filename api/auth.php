<?php
/**
 * Authentication API
 * Data-Hub University Mini-Project
 * Returns JSON responses only
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if (realpath(__FILE__) !== realpath($_SERVER['SCRIPT_FILENAME'])) {
    return;
}

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../models/User.php';

// Start session for user authentication
session_start();

$user = new User();
$response = ['success' => false, 'message' => ''];

try {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'register':
            handleRegister($user);
            break;
            
        case 'login':
            handleLogin($user);
            break;
            
        case 'logout':
            handleLogout();
            break;
            
        case 'check':
            handleCheckAuth();
            break;
            
        case 'profile':
            handleProfile($user);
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

function handleRegister($user) {
    global $response;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        $response['message'] = 'Method not allowed';
        echo json_encode($response);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['name']) || !isset($data['email']) || !isset($data['password'])) {
        http_response_code(400);
        $response['message'] = 'Missing required fields';
        echo json_encode($response);
        return;
    }
    
    // Validate input
    $name = trim($data['name']);
    $email = trim($data['email']);
    $password = $data['password'];
    
    if (empty($name) || empty($email) || empty($password)) {
        http_response_code(400);
        $response['message'] = 'All fields are required';
        echo json_encode($response);
        return;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        $response['message'] = 'Invalid email format';
        echo json_encode($response);
        return;
    }
    
    if (strlen($password) < 6) {
        http_response_code(400);
        $response['message'] = 'Password must be at least 6 characters';
        echo json_encode($response);
        return;
    }
    
    // Check if email already exists
    if ($user->emailExists($email)) {
        http_response_code(409);
        $response['message'] = 'Email already exists';
        echo json_encode($response);
        return;
    }
    
    // Register user
    $userId = $user->register($name, $email, $password);
    
    if ($userId) {
        $response['success'] = true;
        $response['message'] = 'Registration successful';
        $response['user_id'] = $userId;
        http_response_code(201);
    } else {
        http_response_code(500);
        $response['message'] = 'Registration failed';
    }
    
    echo json_encode($response);
}

function handleLogin($user) {
    global $response;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        $response['message'] = 'Method not allowed';
        echo json_encode($response);
        return;
    }
    
    // Get JSON input
    $jsonInput = file_get_contents('php://input');
    $data = json_decode($jsonInput, true);
    
    // Debug: Log the raw input (remove in production)
    error_log("Raw JSON input: " . $jsonInput);
    error_log("Decoded data: " . print_r($data, true));
    
    if (!$data || !isset($data['email']) || !isset($data['password'])) {
        http_response_code(400);
        $response['message'] = 'Missing email or password';
        echo json_encode($response);
        return;
    }
    
    $email = trim($data['email']);
    $password = $data['password'];
    
    if (empty($email) || empty($password)) {
        http_response_code(400);
        $response['message'] = 'Email and password are required';
        echo json_encode($response);
        return;
    }
    
    $userData = $user->login($email, $password);
    
    if ($userData) {
        $_SESSION['user_id'] = $userData['id'];
        $_SESSION['user_role'] = $userData['role'];
        $_SESSION['user_name'] = $userData['name'];
        
        $response['success'] = true;
        $response['message'] = 'Login successful';
        $response['user'] = $userData;
        http_response_code(200);
    } else {
        http_response_code(401);
        $response['message'] = 'Invalid email or password';
    }
    
    echo json_encode($response);
}

function handleLogout() {
    global $response;
    
    session_destroy();
    
    $response['success'] = true;
    $response['message'] = 'Logout successful';
    http_response_code(200);
    
    echo json_encode($response);
}

function handleCheckAuth() {
    global $response;
    
    if (isset($_SESSION['user_id'])) {
        $response['success'] = true;
        $response['message'] = 'User is authenticated';
        $response['user'] = [
            'id' => $_SESSION['user_id'],
            'role' => $_SESSION['user_role'],
            'name' => $_SESSION['user_name']
        ];
        http_response_code(200);
    } else {
        $response['message'] = 'User not authenticated';
        http_response_code(401);
    }
    
    echo json_encode($response);
}

function handleProfile($user) {
    global $response;
    
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        $response['message'] = 'User not authenticated';
        echo json_encode($response);
        return;
    }
    
    $userData = $user->getById($_SESSION['user_id']);
    
    if ($userData) {
        $response['success'] = true;
        $response['message'] = 'Profile retrieved successfully';
        $response['user'] = $userData;
        http_response_code(200);
    } else {
        http_response_code(404);
        $response['message'] = 'User not found';
    }
    
    echo json_encode($response);
}
?>
