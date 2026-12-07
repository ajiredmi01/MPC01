<!-- app/views/login_request.php -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Link Login - MPC1</title>
    <link href="<?= BASE_URL ?>assets/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; padding: 50px; font-family: system-ui; }
        .card { max-width: 500px; margin: auto; }
        .link-box { background: #e9ecef; padding: 15px; border-radius: 8px; word-break: break-all; }
    </style>
</head>
<body>
<div class="container">
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h5>Link Login (Debug Mode)</h5>
        </div>
        <div class="card-body">
            <?php if (isset($_SESSION['debug_link'])): ?>
                <p><strong>Selamat datang, <?= htmlspecialchars($_SESSION['debug_name']) ?>!</strong></p>
                <p>Email: <code><?= htmlspecialchars($_SESSION['debug_email']) ?></code></p>
                <hr>
                <p><strong>Klik link ini untuk login (berlaku 15 menit):</strong></p>
                <div class="link-box">
                    <a href="<?= $_SESSION['debug_link'] ?>" class="btn btn-success btn-sm">Login Sekarang</a>
                    <br><br>
                    <small><strong>Atau copy link:</strong></small><br>
                    <code><?= htmlspecialchars($_SESSION['debug_link']) ?></code>
                </div>
                <hr>
                <a href="<?= BASE_URL ?>login" class="btn btn-secondary btn-sm">Kembali ke Login</a>
            <?php else: ?>
                <p class="text-danger">Link tidak ditemukan. Coba login ulang.</p>
                <a href="<?= BASE_URL ?>login" class="btn btn-primary">Kembali</a>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>