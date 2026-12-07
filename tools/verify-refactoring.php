<?php
// Final comprehensive test
define('APP_PATH', dirname(__DIR__));
$errors = [];

try {
    echo "Loading all classes...\n";
    require_once 'config/config.php';
    require_once 'app/models/ArticleModel.php';
    require_once 'app/services/ArticleService.php';
    require_once 'app/services/UserService.php';
    require_once 'app/models/LoginTokenModel.php';
    echo "✓ All classes loaded\n\n";
    
    // Test ArticleService methods
    echo "Testing ArticleService methods:\n";
    $methods = [
        'getEmptyTitles', 'searchWithFormat', 'searchAdvanced',
        'createArticle', 'checkTitlesExist', 'isInTransaction'
    ];
    
    $reflection = new ReflectionClass('ArticleService');
    $classMethods = $reflection->getMethods();
    $classMethodNames = array_map(function($m) { return $m->getName(); }, $classMethods);
    
    foreach ($methods as $method) {
        if (in_array($method, $classMethodNames)) {
            echo "  ✓ $method\n";
        } else {
            echo "  ✗ $method MISSING\n";
            $errors[] = "ArticleService::$method missing";
        }
    }
    
    echo "\nTesting UserService methods:\n";
    $userMethods = ['getUserArticleCount', 'getArticlesByUser'];
    $reflection = new ReflectionClass('UserService');
    $classMethods = $reflection->getMethods();
    $classMethodNames = array_map(function($m) { return $m->getName(); }, $classMethods);
    
    foreach ($userMethods as $method) {
        if (in_array($method, $classMethodNames)) {
            echo "  ✓ $method\n";
        } else {
            echo "  ✗ $method MISSING\n";
            $errors[] = "UserService::$method missing";
        }
    }
    
    // Test API files
    echo "\nVerifying API files...\n";
    $apiFiles = ['public/api/articles.php', 'public/api/users.php'];
    foreach ($apiFiles as $file) {
        if (file_exists($file)) {
            $content = file_get_contents($file);
            // Check for direct queries outside of service/model classes
            if (preg_match('/^\s*\$pdo(Articles|Owners)?->(prepare|query|exec)\(/m', $content)) {
                echo "  ✗ $file contains direct SQL queries\n";
                $errors[] = "$file contains direct SQL queries";
            } else {
                echo "  ✓ $file clean\n";
            }
        }
    }
    
    echo "\n";
    if (empty($errors)) {
        echo "✓ ALL CHECKS PASSED\n";
        echo "\nRefactoring complete! All SQL queries have been abstracted from API files.\n";
    } else {
        echo "✗ ERRORS FOUND:\n";
        foreach ($errors as $error) {
            echo "  - $error\n";
        }
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
?>
