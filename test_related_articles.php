<?php
/**
 * Test script untuk memverifikasi fitur "Artikel Terkait"
 */

define('APP_PATH', 'D:/_titip_pa_kaji/UwAmp/www/MPC1');
require_once APP_PATH . '/config/config.php';
require_once APP_PATH . '/config/config_mysql.php';
require_once APP_PATH . '/app/helpers_related_articles.php';

echo "===========================================\n";
echo "Artikel Terkait - Feature Test\n";
echo "===========================================\n\n";

try {
    $pdo = getDatabaseConnection();
    
    // Test 1: Check related column exists
    echo "[Test 1] Checking if 'related' column exists...\n";
    $stmt = $pdo->query("DESCRIBE articles");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    
    if (in_array('related', $columns)) {
        echo "✓ Column 'related' exists\n\n";
    } else {
        echo "✗ Column 'related' NOT found\n";
        echo "  Run: ALTER TABLE articles ADD COLUMN related TEXT;\n\n";
    }
    
    // Test 2: Articles with related links
    echo "[Test 2] Articles with related links:\n";
    $stmt = $pdo->query("
        SELECT COUNT(*) as total FROM articles WHERE related IS NOT NULL AND related != ''
    ");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "  Total articles with related: " . $result['total'] . "\n\n";
    
    // Test 3: Extract links from sample article
    echo "[Test 3] Testing link extraction from content:\n";
    $stmt = $pdo->query("
        SELECT id, title, content FROM articles 
        WHERE content IS NOT NULL AND content != ''
        LIMIT 1
    ");
    $article = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($article) {
        echo "  Sample article ID: {$article['id']}\n";
        echo "  Title: " . substr($article['title'], 0, 50) . "...\n";
        
        $linked = extractLinkedArticles($article['content']);
        
        if (empty($linked)) {
            echo "✓ No wiki links found (content doesn't link to other articles)\n\n";
        } else {
            echo "  Found links:\n";
            if (isset($linked['token'])) {
                echo "    By Token: " . count($linked['token']) . " link(s)\n";
                foreach ($linked['token'] as $link) {
                    echo "      - {$link['title']} (token: {$link['token']})\n";
                }
            }
            if (isset($linked['title'])) {
                echo "    By Title: " . count($linked['title']) . " link(s)\n";
                foreach ($linked['title'] as $link) {
                    echo "      - {$link['title']}\n";
                }
            }
            echo "\n";
        }
    }
    
    // Test 4: Sample article with related
    echo "[Test 4] Sample article with related links:\n";
    $stmt = $pdo->query("
        SELECT id, title, related FROM articles 
        WHERE related IS NOT NULL AND related != ''
        LIMIT 3
    ");
    
    $count = 0;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $ids = explode(',', $row['related']);
        echo "  ID {$row['id']}: {$row['title']}\n";
        echo "    Related articles: " . implode(', ', array_slice($ids, 0, 5)) . "\n";
        if (count($ids) > 5) {
            echo "    ... and " . (count($ids) - 5) . " more\n";
        }
        echo "\n";
        $count++;
    }
    
    if ($count === 0) {
        echo "  No articles with related links found\n\n";
    }
    
    // Test 5: getRelatedArticles function
    echo "[Test 5] Testing getRelatedArticles() function:\n";
    $sampleRelated = $pdo->query("
        SELECT related FROM articles 
        WHERE related IS NOT NULL AND related != ''
        LIMIT 1
    ")->fetchColumn();
    
    if ($sampleRelated) {
        $relatedArticles = getRelatedArticles($pdo, $sampleRelated, 3);
        echo "  Related articles returned: " . count($relatedArticles) . "\n";
        foreach ($relatedArticles as $rel) {
            echo "    - ID {$rel['id']}: " . substr($rel['title'], 0, 40) . "\n";
        }
    } else {
        echo "  No sample related articles found\n";
    }
    
    echo "\n";
    
    // Test 6: Statistics
    echo "[Test 6] Related Articles Statistics:\n";
    $stats = getRelatedArticlesCount($pdo);
    echo "  Total articles (published): " . $stats['total'] . "\n";
    echo "  Articles with related: " . $stats['with_related'] . "\n";
    if ($stats['total'] > 0) {
        $percent = round(($stats['with_related']/$stats['total'])*100, 2);
        echo "  Percentage: {$percent}%\n";
    }
    
    echo "\n===========================================\n";
    echo "All tests completed!\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
