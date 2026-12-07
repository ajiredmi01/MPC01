<?php
// publish_article.php - Publikasikan artikel Login via Email

if (!defined('APP_PATH')) {
    define('APP_PATH', dirname(__DIR__));
}

// Set environment variables
$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? 'localhost';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

require_once __DIR__ . '/config/config.php';

$dbPath = APP_PATH . '/storage/database/articles.db';
$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Update artikel menjadi published
$articleId = 1142; // ID artikel Login via Email

$stmt = $pdo->prepare("UPDATE articles SET is_publish = 1 WHERE id = ?");
$result = $stmt->execute([$articleId]);

if ($result) {
    echo "✅ Artikel ID $articleId berhasil dipublikasikan!\n";
    echo "\n🔗 Artikel sekarang dapat diakses publik di:\n";
    echo BASE_URL . "public/article/login-via-email-2\n";
} else {
    echo "❌ Gagal mempublikasikan artikel\n";
}
