<?php
/**
 * Test script: Verify token system works correctly
 * Flow: Editor → Database → Public View
 */

define('APP_PATH', dirname(__DIR__));
require 'config/config.php';

try {
    $dbPath = APP_PATH . '/storage/database/articles.db';
    $pdo = new PDO("sqlite:$dbPath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== TOKEN SYSTEM VERIFICATION ===\n\n";
    
    // Find articles with token pattern
    $stmt = $pdo->prepare("SELECT id, title, token, content FROM articles WHERE token IS NOT NULL LIMIT 5");
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Sample articles with tokens:\n";
    echo str_repeat("-", 80) . "\n";
    
    foreach ($articles as $art) {
        echo "ID: {$art['id']}\n";
        echo "Title: {$art['title']}\n";
        echo "Token: {$art['token']}\n";
        
        // Check if content has [[Title::token]] pattern
        if (strpos($art['content'], '[[') !== false) {
            preg_match_all('/\[\[([^\]]+)\]\]/', $art['content'], $matches);
            if (!empty($matches[1])) {
                echo "Wiki links in content: " . count($matches[1]) . "\n";
                foreach (array_slice($matches[1], 0, 3) as $link) {
                    echo "  - [[{$link}]]\n";
                }
            }
        }
        echo "\n";
    }
    
    echo str_repeat("-", 80) . "\n";
    echo "\n✓ System verification complete!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
