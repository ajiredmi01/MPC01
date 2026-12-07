<?php
define('APP_PATH', dirname(__DIR__));

try {
    require_once 'config/config.php';
    require_once 'app/models/ArticleModel.php';
    require_once 'app/services/ArticleService.php';
    
    $dbPath = APP_PATH . '/storage/database/articles.db';
    $pdo = new PDO("sqlite:" . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $service = new ArticleService($pdo);
    
    echo "Testing searchByTitle with 'C/C++'...\n";
    $result = $service->getByTitle('C/C++');
    echo "Result: " . json_encode($result) . "\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
