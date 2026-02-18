<?php
/**
 * Database setup script for cloud deployment
 * Run once after deployment to create tables
 */

// Simple output for debugging
header('Content-Type: text/plain');

echo "=== Hostel VMS Database Setup ===\n\n";

// Check if config exists
if (!file_exists(__DIR__ . '/config/db.php')) {
    if (file_exists(__DIR__ . '/config/cloud_db.php')) {
        rename(__DIR__ . '/config/cloud_db.php', __DIR__ . '/config/db.php');
        echo "✓ Renamed cloud_db.php to db.php\n";
    } else {
        die("✗ No database configuration found!\n");
    }
}

require_once __DIR__ . '/config/db.php';

try {
    $pdo = getDB();
    echo "✓ Database connection successful\n";
    
    // Read and execute database.sql
    $sql = file_get_contents(__DIR__ . '/database.sql');
    
    // Remove CREATE DATABASE statement (already exists on cloud)
    $sql = preg_replace('/CREATE DATABASE[^;]+;/i', '', $sql);
    
    // Remove USE statement
    $sql = preg_replace('/USE\s+\w+;/i', '', $sql);
    
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            try {
                $pdo->exec($statement);
                echo "✓ Executed: " . substr($statement, 0, 50) . "...\n";
            } catch (PDOException $e) {
                echo "⚠ " . $e->getMessage() . "\n";
            }
        }
    }
    
    echo "\n=== Setup Complete! ===\n";
    echo "You can now use the application.\n";
    echo "Admin login: admin / admin123\n";
    
} catch (Exception $e) {
    echo "✗ Setup failed: " . $e->getMessage() . "\n";
}
?>
