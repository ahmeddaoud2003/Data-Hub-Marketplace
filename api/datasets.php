<?php
/**
 * Datasets API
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

require_once __DIR__ . '/../models/Dataset.php';
require_once __DIR__ . '/../models/Category.php';

// Start session for authentication
session_start();

$dataset = new Dataset();
$category = new Category();
$response = ['success' => false, 'message' => ''];

try {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'list':
            handleListDatasets($dataset);
            break;
            
        case 'get':
            handleGetDataset($dataset);
            break;
            
        case 'create':
            handleCreateDataset($dataset);
            break;
            
        case 'update':
            handleUpdateDataset($dataset);
            break;
            
        case 'delete':
            handleDeleteDataset($dataset);
            break;
            
        case 'categories':
            handleGetCategories($category);
            break;
            
        case 'search':
            handleSearchDatasets($dataset);
            break;
            
        case 'popular':
            handleGetPopular($dataset);
            break;
            
        case 'upload':
            handleFileUpload();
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

function handleListDatasets($dataset) {
    global $response;
    
    $categoryId = $_GET['category_id'] ?? null;
    $minPrice = $_GET['min_price'] ?? null;
    $maxPrice = $_GET['max_price'] ?? null;
    $search = $_GET['search'] ?? null;
    $limit = $_GET['limit'] ?? 20;
    $offset = $_GET['offset'] ?? 0;
    
    $datasets = $dataset->getAll($categoryId, $minPrice, $maxPrice, $search, $limit, $offset);
    
    $response['success'] = true;
    $response['message'] = 'Datasets retrieved successfully';
    $response['data'] = $datasets;
    http_response_code(200);
    
    echo json_encode($response);
}

function handleGetDataset($dataset) {
    global $response;
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        $response['message'] = 'Dataset ID is required';
        echo json_encode($response);
        return;
    }
    
    $datasetData = $dataset->getById($id);
    
    if ($datasetData) {
        $response['success'] = true;
        $response['message'] = 'Dataset retrieved successfully';
        $response['data'] = $datasetData;
        http_response_code(200);
    } else {
        http_response_code(404);
        $response['message'] = 'Dataset not found';
    }
    
    echo json_encode($response);
}

function handleCreateDataset($dataset) {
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
    
    if (!$data || !isset($data['title']) || !isset($data['price']) || !isset($data['category_id']) || !isset($data['file_path'])) {
        http_response_code(400);
        $response['message'] = 'Missing required fields';
        echo json_encode($response);
        return;
    }
    
    $title = trim($data['title']);
    $description = $data['description'] ?? '';
    $price = floatval($data['price']);
    $filePath = trim($data['file_path']);
    $categoryId = intval($data['category_id']);
    $adminId = $_SESSION['user_id'];
    
    if (empty($title) || empty($filePath) || $price < 0 || $categoryId <= 0) {
        http_response_code(400);
        $response['message'] = 'Invalid input data';
        echo json_encode($response);
        return;
    }
    
    $datasetId = $dataset->create($title, $description, $price, $filePath, $categoryId, $adminId);
    
    if ($datasetId) {
        $response['success'] = true;
        $response['message'] = 'Dataset created successfully';
        $response['dataset_id'] = $datasetId;
        http_response_code(201);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to create dataset';
    }
    
    echo json_encode($response);
}

function handleUpdateDataset($dataset) {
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
    
    if (!$data || !isset($data['id']) || !isset($data['title']) || !isset($data['price']) || !isset($data['category_id'])) {
        http_response_code(400);
        $response['message'] = 'Missing required fields';
        echo json_encode($response);
        return;
    }
    
    $id = intval($data['id']);
    $title = trim($data['title']);
    $description = $data['description'] ?? '';
    $price = floatval($data['price']);
    $categoryId = intval($data['category_id']);
    
    if (empty($title) || $price < 0 || $categoryId <= 0 || $id <= 0) {
        http_response_code(400);
        $response['message'] = 'Invalid input data';
        echo json_encode($response);
        return;
    }
    
    $result = $dataset->update($id, $title, $description, $price, $categoryId);
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'Dataset updated successfully';
        http_response_code(200);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to update dataset';
    }
    
    echo json_encode($response);
}

function handleDeleteDataset($dataset) {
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
        $response['message'] = 'Dataset ID is required';
        echo json_encode($response);
        return;
    }
    
    $result = $dataset->delete($id);
    
    if ($result) {
        $response['success'] = true;
        $response['message'] = 'Dataset deleted successfully';
        http_response_code(200);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to delete dataset';
    }
    
    echo json_encode($response);
}

function handleGetCategories($category) {
    global $response;
    
    $categories = $category->getAll();
    
    $response['success'] = true;
    $response['message'] = 'Categories retrieved successfully';
    $response['data'] = $categories;
    http_response_code(200);
    
    echo json_encode($response);
}

function handleSearchDatasets($dataset) {
    global $response;
    
    $query = $_GET['q'] ?? '';
    $limit = $_GET['limit'] ?? 10;
    
    if (empty($query)) {
        http_response_code(400);
        $response['message'] = 'Search query is required';
        echo json_encode($response);
        return;
    }
    
    $datasets = $dataset->search($query, $limit);
    
    $response['success'] = true;
    $response['message'] = 'Search results retrieved successfully';
    $response['data'] = $datasets;
    http_response_code(200);
    
    echo json_encode($response);
}

function handleGetPopular($dataset) {
    global $response;
    
    $limit = $_GET['limit'] ?? 5;
    
    $datasets = $dataset->getPopular($limit);
    
    $response['success'] = true;
    $response['message'] = 'Popular datasets retrieved successfully';
    $response['data'] = $datasets;
    http_response_code(200);
    
    echo json_encode($response);
}

function handleFileUpload() {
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
    
    if (!isset($_FILES['file'])) {
        http_response_code(400);
        $response['message'] = 'No file uploaded';
        echo json_encode($response);
        return;
    }
    
    $file = $_FILES['file'];
    $uploadDir = __DIR__ . '/../uploads/';
    
    // Create uploads directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Validate file
    $allowedTypes = ['csv', 'json', 'xlsx', 'xls', 'txt', 'zip'];
    $maxFileSize = 50 * 1024 * 1024; // 50MB
    
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($fileExtension, $allowedTypes)) {
        http_response_code(400);
        $response['message'] = 'Invalid file type. Allowed types: ' . implode(', ', $allowedTypes);
        echo json_encode($response);
        return;
    }
    
    if ($file['size'] > $maxFileSize) {
        http_response_code(400);
        $response['message'] = 'File size exceeds maximum limit (50MB)';
        echo json_encode($response);
        return;
    }
    
    // Generate unique filename
    $fileName = uniqid() . '_' . preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $file['name']);
    $filePath = $uploadDir . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        $response['success'] = true;
        $response['message'] = 'File uploaded successfully';
        $response['file_path'] = 'uploads/' . $fileName;
        http_response_code(200);
    } else {
        http_response_code(500);
        $response['message'] = 'Failed to upload file';
    }
    
    echo json_encode($response);
}
?>
