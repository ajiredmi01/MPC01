<!-- app/views/login.php -->
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Login - MPC1</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<style>
		.login-card { max-width: 400px; }
		body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
		.debug-badge { position: absolute; top: 10px; right: 10px; }
	</style>
</head>
<body class="d-flex align-items-center min-vh-100">

	<div class="container">
		<div class="card login-card mx-auto shadow-lg position-relative">
			<?php if (EMAIL_DEBUG_MODE): ?>
			<span class="badge bg-warning text-dark debug-badge">🔧 DEBUG MODE</span>
			<?php endif; ?>
			
			<div class="card-body p-5">
				<h3 class="text-center mb-4">🔐 MPC1 Login</h3>
				
				<?php if (isset($_SESSION['error'])): ?>
					<div class="alert alert-danger alert-dismissible fade show" role="alert">
						<?= htmlspecialchars($_SESSION['error']) ?>
						<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
					</div>
					<?php unset($_SESSION['error']); ?>
				<?php endif; ?>
				
				<?php if (isset($_SESSION['success'])): ?>
					<div class="alert alert-success alert-dismissible fade show" role="alert">
						<?= htmlspecialchars($_SESSION['success']) ?>
						<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
					</div>
					<?php unset($_SESSION['success']); ?>
				<?php endif; ?>

				<?php if (isset($_GET['expired'])): ?>
				  <div class="alert alert-warning alert-dismissible fade show" role="alert">
				    ⏱️ Sesi login Anda telah kadaluarsa. Silakan login ulang.
				    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
				  </div>
				<?php endif; ?>

				<form method="POST" name="login" action="<?= BASE_URL ?>login">
					<div class="mb-3">
						<label class="form-label">📧 Email</label>
						<input type="email" name="email" class="form-control" required placeholder="nama@contoh.com" autocomplete="email">
					</div>
					<button type="submit" name="submitlogin" class="btn btn-primary w-100">✉️ Kirim Link Login</button>
				</form>

				<?php if (EMAIL_DEBUG_MODE && isset($_SESSION['debug']['debug_link'])): ?>
				<hr>
				<div class="alert alert-warning">
					<h5 class="alert-heading">🔧 DEBUG MODE - Development Only</h5>
					<p><strong>Pengguna:</strong> <?= htmlspecialchars($_SESSION['debug']['debug_name']) ?></p>
					<p><strong>Email:</strong> <code><?= htmlspecialchars($_SESSION['debug']['debug_email']) ?></code></p>
					<div class="mt-3">
						<?= $_SESSION['debug']['debug_link'] ?>
					</div>
					<hr class="my-3">
					<small>⏰ Link ini berlaku selama <?= LOGIN_TOKEN_EXPIRE_MINS ?> menit. Mode debug hanya ditampilkan di development environment.</small>
				</div>
				<?php unset($_SESSION['debug']); ?>
				<?php endif; ?>

				<hr class="my-4">
				<p class="text-center text-muted small">
					© <?= date('Y') ?> MPC1 System<br>
					Hubungi administrator jika ada masalah login
				</p>
			</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>