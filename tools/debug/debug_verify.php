<?php
// debug_verify.php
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
session_start();

$token = $_GET['token'] ?? '';
if (strlen($token) !== 64) die('Token salah');

require_once APP_PATH . '/app/models/LoginTokenModel.php';
$tokenModel = new LoginTokenModel();
$data = $tokenModel->getByToken($token);

if (!$data || $data['used'] || strtotime($data['expires_at']) < time()) {
    die('Token kadaluarsa');
}

$tokenModel->markUsed($data['id']);
$_SESSION['_user']['user_id'] = $data['user_id'];
$_SESSION['_user']['user_name'] = (new UserModel())->getById($data['user_id'])['name'];

echo "<h3>LOGIN BERHASIL!</h3>";
echo "Selamat datang, {$_SESSION['_user']['user_name']}<br>";
echo "<a href='dashboard'>Ke Dashboard</a>";
?>