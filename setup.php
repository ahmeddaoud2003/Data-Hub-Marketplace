<?php
/**
 * Database Setup Script
 * This script will create the database and import the schema
 */

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'data_hub';

try {
    // Connect to MySQL without database name
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database '$dbname' created successfully.\n";
    
    // Connect to the created database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Read and execute the SQL file
    $sqlFile = __DIR__ . '/database.sql';
    if (file_exists($sqlFile)) {
        $sql = file_get_contents($sqlFile);
        
        // Split SQL statements by semicolon
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        echo "Database schema imported successfully.\n";
        
        // Verify tables were created
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        echo "Tables created: " . implode(', ', $tables) . "\n";
        
        // Check if sample users exist
        $users = $pdo->query("SELECT email, role FROM users")->fetchAll();
        echo "Sample users:\n";
        foreach ($users as $user) {
            echo "- {$user['email']} ({$user['role']})\n";
        }
        
    } else {
        echo "Error: database.sql file not found.\n";
    }
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}

echo "\nSetup complete! You can now access the application at:\n";
echo "http://localhost/dataset/public/\n";
?>
