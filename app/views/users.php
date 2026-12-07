<?php
// app/views/users.php

require_once APP_PATH .'/config/config.php';
require_once APP_PATH .'/app/models/UserModel.php';
require_once APP_PATH .'/app/presenters/UserPresenter.php';
require_once APP_PATH .'/app/controllers/UserController.php';

class UserView {
	public function render($formattedUsers) {
		?>
		<!DOCTYPE html>
		<html lang="en" 
			data-api-url            ="<?= API_URL ?>" 
			data-apiarticles-url    ="<?= APIARTICLES_URL ?>" 
			data-api-token          ="<?= API_TOKEN ?>"
			data-is-off 			="<?= IS_OFF ?>"
			data-current-user-roles	="<?= $_SESSION['_user']['roles'] ?? 0 ?>"
			>
		<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<title>Daftar Pengguna</title>
			
			<link rel="icon" type="image/x-icon" href="<?= ASSETS_URL ?>ico/favicon.ico">
			<?php /*
			<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
			
			<!-- jQuery dulu -->
			<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
			<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
			*/ ?>

			<? 
			if(IS_OFF === 0) {
			// STATUS ONLINE : 192.168.0.100
			?>
			
			<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
			<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
			<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
			<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

			<? } else { 
			// STATUS OFFLINE : LOCALHOST
			?>

			<link rel="stylesheet" href="<?= ASSETS_URL ?>offline/bootstrap.min.css?v=<?= time() ?>">
			<link rel="stylesheet" href="<?= ASSETS_URL ?>offline/bootstrap-icons.min.css?v=<?= time() ?>">
			<script src="<?= ASSETS_URL ?>offline/jquery.min.js"></script>
			<script src="<?= ASSETS_URL ?>offline/bootstrap.bundle.min.js"></script>

			<? } ?>

			<!-- users.js terakhir + cache buster -->
			<script src="<?= ASSETS_URL ?>js/users.js?v=<?= time() ?>" defer></script>
		</head>
		<body>

			<?php require_once APP_PATH . '/app/views/dashboard_innerbody.php'; // Tapi hanya navbar ?>

			<div class="container mt-4">

				<div class="container mt-5">
					<h1>Daftar Pengguna</h1>
					<button id="addUserBtn" class="btn btn-success mb-3 me-2">Tambah User</button>
					<button id="resetDb" class="btn btn-outline-danger btn-sm">Reset DB (10)</button>
					<div class="mb-3 d-flex align-items-center">
						<input type="text" id="searchInput" class="form-control me-2" placeholder="Cari berdasarkan nama..." style="max-width: 300px;">
						<span id="resultCount" class="text-muted"></span>
					</div>
					<button id="refresh" class="btn btn-primary mb-3">Refresh Data via AJAX</button>
					<ul id="userList" class="list-group mb-3">
						<?php if (isset($formattedUsers['error'])) { ?>
							<li class="list-group-item text-danger">Gagal memuat data: <?= htmlspecialchars($formattedUsers['error']) ?></li>
						<?php } else { ?>
							<?php foreach ($formattedUsers as $user) { ?>
								<li class="list-group-item"><?= htmlspecialchars($user) ?></li>
							<?php } ?>

						<?php } ?>
					</ul>
					<nav aria-label="Page navigation">
						<ul class="pagination" id="pagination"></ul>
					</nav>
				</div>

				<!-- Modal Detail -->
				<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
					<div class="modal-dialog modal-lg">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">Detail User</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
							</div>
							<div class="modal-body">
								<p><strong>ID:</strong> <span id="detailId"></span></p>
								<p><strong>Nama:</strong> <span id="detailName"></span></p>
								<p><strong>Deskripsi:</strong> <span id="detailDescription"></span></p>
								<p><strong>Email:</strong> <span id="detailEmail"></span></p>
								<p><strong>Dibuat:</strong> <span id="detailDateAdd"></span></p>
								<p><strong>Diperbarui:</strong> <span id="detailDateUpdate"></span></p>

								<hr>
								<h6>Artikel Milik User Ini:</h6>
								<ul class="list-group" id="userArticlesList">
									<!-- Diisi via JS -->
								</ul>
							</div>
							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
							</div>
						</div>
					</div>
				</div>

				<?php if (hasPermission(ROLE_EDIT_USER)) { ?>
				<!-- Modal untuk Edit -->
				<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
					<div class="modal-dialog">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title" id="editModalLabel">Edit Pengguna</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
							</div>
							<div class="modal-body">
								<form id="editForm">
									<input type="hidden" id="editId" name="id">
									<div class="mb-3">
										<label for="editName" class="form-label">Nama</label>
										<input type="text" class="form-control" id="editName" name="name" required>
									</div>
									<div class="mb-3">
										<label for="editDescription" class="form-label">Deskripsi</label>
										<textarea class="form-control" id="editDescription" name="description"></textarea>
									</div>
									<div class="mb-3">
										<label class="form-label">Email <span class="text-danger">*</span></label>
										<input type="email" class="form-control" name="email" id="editEmail" required>
									</div>
									<hr>
									<h6>Izin / Tugas</h6>

									<div class="form-check">
										<input class="form-check-input role-checkbox" type="checkbox" id="role_1" name="roles[]" value="1">
										<label class="form-check-label" for="role_1">Baca Artikel</label>
									</div>

									<div class="form-check">
										<input class="form-check-input role-checkbox" type="checkbox" id="role_2" name="roles[]" value="2">
										<label class="form-check-label" for="role_2">Edit Artikel</label>
									</div>

									<div class="form-check">
										<input class="form-check-input role-checkbox" type="checkbox" id="role_4" name="roles[]" value="4">
										<label class="form-check-label" for="role_4">Publish Artikel</label>
									</div>

									<div class="form-check">
										<input class="form-check-input role-checkbox" type="checkbox" id="role_8" name="roles[]" value="8">
										<label class="form-check-label" for="role_8">Tambah Artikel</label>
									</div>

									<div class="form-check">
										<input class="form-check-input role-checkbox" type="checkbox" id="role_16" name="roles[]" value="16">
										<label class="form-check-label" for="role_16">Hapus Artikel</label>
									</div>

									<div class="form-check">
										<input class="form-check-input role-checkbox" type="checkbox" id="role_32" name="roles[]" value="32">
										<label class="form-check-label" for="role_32">Detail User</label>
									</div>

									<div class="form-check">
										<input class="form-check-input role-checkbox" type="checkbox" id="role_64" name="roles[]" value="64">
										<label class="form-check-label" for="role_64">Edit User</label>
									</div>

									<div class="form-check">
										<input class="form-check-input role-checkbox" type="checkbox" id="role_128" name="roles[]" value="128">
										<label class="form-check-label" for="role_128">Aktifkan User</label>
									</div>

									<div class="form-check">
										<input class="form-check-input role-checkbox" type="checkbox" id="role_256" name="roles[]" value="256">
										<label class="form-check-label" for="role_256">Tambah User</label>
									</div>

									<div class="form-check">
										<input class="form-check-input role-checkbox" type="checkbox" id="role_512" name="roles[]" value="512">
										<label class="form-check-label" for="role_512">Hapus User</label>
									</div>

									<div class="form-check">
										<input class="form-check-input role-checkbox" type="checkbox" id="role_1024" name="roles[]" value="1024">
										<label class="form-check-label" for="role_1024">Atur Role</label>
									</div>

									<!-- Semua Role -->
									<div class="form-check">
										<input class="form-check-input role-checkbox" type="checkbox" 
											   id="role_2047" name="roles[]" value="2047">
										<label class="form-check-label" for="role_2047">Semua Role</label>
									</div>

									<button type="submit" class="btn btn-primary">Simpan</button>
								</form>
							</div>
						</div>
					</div>
				</div>
				<?php } ?>


				<?php if (hasPermission(ROLE_TAMBAH_USER)) { ?>
				<!-- Modal Tambah User -->
				<div class="modal fade" id="createModal" tabindex="-1" aria-hidden="true">
					<div class="modal-dialog">
					<div class="modal-content">
						<div class="modal-header">
							<h5 class="modal-title">Tambah Pengguna Baru</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
						</div>
						<div class="modal-body">
							<form id="createForm">
								<div class="mb-3">
									<label class="form-label">Nama <span class="text-danger">*</span></label>
									<input type="text" class="form-control" name="name" required>
								</div>
								<div class="mb-3">
									<label class="form-label">Deskripsi</label>
									<textarea class="form-control" name="description"></textarea>
								</div>
								<div class="mb-3">
									<label class="form-label">Email <span class="text-danger">*</span></label>
									<input type="email" class="form-control" name="email" required>
								</div>
								<h6>Izin / Tugas</h6>

								<div class="form-check">
									<input class="form-check-input role-checkbox" type="checkbox" id="role_1" name="roles[]" value="1">
									<label class="form-check-label" for="role_1">Baca Artikel</label>
								</div>

								<div class="form-check">
									<input class="form-check-input role-checkbox" type="checkbox" id="role_2" name="roles[]" value="2">
									<label class="form-check-label" for="role_2">Edit Artikel</label>
								</div>

								<div class="form-check">
									<input class="form-check-input role-checkbox" type="checkbox" id="role_4" name="roles[]" value="4">
									<label class="form-check-label" for="role_4">Publish Artikel</label>
								</div>

								<div class="form-check">
									<input class="form-check-input role-checkbox" type="checkbox" id="role_8" name="roles[]" value="8">
									<label class="form-check-label" for="role_8">Tambah Artikel</label>
								</div>

								<div class="form-check">
									<input class="form-check-input role-checkbox" type="checkbox" id="role_16" name="roles[]" value="16">
									<label class="form-check-label" for="role_16">Hapus Artikel</label>
								</div>

								<div class="form-check">
									<input class="form-check-input role-checkbox" type="checkbox" id="role_32" name="roles[]" value="32">
									<label class="form-check-label" for="role_32">Detail User</label>
								</div>

								<div class="form-check">
									<input class="form-check-input role-checkbox" type="checkbox" id="role_64" name="roles[]" value="64">
									<label class="form-check-label" for="role_64">Edit User</label>
								</div>

								<div class="form-check">
									<input class="form-check-input role-checkbox" type="checkbox" id="role_128" name="roles[]" value="128">
									<label class="form-check-label" for="role_128">Aktifkan User</label>
								</div>

								<div class="form-check">
									<input class="form-check-input role-checkbox" type="checkbox" id="role_256" name="roles[]" value="256">
									<label class="form-check-label" for="role_256">Tambah User</label>
								</div>

								<div class="form-check">
									<input class="form-check-input role-checkbox" type="checkbox" id="role_512" name="roles[]" value="512">
									<label class="form-check-label" for="role_512">Hapus User</label>
								</div>

								<div class="form-check">
									<input class="form-check-input role-checkbox" type="checkbox" id="role_1024" name="roles[]" value="1024">
									<label class="form-check-label" for="role_1024">Atur Role</label>
								</div>

								<!-- Semua Role -->
								<div class="form-check">
									<input class="form-check-input role-checkbox" type="checkbox" 
										   id="role_2047" name="roles[]" value="2047">
									<label class="form-check-label" for="role_2047">Semua Role</label>
								</div>
								<button type="submit" class="btn btn-success">Tambah User</button>
							</form>
						</div>
					</div>
					</div>
				</div>
				<?php } ?>

				<script>
					var API_URL = '<?php echo API_URL; ?>';
					var API_TOKEN = '<?php echo API_TOKEN; ?>';
				</script>

				<script src="<?= ASSETS_URL ?>/js/toast.js?v=<?= time() ?>"></script>
				<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1100;"></div>

			</div>

			<script src="<?= ASSETS_URL ?>/js/session-timer.js?v=<?= time() ?>"></script>
		</body>
		</html>
		<?php
	}
}
?>