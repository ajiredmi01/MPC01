<?php
// find_article.php
if (!defined('APP_PATH')) define('APP_PATH', dirname(__DIR__));
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require 'config/config.php';

$pdo = new PDO('sqlite:' . APP_PATH . '/storage/database/articles.db');
$stmt = $pdo->query("SELECT id, title FROM articles WHERE title LIKE '%Login%' ORDER BY id DESC LIMIT 5");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['id'] . ': ' . $row['title'] . PHP_EOL;
}
