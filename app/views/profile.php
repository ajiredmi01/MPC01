<?php
// app/views/profile.php

$user = $_SESSION['_user'];
$fullUser = $this->userModel->getById($user['user_id']); // jika butuh data tambahan
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - <?= htmlspecialchars($user['user_name']) ?></title>
    <?php if (IS_OFF === 0): ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php else: ?>
        <link rel="stylesheet" href="<?= ASSETS_URL ?>/offline/bootstrap.min.css?v=<?= time() ?>">
        <link rel="stylesheet" href="<?= ASSETS_URL ?>/offline/bootstrap-icons.min.css?v=<?= time() ?>">
        <script src="<?= ASSETS_URL ?>/offline/jquery.min.js"></script>
        <script src="<?= ASSETS_URL ?>/offline/bootstrap.bundle.min.js"></script>
    <?php endif; ?>
</head>
<body>
    <?php require_once APP_PATH . '/app/views/navbar.php'; ?>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5><i class="bi bi-person"></i> Profil Pengguna</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>ID:</strong> <?= $user['user_id'] ?></p>
                        <p><strong>Nama:</strong> <?= htmlspecialchars($user['user_name']) ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($user['user_email']) ?></p>
                        <p><strong>Deskripsi:</strong> <?= nl2br(htmlspecialchars($user['user_desc'])) ?: '<em>Tidak ada</em>' ?></p>
                        <p><strong>Login:</strong> <?= $user['login_time'] ?></p>
                    </div>
                    <div class="card-footer text-center">
                        <a href="<?= BASE_URL ?>dashboard" class="btn btn-primary">Kembali ke Dashboard</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>