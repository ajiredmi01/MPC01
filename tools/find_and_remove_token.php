<?php
define('APP_PATH', dirname(__DIR__));
require 'config/config_mysql.php';

try {
    $pdo = getDatabaseConnection();
    
    // Find article
    $stmt = $pdo->prepare('SELECT id, content FROM articles WHERE id = 585');
    $stmt->execute();
    $article = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($article) {
        echo "Article ID: " . $article['id'] . PHP_EOL;
        echo "Content length: " . strlen($article['content']) . " bytes" . PHP_EOL;
        echo PHP_EOL;
        
        // Check if token exists
        if (strpos($article['content'], 'pensisinfa-ff86d') !== false) {
            echo "✓ Token 'pensisinfa-ff86d' found!" . PHP_EOL;
            echo PHP_EOL;
            
            // Show a snippet
            $pos = strpos($article['content'], 'pensisinfa-ff86d');
            $start = max(0, $pos - 150);
            $end = min(strlen($article['content']), $pos + 150);
            $snippet = substr($article['content'], $start, $end - $start);
            
            echo "SNIPPET (before):" . PHP_EOL;
            echo "..." . htmlspecialchars($snippet) . "..." . PHP_EOL;
            echo PHP_EOL;
            
            // Remove the token from the content
            $newContent = str_replace('::pensisinfa-ff86d', '', $article['content']);
            
            // Verify it was removed
            echo "SNIPPET (after):" . PHP_EOL;
            $pos2 = strpos($newContent, 'Pengembangan Sistem Informasi Prediksi');
            if ($pos2 !== false) {
                $start2 = max(0, $pos2);
                $end2 = min(strlen($newContent), $pos2 + 200);
                $snippet2 = substr($newContent, $start2, $end2 - $start2);
                echo "..." . htmlspecialchars($snippet2) . "..." . PHP_EOL;
            }
            echo PHP_EOL;
            
            // Update the database
            $updateStmt = $pdo->prepare('UPDATE articles SET content = ? WHERE id = 585');
            $updateStmt->execute([$newContent]);
            
            echo "✓ Database updated successfully!" . PHP_EOL;
            echo "✓ Token '::pensisinfa-ff86d' removed from article content." . PHP_EOL;
            
        } else {
            echo "✗ Token 'pensisinfa-ff86d' not found in article." . PHP_EOL;
        }
    } else {
        echo "✗ Article ID 585 not found." . PHP_EOL;
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
