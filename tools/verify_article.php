<?php
// verify_article.php - Verifikasi artikel yang baru dibuat

if (!defined('APP_PATH')) {
    define('APP_PATH', dirname(__DIR__));
}

// Set environment variables
$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? 'localhost';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/app/models/ArticleModel.php';

$dbPath = APP_PATH . '/storage/database/articles.db';
$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$model = new ArticleModel($pdo);
$article = $model->getById(1142);

if ($article) {
    echo "✅ Artikel ditemukan!\n\n";
    echo "Title: " . $article['title'] . "\n";
    echo "Slug: " . $article['slug'] . "\n";
    echo "Hashtags: " . $article['hashtags'] . "\n";
    echo "Content length: " . strlen($article['content']) . " chars\n";
    echo "Byte size: " . $article['byte_size'] . " bytes\n";
    echo "Is Published: " . ($article['is_publish'] ?? 0) . "\n";
    echo "Views: " . ($article['views'] ?? 0) . "\n";
    echo "Date Added: " . $article['date_add'] . "\n";
    echo "\n📄 Preview konten (200 chars pertama):\n";
    echo substr($article['content'], 0, 200) . "...\n";
} else {
    echo "❌ Artikel tidak ditemukan\n";
}
