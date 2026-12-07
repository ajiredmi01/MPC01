<?php
/**
 * Fix script to remove unwanted token from ilmu-fisika article
 * Remove: ::fisterintu-95729 from the end of "(Uraian)"
 */

define('APP_PATH', dirname(__DIR__));
require 'config/config.php';

try {
    $dbPath = APP_PATH . '/storage/database/articles.db';
    $pdo = new PDO("sqlite:$dbPath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Find article by slug
    $stmt = $pdo->prepare('SELECT id, title, content FROM articles WHERE slug = ?');
    $stmt->execute(['ilmu-fisika']);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$article) {
        echo "❌ Article with slug 'ilmu-fisika' not found.\n";
        exit(1);
    }
    
    echo "✓ Found article: {$article['title']} (ID: {$article['id']})\n";
    echo "Content length: " . strlen($article['content']) . " bytes\n\n";
    
    // Check if the problematic token exists
    if (strpos($article['content'], 'fisterintu-95729') !== false) {
        echo "✓ Found token 'fisterintu-95729' in content\n\n";
        
        // Show snippet before
        $pos = strpos($article['content'], 'fisterintu-95729');
        $start = max(0, $pos - 100);
        $end = min(strlen($article['content']), $pos + 100);
        $snippet = substr($article['content'], $start, $end - $start);
        
        echo "BEFORE:\n";
        echo "..." . htmlspecialchars($snippet) . "...\n\n";
        
        // Remove the token
        $newContent = str_replace('(Uraian)::fisterintu-95729', '(Uraian)', $article['content']);
        
        // Verify it was removed
        if ($newContent !== $article['content']) {
            echo "✓ Token removed successfully\n";
            
            // Show snippet after
            $pos2 = strpos($newContent, '(Uraian)');
            if ($pos2 !== false) {
                $start2 = max(0, $pos2 - 50);
                $end2 = min(strlen($newContent), $pos2 + 50);
                $snippet2 = substr($newContent, $start2, $end2 - $start2);
                echo "\nAFTER:\n";
                echo "..." . htmlspecialchars($snippet2) . "...\n\n";
            }
            
            // Update database
            $updateStmt = $pdo->prepare('UPDATE articles SET content = ? WHERE id = ?');
            $updateStmt->execute([$newContent, $article['id']]);
            
            echo "✓ Database updated successfully!\n";
            echo "✓ Removed '::fisterintu-95729' from article content.\n";
        } else {
            echo "❌ Failed to remove token.\n";
            exit(1);
        }
    } else {
        echo "❌ Token 'fisterintu-95729' not found in article.\n";
        exit(1);
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
