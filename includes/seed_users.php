<?php
// includes/seed_users.php

define('APP_PATH', dirname(__DIR__)); // naik 1 folder dari includes
require_once APP_PATH . '/config/config.php'; // ini yang define DB_PATH_USERS

require_once APP_PATH . '/app/models/UserModel.php';

$model = new UserModel();

$users = [
    ['Admin MPC1', 'admin@mpc1.local', 'Administrator utama', ROLE_SEMUA],
    ['User 1', 'user1@mpc1.local', 'Pengguna biasa', ROLE_BACA_ARTIKEL],
    ['User 2', 'user2@mpc1.local', 'Pengguna biasa', ROLE_BACA_ARTIKEL],
];

foreach ($users as $u) {
    $existing = $model->getByEmail($u[1]);
    if (!$existing) {
        $id = $model->create($u[0], $u[1], $u[2] ?? '');
        $model->setRoles($id, $u[3]);
        echo "User {$u[1]} berhasil ditambahkan (roles = {$u[3]}).\n";
    } else if (empty($existing['roles'])) {
        $model->setRoles($existing['id'], $u[3]);
        echo "Role {$u[1]} diperbarui menjadi {$u[3]}.\n";
    } else {
        echo "User {$u[1]} sudah ada.\n";
    }
}