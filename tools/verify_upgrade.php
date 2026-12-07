<?php
$pdo = new PDO('sqlite:storage/database/articles.db');

echo "=== SAMPLE UPGRADED WIKI LINKS ===\n\n";

$stmt = $pdo->prepare('SELECT title, content FROM articles WHERE title = "Ilmu Fisika" OR title = "Machine Learning (ML)" LIMIT 3');
$stmt->execute();
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($articles as $art) {
    echo "Article: {$art['title']}\n";
    preg_match_all('/\[\[[^\]]+\]\]/', $art['content'], $matches);
    if (!empty($matches[0])) {
        echo "Wiki links:\n";
        foreach (array_slice($matches[0], 0, 5) as $link) {
            echo "  $link\n";
        }
    }
    echo "\n";
}

// Count statistics
$allStmt = $pdo->prepare('SELECT COUNT(*) as total FROM articles WHERE content LIKE ?');
$allStmt->execute(['%::%']);
$result = $allStmt->fetch(PDO::FETCH_ASSOC);
echo "Articles with token references: {$result['total']}\n";
?>
