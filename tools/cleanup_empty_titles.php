<?php
/**
 * Manual cleanup script untuk menghapus empty_titles yang sudah ada di articles
 */

// Define APP_PATH first
define('APP_PATH', dirname(__DIR__));

require_once 'config/config.php';
require_once 'app/services/ArticleService.php';

try {
    $pdo = new PDO("sqlite:" . DB_PATH_ARTICLES);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $service = new ArticleService($pdo);
    
    // Query untuk menemukan empty_title yang sudah ada di articles
    $stmt = $pdo->query("
        SELECT et.id, et.title 
        FROM empty_title et
        INNER JOIN articles a ON LOWER(a.title) = LOWER(et.title)
        ORDER BY et.id
    ");
    
    $toDelete = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($toDelete) . " empty_titles that exist in articles:\n";
    
    foreach ($toDelete as $row) {
        echo "- ID {$row['id']}: {$row['title']}\n";
    }
    
    if (count($toDelete) > 0) {
        echo "\nCleaning up...\n";
        $deleted = 0;
        
        foreach ($toDelete as $row) {
            if ($service->deleteEmptyTitle($row['title'])) {
                echo "✓ Deleted: {$row['title']}\n";
                $deleted++;
            } else {
                echo "✗ Failed: {$row['title']}\n";
            }
        }
        
        echo "\nCleanup complete: $deleted titles removed from empty_title\n";
    } else {
        echo "\nNo cleanup needed - all empty_titles are unique\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}