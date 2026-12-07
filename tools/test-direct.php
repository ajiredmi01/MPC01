<?php
// Direct test of the API
define('APP_PATH', dirname(__DIR__));

try {
    echo "Loading config...";
    require_once APP_PATH . '/config/config.php';
    echo " OK\n";
    
    echo "Loading models and services...";
    require_once APP_PATH . '/app/models/ArticleModel.php';
    require_once APP_PATH . '/app/services/ArticleService.php';
    require_once APP_PATH . '/includes/ArticleData.php';
    echo " OK\n";
    
    echo "Creating PDO...";
    $dbPath = APP_PATH . '/storage/database/articles.db';
    $pdo = new PDO("sqlite:" . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo " OK\n";
    
    echo "Creating service...";
    $service = new ArticleService($pdo);
    echo " OK\n";
    
    echo "Testing getEmptyTitles...";
    $result = $service->getEmptyTitles();
    echo " OK\n";
    echo "Result: " . json_encode($result) . "\n";
    
} catch (Exception $e) {
    echo "\nERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
?>
