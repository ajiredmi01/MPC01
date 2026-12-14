<?php
// debug_smtp.php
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
require_once APP_PATH . '/app/services/EmailService.php';

$service = new EmailService();
$link = BASE_URL . "debug_verify.php?token=test123";

if ($service->sendLoginLink('protocyber001@gmail.com', $link)) {
    echo "<h3 style='color:green'>EMAIL BERHASIL TERKIRIM!</h3>";
    echo "<p>Cek inbox atau spam.</p>";
} else {
    echo "<h3 style='color:red'>GAGAL!</h3>";
}
?>