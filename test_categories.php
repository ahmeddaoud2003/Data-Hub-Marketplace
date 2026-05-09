<?php
/**
 * Test Categories API
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/models/Category.php';

$category = new Category();

try {
    $categories = $category->getAll();
    
    $response = [
        'success' => true,
        'message' => 'Categories retrieved successfully',
        'data' => $categories
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
    
    echo json_encode($response);
}
?>
