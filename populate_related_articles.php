<?php
/**
 * Batch script untuk populate kolom related untuk semua artikel
 * Jalankan satu kali setelah add kolom related
 * Usage: php populate_related_articles.php
 */

define('APP_PATH', 'D:/_titip_pa_kaji/UwAmp/www/MPC1');
require_once APP_PATH . '/config/config.php';
require_once APP_PATH . '/config/config_mysql.php';
require_once APP_PATH . '/app/helpers_related_articles.php';

echo "===========================================\n";
echo "Populating Related Articles\n";
echo "===========================================\n\n";

try {
    $pdo = getDatabaseConnection();
    
    // Get article count
    $totalArticles = $pdo->query("
        SELECT COUNT(*) FROM articles 
        WHERE content IS NOT NULL AND content != ''
    ")->fetchColumn();
    
    echo "Total articles to process: $totalArticles\n\n";
    
    // Process in batches
    $batchSize = 100;
    $processed = 0;
    $updated = 0;
    $failed = 0;
    
    $stmt = $pdo->query("
        SELECT id, content FROM articles 
        WHERE content IS NOT NULL AND content != ''
        ORDER BY id
    ");
    
    echo "Processing articles...\n";
    echo str_repeat("-", 50) . "\n";
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $processed++;
        
        try {
            // Extract linked articles
            $linked = extractLinkedArticles($row['content']);
            
            // Resolve ke IDs
            $relatedIds = resolveLinkedArticleIds($pdo, $linked);
            
            // Format
            $relatedStr = !empty($relatedIds) ? implode(',', $relatedIds) : null;
            
            // Update
            $updateStmt = $pdo->prepare("
                UPDATE articles SET related = ? WHERE id = ?
            ");
            
            if ($updateStmt->execute([$relatedStr, $row['id']])) {
                $updated++;
            } else {
                $failed++;
            }
            
        } catch (Exception $e) {
            $failed++;
            echo "Error on article {$row['id']}: " . $e->getMessage() . "\n";
        }
        
        // Progress
        if ($processed % $batchSize == 0) {
            $percent = round(($processed / $totalArticles) * 100);
            echo "Progress: $processed/$totalArticles ($percent%) - Updated: $updated, Failed: $failed\n";
        }
    }
    
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "Complete!\n\n";
    echo "Summary:\n";
    echo "  Processed: $processed\n";
    echo "  Updated:   $updated\n";
    echo "  Failed:    $failed\n\n";
    
    // Show statistics
    $stats = getRelatedArticlesCount($pdo);
    echo "Related Articles Statistics:\n";
    echo "  Articles with related: {$stats['with_related']}/{$stats['total']}\n";
    echo "  Percentage: " . round(($stats['with_related']/$stats['total'])*100, 2) . "%\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
