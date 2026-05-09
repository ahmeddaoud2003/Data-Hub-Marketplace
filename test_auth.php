<?php
/**
 * Test Authentication Script
 * This will test the authentication API directly
 */

// Test data
$testData = [
    'email' => 'admin@datahub.com',
    'password' => 'admin123'
];

// Simulate POST request
$_SERVER['REQUEST_METHOD'] = 'POST';
$_GET['action'] = 'login';

// Get raw POST data
$postData = json_encode($testData);
file_put_contents('php://input', $postData);

// Set content type
$_SERVER['CONTENT_TYPE'] = 'application/json';

echo "Testing authentication API...\n\n";

// Include and test the auth API
ob_start();
include __DIR__ . '/api/auth.php';
$output = ob_get_clean();

echo "API Response:\n";
echo $output . "\n\n";

// Also test database connection directly
try {
    require_once __DIR__ . '/config/db.php';
    $db = Database::getInstance();
    $stmt = $db->query("SELECT * FROM users WHERE email = ?", ['admin@datahub.com']);
    $user = $stmt->fetch();
    
    if ($user) {
        echo "Database test: User found\n";
        echo "Email: " . $user['email'] . "\n";
        echo "Role: " . $user['role'] . "\n";
        echo "Password hash: " . substr($user['password'], 0, 20) . "...\n";
        
        // Test password verification
        if (password_verify('admin123', $user['password'])) {
            echo "Password verification: SUCCESS\n";
        } else {
            echo "Password verification: FAILED\n";
        }
    } else {
        echo "Database test: User NOT found\n";
    }
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}
?>
