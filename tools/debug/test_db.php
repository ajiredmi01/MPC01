<?php
define('APP_PATH', dirname(__DIR__, 2));
require_once APP_PATH . '/config/config.php';

// ===== PENGAMAN AKSES: hanya untuk user yang sudah login =====
// File ini menampilkan data sensitif (user, token login, artikel).
if (!isset($_SESSION['_user']['roles']) || !hasPermission(ROLE_DETAIL_USER)) {
	http_response_code(403);
	echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>403</title></head>'
		. '<body style="font-family:sans-serif;padding:2rem;">'
		. '<h2>403 &mdash; Akses ditolak</h2>'
		. '<p>Halaman debug hanya untuk user yang sudah login dengan izin yang cukup.</p>'
		. '<p><a href="/login">Login di sini</a></p></body></html>';
	exit;
}
// Test sederhana untuk cek database
header('Content-Type: text/plain; charset=utf-8');

$dbPath = 'd:\_titip_pa_kaji\UwAmp\www\MPC1\storage\database\articles.db';

echo "DB Path: $dbPath\n";
echo "File exists: " . (file_exists($dbPath) ? 'YES' : 'NO') . "\n\n";

try {
    $pdo = new PDO("sqlite:" . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Test 1: Total articles
    $result = $pdo->query("SELECT COUNT(*) as cnt FROM articles");
    $total = $result->fetch(PDO::FETCH_ASSOC);
    echo "=== TOTAL ARTICLES ===\n";
    echo "Total: " . $total['cnt'] . "\n\n";
    
    // Test 2: Unpublished count
    $result = $pdo->query("SELECT COUNT(*) as cnt FROM articles WHERE is_publish = 0");
    $unpubCount = $result->fetch(PDO::FETCH_ASSOC);
    echo "=== UNPUBLISHED (is_publish = 0) ===\n";
    echo "Count: " . $unpubCount['cnt'] . "\n\n";
    
    // Test 3: Published count
    $result = $pdo->query("SELECT COUNT(*) as cnt FROM articles WHERE is_publish = 1");
    $pubCount = $result->fetch(PDO::FETCH_ASSOC);
    echo "=== PUBLISHED (is_publish = 1) ===\n";
    echo "Count: " . $pubCount['cnt'] . "\n\n";
    
    // Test 4: Show unpublished
    if ($unpubCount['cnt'] > 0) {
        echo "=== UNPUBLISHED ARTICLES DETAIL ===\n";
        $result = $pdo->query("SELECT id, title, is_publish FROM articles WHERE is_publish = 0 LIMIT 5");
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            echo "ID: {$row['id']} | Title: {$row['title']} | is_publish: {$row['is_publish']}\n";
        }
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
