<?php
// Test sederhana untuk cek database
header('Content-Type: text/plain; charset=utf-8');

$dbPath = 'd:\_titip_pa_kaji\UwAmp\www\MPC1\storage\database\articles.db';

echo "DB Path: $dbPath\n";
echo "File exists: " . (file_exists($dbPath) ? 'YES' : 'NO') . "\n\n";

try {
    $pdo = new PDO("sqlite:" . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Test 1: Total articles
    $result = $pdo->query("SELECT COUNT(*) as cnt FROM articles");
    $total = $result->fetch(PDO::FETCH_ASSOC);
    echo "=== TOTAL ARTICLES ===\n";
    echo "Total: " . $total['cnt'] . "\n\n";
    
    // Test 2: Unpublished count
    $result = $pdo->query("SELECT COUNT(*) as cnt FROM articles WHERE is_publish = 0");
    $unpubCount = $result->fetch(PDO::FETCH_ASSOC);
    echo "=== UNPUBLISHED (is_publish = 0) ===\n";
    echo "Count: " . $unpubCount['cnt'] . "\n\n";
    
    // Test 3: Published count
    $result = $pdo->query("SELECT COUNT(*) as cnt FROM articles WHERE is_publish = 1");
    $pubCount = $result->fetch(PDO::FETCH_ASSOC);
    echo "=== PUBLISHED (is_publish = 1) ===\n";
    echo "Count: " . $pubCount['cnt'] . "\n\n";
    
    // Test 4: Show unpublished
    if ($unpubCount['cnt'] > 0) {
        echo "=== UNPUBLISHED ARTICLES DETAIL ===\n";
        $result = $pdo->query("SELECT id, title, is_publish FROM articles WHERE is_publish = 0 LIMIT 5");
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            echo "ID: {$row['id']} | Title: {$row['title']} | is_publish: {$row['is_publish']}\n";
        }
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
