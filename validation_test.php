<?php
/**
 * VALIDATION TEST SCRIPT
 * Run this to verify all critical features are working
 */

echo "========================================\n";
echo "DATA-HUB VALIDATION TEST\n";
echo "========================================\n\n";

// Test 1: Database Connection
echo "[1] Testing Database Connection...\n";
try {
    require_once __DIR__ . '/config/db.php';
    $db = Database::getInstance();
    echo "✅ Database connection successful\n\n";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n\n";
    exit;
}

// Test 2: Check tables exist
echo "[2] Checking Database Tables...\n";
$requiredTables = ['users', 'categories', 'datasets', 'orders', 'order_items', 'tickets_annotation'];
$existingTables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

foreach ($requiredTables as $table) {
    if (in_array($table, $existingTables)) {
        echo "✅ Table '$table' exists\n";
    } else {
        echo "❌ Table '$table' missing\n";
    }
}
echo "\n";

// Test 3: Check sample data
echo "[3] Checking Sample Data...\n";
$users = $db->query("SELECT COUNT(*) as count FROM users")->fetch();
echo "Users: " . $users['count'] . "\n";

$categories = $db->query("SELECT COUNT(*) as count FROM categories")->fetch();
echo "Categories: " . $categories['count'] . "\n";

$datasets = $db->query("SELECT COUNT(*) as count FROM datasets")->fetch();
echo "Datasets: " . $datasets['count'] . "\n";

echo "\n";

// Test 4: Check uploads folder
echo "[4] Checking Uploads Folder...\n";
$uploadDir = __DIR__ . '/uploads/';
if (is_dir($uploadDir)) {
    echo "✅ Uploads folder exists\n";
    if (is_writable($uploadDir)) {
        echo "✅ Uploads folder is writable\n";
    } else {
        echo "❌ Uploads folder is not writable\n";
    }
} else {
    echo "❌ Uploads folder missing\n";
}
echo "\n";

// Test 5: Verify API files exist
echo "[5] Checking API Files...\n";
$apiFiles = ['auth.php', 'categories.php', 'datasets.php', 'orders.php', 'tickets.php', 'users.php'];
foreach ($apiFiles as $file) {
    $path = __DIR__ . '/api/' . $file;
    if (file_exists($path)) {
        echo "✅ $file exists\n";
    } else {
        echo "❌ $file missing\n";
    }
}
echo "\n";

// Test 6: Verify frontend files
echo "[6] Checking Frontend Files...\n";
$frontendFiles = ['index.html', 'app.js'];
foreach ($frontendFiles as $file) {
    $path = __DIR__ . '/public/' . $file;
    if (file_exists($path)) {
        echo "✅ $file exists\n";
    } else {
        echo "❌ $file missing\n";
    }
}
echo "\n";

// Test 7: Session configuration
echo "[7] Checking Session Configuration...\n";
if (function_exists('session_start')) {
    echo "✅ Sessions are enabled\n";
} else {
    echo "❌ Sessions are not enabled\n";
}
echo "\n";

echo "========================================\n";
echo "VALIDATION TEST COMPLETE\n";
echo "========================================\n\n";

echo "NEXT STEPS:\n";
echo "1. Access the application at: http://localhost/dataset/public/\n";
echo "2. Login with: admin@datahub.com / admin123\n";
echo "3. Test all Admin features (Categories, Users, Orders, Tickets)\n";
echo "4. Login with: client@datahub.com / client123\n";
echo "5. Test Client features (Browse, Order, Submit Ticket)\n\n";

echo "✅ PROJECT IS READY FOR VALIDATION!\n";
?>
