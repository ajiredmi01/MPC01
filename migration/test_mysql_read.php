<?php
// Quick test: Read articles from MySQL

define('APP_PATH', 'D:/_titip_pa_kaji/UwAmp/www/MPC1');
require_once __DIR__ . '/../config/config_mysql.php';

echo "===========================================\n";
echo "MySQL Connection Test - Read Articles\n";
echo "===========================================\n\n";

try {
    $pdo = getDatabaseConnection();
    
    // Count articles
    $count = $pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    echo "✓ Total articles: $count\n\n";
    
    // Get 5 published articles
    $stmt = $pdo->query("
        SELECT id, title, is_publish, views, byte_size 
        FROM articles 
        WHERE is_publish = 1 
        LIMIT 5
    ");
    
    echo "Sample published articles:\n";
    echo str_repeat("-", 80) . "\n";
    printf("%-6s | %-50s | %-6s | %-10s\n", "ID", "Title", "Views", "Byte Size");
    echo str_repeat("-", 80) . "\n";
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $title = mb_substr($row['title'], 0, 48);
        printf("%-6s | %-50s | %-6s | %-10s\n", 
            $row['id'], 
            $title, 
            $row['views'], 
            number_format($row['byte_size'])
        );
    }
    
    echo "\n\n";
    
    // Count users
    $userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    echo "✓ Total users: $userCount\n";
    
    // Count owners
    $ownerCount = $pdo->query("SELECT COUNT(*) FROM owners")->fetchColumn();
    echo "✓ Total owners (user-article mapping): $ownerCount\n";
    
    echo "\n✓ MySQL database is working correctly!\n";
    
} catch (PDOException $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
