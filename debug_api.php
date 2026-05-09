<?php
/**
 * Debug API Script
 * This will help us debug why the login is not working
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>API Debug Information</h1>";

// Check if database connection works
echo "<h2>Database Connection Test</h2>";
try {
    require_once __DIR__ . '/config/db.php';
    $db = Database::getInstance();
    echo "✓ Database connection: SUCCESS<br>";
    
    // Test user query
    $stmt = $db->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    echo "✓ Users in database: " . $result['count'] . "<br>";
    
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "<br>";
}

// Test API endpoint directly
echo "<h2>API Endpoint Test</h2>";

// Simulate login request
$_SERVER['REQUEST_METHOD'] = 'POST';
$_GET['action'] = 'login';
$_SERVER['CONTENT_TYPE'] = 'application/json';

// Set POST data
$postData = json_encode([
    'email' => 'admin@datahub.com',
    'password' => 'admin123'
]);

// Temporarily modify php://input
stream_wrapper_register('php', 'PHPStreamWrapper');
class PHPStreamWrapper {
    private static $data = '';
    public function stream_open($path, $mode, $options, &$opened_path) {
        if ($path === 'php://input') {
            self::$data = $GLOBALS['postData'] ?? '';
            return true;
        }
        return false;
    }
    public function stream_read($count) {
        $data = self::$data;
        self::$data = '';
        return $data;
    }
    public function stream_eof() {
        return empty(self::$data);
    }
    public function stream_stat() {
        return [];
    }
}

$GLOBALS['postData'] = $postData;

echo "<h3>Testing Login API:</h3>";
echo "POST Data: " . htmlspecialchars($postData) . "<br>";

// Capture output
ob_start();
try {
    include __DIR__ . '/api/auth.php';
    $output = ob_get_clean();
    echo "API Response: " . htmlspecialchars($output) . "<br>";
} catch (Exception $e) {
    echo "API Error: " . $e->getMessage() . "<br>";
    ob_get_clean();
}

// Test JavaScript fetch
echo "<h2>JavaScript Fetch Test</h2>";
?>
<script>
async function testFetch() {
    const resultDiv = document.getElementById('fetchResult');
    resultDiv.innerHTML = 'Testing fetch...';
    
    try {
        console.log('Starting fetch test...');
        
        const response = await fetch('api/auth.php?action=login', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                email: 'admin@datahub.com',
                password: 'admin123'
            })
        });
        
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);
        
        const data = await response.json();
        console.log('Response data:', data);
        
        resultDiv.innerHTML = `
            <p><strong>Status:</strong> ${response.status}</p>
            <p><strong>Success:</strong> ${data.success}</p>
            <p><strong>Message:</strong> ${data.message}</p>
            <pre>${JSON.stringify(data, null, 2)}</pre>
        `;
        
    } catch (error) {
        console.error('Fetch error:', error);
        resultDiv.innerHTML = `<p style="color: red;">Error: ${error.message}</p>`;
    }
}

// Auto-run test
window.onload = function() {
    setTimeout(testFetch, 1000);
};
</script>

<div id="fetchResult">Loading...</div>

<?php
echo "<h2>Server Information</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Server Software: " . $_SERVER['SERVER_SOFTWARE'] . "<br>";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "Request URI: " . $_SERVER['REQUEST_URI'] . "<br>";
echo "Current Directory: " . __DIR__ . "<br>";

// Check if .htaccess exists
echo "<h2>.htaccess Check</h2>";
if (file_exists(__DIR__ . '/public/.htaccess')) {
    echo "✓ .htaccess exists in public directory<br>";
} else {
    echo "✗ .htaccess missing in public directory<br>";
}
?>
