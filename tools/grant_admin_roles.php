<?php
// tools/grant_admin_roles.php
// Beri roles ke seorang user. Jalankan sekali dari CLI:
//   php tools/grant_admin_roles.php                      -> admin@mpc1.local = ROLE_SEMUA (2047)
//   php tools/grant_admin_roles.php user@email 2047      -> email & roles tertentu

define('APP_PATH', dirname(__DIR__));
require_once APP_PATH . '/config/config.php';
require_once APP_PATH . '/app/models/UserModel.php';

$email = $argv[1] ?? 'admin@mpc1.local';
$roles = (int)($argv[2] ?? ROLE_SEMUA);

$model = new UserModel();
$user = $model->getByEmail($email);
if (!$user) {
    echo "User {$email} tidak ditemukan.\n";
    exit(1);
}

$model->setRoles($user['id'], $roles);
echo "OK: {$user['name']} ({$email}) sekarang roles = {$roles}.\n";
echo "Penting: logout lalu login ulang agar session memuat roles baru.\n";
