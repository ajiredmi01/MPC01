<?php
define('APP_PATH', dirname(__DIR__));
require 'config/config.php';

$dbPath = APP_PATH . '/storage/database/articles.db';
$pdo = new PDO("sqlite:$dbPath");

$stmt = $pdo->prepare('SELECT content FROM articles WHERE slug = ?');
$stmt->execute(['ilmu-fisika']);
$article = $stmt->fetch(PDO::FETCH_ASSOC);

if ($article) {
    $pos = strpos($article['content'], '(Uraian)');
    if ($pos !== false) {
        $snippet = substr($article['content'], $pos - 50, 150);
        echo "Current content around (Uraian):\n";
        echo htmlspecialchars($snippet) . "\n\n";
        if (strpos($article['content'], 'fisterintu-95729') === false) {
            echo "✓ Token successfully removed!\n";
        } else {
            echo "❌ Token still exists\n";
        }
    }
}
?>
