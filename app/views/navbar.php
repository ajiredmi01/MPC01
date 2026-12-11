<?php
$user = $_SESSION['_user'] ?? null;
$remaining = $user && isset($user['login_expires'])
		? max(0, $user['login_expires'] - time())
		: 0;
$minutes = floor($remaining / 60);
$seconds = $remaining % 60;
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
	<div class="container-fluid">
		<a class="navbar-brand" href="<?= BASE_URL ?>dashboard">MPC1</a>
		<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
			<span class="navbar-toggler-icon"></span>
		</button>
		<div class="collapse navbar-collapse" id="navbarNav">
			<ul class="navbar-nav me-auto">
				<li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>dashboard">Dashboard</a></li>
				<li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>users">Users</a></li>
				<li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>articles">Articles</a></li>
			</ul>
			<?php if ($user): ?>
				<div class="dropdown">
					<a class="btn btn-outline-light dropdown-toggle" id="userMenuToggle" href="#" role="button">
						<i class="bi bi-person-circle"></i> <?= htmlspecialchars($user['user_name']) ?>
						<?php if ($remaining > 0): ?>
							<small class="text-warning">(<span id="sessionTimer" data-remaining="<?= $remaining ?>"><?= $minutes ?>m <?= $seconds ?>s</span>)</small>
						<?php endif; ?>
					</a>
					<ul class="dropdown-menu dropdown-menu-end" id="userMenu">
						<li><a class="dropdown-item" href="<?= BASE_URL ?>profile">
							<i class="bi bi-person"></i> Profil
						</a></li>
						<li><a class="dropdown-item" href="<?= BASE_URL ?>preferensi">
							<i class="bi bi-gear"></i> Preferensi
						</a></li>
						<li><hr class="dropdown-divider"></li>
						<li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout">
							<i class="bi bi-box-arrow-right"></i> Logout
						</a></li>
					</ul>
				</div>

				<!-- MODAL SESI HABIS - VERSI BARU (TANPA FORM) -->
				<div class="modal fade" id="sessionExpireModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
				    <div class="modal-dialog modal-dialog-centered">
				        <div class="modal-content">
				            <div class="modal-header bg-warning text-dark border-0">
				                <h5 class="modal-title">
				                    <i class="bi bi-clock-history"></i> Sesi Login Akan Berakhir
				                </h5>
				            </div>
				            <div class="modal-body text-center py-4">
				                <div class="mb-4">
				                    <i class="bi bi-exclamation-triangle-fill text-warning" style="font-size: 3rem;"></i>
				                </div>
				                <p class="lead">Sesi Anda akan habis dalam</p>
				                <h3 class="text-danger mb-4">
				                    <strong><span id="countdown">60</span> detik</strong>
				                </h3>
				                <p class="text-muted">Klik tombol di bawah untuk login ulang secara otomatis.</p>
				                
				                <a href="<?= BASE_URL ?>login" class="btn btn-primary btn-lg px-5">
				                    <i class="bi bi-box-arrow-in-right"></i> Login Ulang Sekarang
				                </a>
				                
				                <div class="mt-3">
				                    <small class="text-muted">Anda akan diarahkan ke halaman login</small>
				                </div>
				            </div>
				        </div>
				    </div>
				</div>

			<?php else: ?>
				<a href="<?= BASE_URL ?>login" class="btn btn-outline-light">Login</a>
			<?php endif; ?>
		</div>
	</div>
</nav>
<style>
.dropdown-menu.force-open {
	display: block !important;
}
</style>
<script>
(function () {
	var toggle = document.getElementById('userMenuToggle');
	var menu = document.getElementById('userMenu');
	if (!toggle || !menu) return;
	toggle.addEventListener('click', function (e) {
		e.preventDefault();
		e.stopPropagation();
		menu.classList.toggle('force-open');
	});
	document.addEventListener('click', function (e) {
		if (!menu.contains(e.target) && !toggle.contains(e.target)) {
			menu.classList.remove('force-open');
		}
	});
})();
</script>