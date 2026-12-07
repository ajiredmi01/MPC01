<?php
// includes/seed_users.php

define('APP_PATH', dirname(__DIR__)); // naik 1 folder dari includes
require_once APP_PATH . '/config/config.php'; // ini yang define DB_PATH_USERS

require_once APP_PATH . '/app/models/UserModel.php';

$model = new UserModel();

$users = [
    ['Admin MPC1', 'admin@mpc1.local', 'Administrator utama'],
    ['User 1', 'user1@mpc1.local', 'Pengguna biasa'],
    ['User 2', 'user2@mpc1.local', 'Pengguna biasa'],
];

foreach ($users as $u) {
    if (!$model->getByEmail($u[1])) {
        $model->create($u[0], $u[1], $u[2] ?? '');
        echo "User {$u[1]} berhasil ditambahkan.\n";
    } else {
        echo "User {$u[1]} sudah ada.\n";
    }
}