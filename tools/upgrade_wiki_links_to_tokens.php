<?php
/**
 * Fix script: Upgrade wiki links from [[Title]] to [[Title::token]]
 * 
 * Logic:
 * - [[Nginx]] → lookup artikel dengan title "Nginx"
 *   - Jika ditemukan: [[Nginx::token-xxxxx]]
 *   - Jika tidak ditemukan: [[*Nginx]] (pending reference)
 */

define('APP_PATH', dirname(__DIR__));
require 'config/config.php';

try {
    $dbPath = APP_PATH . '/storage/database/articles.db';
    $pdo = new PDO("sqlite:$dbPath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== UPGRADE WIKI LINKS TO TOKEN FORMAT ===\n\n";
    
    // Get all articles with content
    $stmt = $pdo->prepare("SELECT id, title, content FROM articles WHERE content LIKE '%[[%]]%'");
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($articles) . " articles with wiki links\n\n";
    
    $updated = 0;
    $skipped = 0;
    
    foreach ($articles as $article) {
        $originalContent = $article['content'];
        $newContent = $originalContent;
        
        // Find all [[...]] patterns
        $newContent = preg_replace_callback('/\[\[([^\]|:]+)\]\]/', function($m) use ($pdo) {
            $linkText = trim($m[1]);
            
            // Skip if already has token format or is pending reference
            if (strpos($linkText, '::') !== false || strpos($linkText, '*') === 0) {
                return $m[0]; // Return unchanged
            }
            
            // Try to find artikel with this title
            $stmt = $pdo->prepare("SELECT token FROM articles WHERE title = ? LIMIT 1");
            $stmt->execute([$linkText]);
            $found = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($found && !empty($found['token'])) {
                // Found - add token
                return '[[' . $linkText . '::' . $found['token'] . ']]';
            } else {
                // Not found - mark as pending reference
                return '[[*' . $linkText . ']]';
            }
        }, $newContent);
        
        // Only update if content changed
        if ($newContent !== $originalContent) {
            $updateStmt = $pdo->prepare("UPDATE articles SET content = ? WHERE id = ?");
            $updateStmt->execute([$newContent, $article['id']]);
            $updated++;
            
            echo "✓ Updated: {$article['title']}\n";
        } else {
            $skipped++;
        }
    }
    
    echo "\n" . str_repeat("=", 80) . "\n";
    echo "Results:\n";
    echo "  ✓ Updated: $updated articles\n";
    echo "  ⊘ Skipped (no changes): $skipped articles\n";
    echo "\n✓ Upgrade complete!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
