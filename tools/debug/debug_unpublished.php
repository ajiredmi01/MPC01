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
// Debug script untuk cek artikel unpublished tanpa limit
header('Content-Type: text/plain; charset=utf-8');

// Hardcode database path
$dbPath = 'd:\_titip_pa_kaji\UwAmp\www\MPC1\storage\database\articles.db';

echo "=== DATABASE INFO ===\n";
echo "DB Path: $dbPath\n";
echo "File exists: " . (file_exists($dbPath) ? 'YES' : 'NO') . "\n\n";

try {
    $pdoArticles = new PDO("sqlite:" . $dbPath);
    $pdoArticles->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Query 1: Hitung total artikel
    $stmt = $pdoArticles->query("SELECT COUNT(*) FROM articles");
    $totalCount = $stmt->fetchColumn();
    echo "=== TOTAL ARTICLES ===\n";
    echo "Total: $totalCount\n\n";
    
    // Query 2: Hitung artikel unpublished
    $stmt = $pdoArticles->query("SELECT COUNT(*) FROM articles WHERE is_publish = 0");
    $unpublishedCount = $stmt->fetchColumn();
    echo "=== UNPUBLISHED ARTICLES (is_publish = 0) ===\n";
    echo "Count: $unpublishedCount\n\n";
    
    // Query 3: Tampilkan detail artikel unpublished
    $stmt = $pdoArticles->query("SELECT id, title, is_publish, date_add FROM articles WHERE is_publish = 0 ORDER BY date_add DESC");
    $unpublished = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "=== DETAIL UNPUBLISHED ARTICLES ===\n";
    if (empty($unpublished)) {
        echo "Tidak ada artikel unpublished!\n";
    } else {
        foreach ($unpublished as $art) {
            echo "ID: {$art['id']} | Title: {$art['title']} | is_publish: {$art['is_publish']} | Date: {$art['date_add']}\n";
        }
    }
    echo "\n";
    
    // Query 4: Tampilkan sample artikel dengan is_publish berbeda
    $stmt = $pdoArticles->query("SELECT id, title, is_publish FROM articles LIMIT 10");
    $sample = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "=== SAMPLE 10 ARTICLES (to check is_publish values) ===\n";
    foreach ($sample as $art) {
        $type = gettype($art['is_publish']);
        echo "ID: {$art['id']} | Title: {$art['title']} | is_publish: {$art['is_publish']} (type: {$type})\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
