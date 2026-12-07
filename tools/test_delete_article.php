<?php
// test_delete_article.php - Test delete endpoint

if (!defined('APP_PATH')) {
    define('APP_PATH', dirname(__DIR__));
}

$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? 'localhost';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/app/models/ArticleModel.php';
require_once __DIR__ . '/app/services/ArticleService.php';

// Test permission constants
echo "Testing permission constants:\n";
echo "ROLE_HAPUS_ARTIKEL: " . (defined('ROLE_HAPUS_ARTIKEL') ? ROLE_HAPUS_ARTIKEL : 'NOT DEFINED') . "\n";
echo "ROLE_DELETE_ARTIKEL: " . (defined('ROLE_DELETE_ARTIKEL') ? 'EXISTS' : 'NOT DEFINED') . "\n\n";

// Test database connection
try {
    $dbPath = APP_PATH . '/storage/database/articles.db';
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $service = new ArticleService($pdo);
    
    echo "✅ Database connection successful\n";
    echo "✅ ArticleService initialized\n";
    
    // Check if article 1140 exists
    $model = new ArticleModel($pdo);
    $article = $model->getById(1140);
    
    if ($article) {
        echo "\n📄 Article 1140 found:\n";
        echo "   Title: " . $article['title'] . "\n";
        echo "   Slug: " . $article['slug'] . "\n";
    } else {
        echo "\n❌ Article 1140 not found (might have been deleted)\n";
    }
    
    // Test current user permissions
    echo "\n👤 Current Session Info:\n";
    if (isset($_SESSION['_user'])) {
        echo "   Logged in: Yes\n";
        echo "   User ID: " . ($_SESSION['_user']['user_id'] ?? 'N/A') . "\n";
        echo "   Roles: " . ($_SESSION['_user']['roles'] ?? 'N/A') . "\n";
        
        if (isset($_SESSION['_user']['roles'])) {
            $roles = (int)$_SESSION['_user']['roles'];
            echo "   Has ROLE_HAPUS_ARTIKEL: " . (hasPermission(ROLE_HAPUS_ARTIKEL) ? 'Yes' : 'No') . "\n";
        }
    } else {
        echo "   Logged in: No\n";
        echo "   ⚠️  This might be why delete is failing\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
