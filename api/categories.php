<?php
/**
 * Categories Management API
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

require_once __DIR__ . '/../models/Category.php';

// Start session for authentication
session_start();

$category = new Category();
$response = ['success' => false, 'message' => ''];

try {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'list':
            handleListCategories($category);
            break;
            
        case 'get':
            handleGetCategory($category);
            break;
            
        case 'create':
            handleCreateCategory($category);
            break;
            
        case 'update':
            handleUpdateCategory($category);
            break;
            
        case 'delete':
            handleDeleteCategory($category);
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

function handleListCategories($category) {
    global $response;
    
    // Check if user is authenticated
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        $response['message'] = 'Authentication required';
        echo json_encode($response);
        return;
    }
    
    $categories = $category->getAll();
    
    $response['success'] = true;
    $response['message'] = 'Categories retrieved successfully';
    $response['data'] = $categories;
    http_response_code(200);
    
    echo json_encode($response);
}

function handleGetCategory($category) {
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
        $response['message'] = 'Category ID is required';
        echo json_encode($response);
        return;
    }
    
    $categoryData = $category->getById($id);
    
    if ($categoryData) {
        $response['success'] = true;
        $response['message'] = 'Category retrieved successfully';
        $response['data'] = $categoryData;
        http_response_code(200);
    } else {
        http_response_code(404);
        $response['message'] = 'Category not found';
    }
    
    echo json_encode($response);
}

function handleCreateCategory($category) {
    global $response;
    
    // Check if user is admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        $response['message'] = 'Admin access required';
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
    
    if (!$data || !isset($data['name'])) {
        http_response_code(400);
        $response['message'] = 'Category name is required';
        echo json_encode($response);
        return;
    }
    
    $name = trim($data['name']);
    $description = $data['description'] ?? '';
    
    if (empty($name)) {
        http_response_code(400);
        $response['message'] = 'Category name cannot be empty';
        echo json_encode($response);
        return;
    }
    
    if (strlen($name) < 2) {
        http_response_code(400);
        $response['message'] = 'Category name must be at least 2 characters';
        echo json_encode($response);
        return;
    }
    
    // Check if category name already exists
    if ($category->nameExists($name)) {
        http_response_code(409);
        $response['message'] = 'Category name already exists';
        echo json_encode($response);
        return;
    }
    
    $categoryId = $category->create($name, $description);
    
    if ($categoryId) {
        $response['success'] = true;
        $response['message'] = 'Category created successfully';
        $response['category_id'] = $categoryId;
        http_response_code(201);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to create category';
    }
    
    echo json_encode($response);
}

function handleUpdateCategory($category) {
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
    
    if (!$data || !isset($data['id']) || !isset($data['name'])) {
        http_response_code(400);
        $response['message'] = 'Category ID and name are required';
        echo json_encode($response);
        return;
    }
    
    $id = intval($data['id']);
    $name = trim($data['name']);
    $description = $data['description'] ?? '';
    
    if (empty($name) || $id <= 0) {
        http_response_code(400);
        $response['message'] = 'Invalid input data';
        echo json_encode($response);
        return;
    }
    
    if (strlen($name) < 2) {
        http_response_code(400);
        $response['message'] = 'Category name must be at least 2 characters';
        echo json_encode($response);
        return;
    }
    
    // Check if category name already exists (excluding current category)
    if ($category->nameExists($name, $id)) {
        http_response_code(409);
        $response['message'] = 'Category name already exists';
        echo json_encode($response);
        return;
    }
    
    $result = $category->update($id, $name, $description);
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'Category updated successfully';
        http_response_code(200);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to update category';
    }
    
    echo json_encode($response);
}

function handleDeleteCategory($category) {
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
        $response['message'] = 'Category ID is required';
        echo json_encode($response);
        return;
    }
    
    // Check if category has datasets before deleting
    $categoryData = $category->getById($id);
    if ($categoryData && $categoryData['dataset_count'] > 0) {
        http_response_code(400);
        $response['message'] = 'Cannot delete category with existing datasets';
        echo json_encode($response);
        return;
    }
    
    $result = $category->delete($id);
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'Category deleted successfully';
        http_response_code(200);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to delete category';
    }
    
    echo json_encode($response);
}
?>
