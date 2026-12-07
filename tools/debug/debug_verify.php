<?php
// debug_verify.php
define('APP_PATH', dirname(__DIR__, 2));
require_once APP_PATH . '/config/config.php';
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