<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Simulate API call
$_GET['action'] = 'getEmptyTitles';
$_GET['token'] = 'test';
$_SERVER['REQUEST_METHOD'] = 'GET';

// Mock the needed globals
define('APP_PATH', dirname(__DIR__));
define('ROLE_ADMIN', 1);

try {
    include 'public/api/articles.php';
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
?>
