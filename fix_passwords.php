<?php
/**
 * Fix Password Hashes Script
 * This will update the password hashes to match the test credentials
 */

require_once __DIR__ . '/config/db.php';

try {
    $db = Database::getInstance();
    
    // Update admin password
    $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
    $db->query("UPDATE users SET password = ? WHERE email = ?", [$adminHash, 'admin@datahub.com']);
    
    // Update client password
    $clientHash = password_hash('client123', PASSWORD_DEFAULT);
    $db->query("UPDATE users SET password = ? WHERE email = ?", [$clientHash, 'client@datahub.com']);
    
    echo "Password hashes updated successfully!\n\n";
    
    // Verify the updates
    $users = $db->query("SELECT email, role FROM users")->fetchAll();
    echo "Updated users:\n";
    foreach ($users as $user) {
        echo "- {$user['email']} ({$user['role']})\n";
    }
    
    // Test password verification
    echo "\nTesting password verification:\n";
    $admin = $db->query("SELECT * FROM users WHERE email = ?", ['admin@datahub.com'])->fetch();
    if (password_verify('admin123', $admin['password'])) {
        echo "✓ Admin password verification: SUCCESS\n";
    } else {
        echo "✗ Admin password verification: FAILED\n";
    }
    
    $client = $db->query("SELECT * FROM users WHERE email = ?", ['client@datahub.com'])->fetch();
    if (password_verify('client123', $client['password'])) {
        echo "✓ Client password verification: SUCCESS\n";
    } else {
        echo "✗ Client password verification: FAILED\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
