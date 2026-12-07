<?php
// app/views/public/articles_list.php

// DATA DARI CONTROLLER
$articles   = $this->articles ?? [];
$total      = $this->total ?? 0;
$page       = $this->page ?? 1;
$query      = $this->query ?? '';
$is_search  = $this->is_search ?? false;

$limit = 10;
$totalPages = ceil($total / $limit);
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>
		<?= $is_search ? 'Hasil Pencarian: ' . htmlspecialchars($query) : 'Daftar Artikel' ?> - MPC1
	</title>
	<meta name="description" content="<?= $is_search ? 'Hasil pencarian "' . htmlspecialchars($query) . '"' : 'Kumpulan artikel pengetahuan dari MPC1' ?>.">
	<link href="<?= ASSETS_URL ?>css/articles.css" rel="stylesheet">
	<link rel="canonical" href="<?= BASE_URL ?><?= $is_search ? 'artikel/search/' . slugify($query) : 'artikel' ?>">
	<link rel="icon" href="<?= ASSETS_URL ?>ico/favicon.ico">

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
<body class="bg-light">
	<!-- NAVBAR -->
	<nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
		<div class="container">
			<a class="navbar-brand fw-bold" href="<?= BASE_URL ?>">MPC1</a>
			<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
				<span class="navbar-toggler-icon"></span>
			</button>
			<div class="collapse navbar-collapse" id="nav">
				<ul class="navbar-nav ms-auto">
					<li class="nav-item"><a class="nav-link <?= !$is_search ? 'active' : '' ?>" href="<?= BASE_URL ?>artikel">Artikel</a></li>
					<li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>login">Login</a></li>
				</ul>
			</div>
		</div>
	</nav>

	<!-- CONTENT -->
	<div class="container my-5">
		<div class="row">
			<div class="col-lg-8 mx-auto">

				<form method="GET" action="<?= BASE_URL ?>artikel" class="mb-4">
				    <div class="input-group input-group-lg shadow-sm">
						<input type="text" 
						       name="search" 
						       class="form-control" 
						       placeholder="<?= $is_search ? 'Cari lagi...' : 'Cari artikel...' ?>" 
						       value="<?= $is_search ? htmlspecialchars($query) : '' ?>" 
						       required>
				        <button class="btn btn-primary" type="submit">
				            <i class="bi bi-search"></i> Cari
				        </button>
				    </div>
				</form>

				<!-- JUDUL DINAMIS -->
				<?php if ($is_search): ?>
					<h1 class="mb-4 text-center">Hasil Pencarian: <strong>"<?= htmlspecialchars($query) ?>"</strong></h1>
					<p class="text-muted text-center"><?= $total ?> artikel ditemukan</p>
				<?php else: ?>
					<h1 class="mb-4 text-center">Daftar Artikel Publik</h1>
				<?php endif; ?>

				<?php if (empty($articles)): ?>
					<div class="alert alert-info text-center">
						<?= $is_search ? 'Tidak ada hasil ditemukan.' : 'Belum ada artikel yang dipublikasikan.' ?>
					</div>
				<?php else: ?>
					<div class="row row-cols-1 row-cols-md-2 g-4">
						<?php foreach ($articles as $art): ?>
							<div class="col">
								<div class="card h-100 shadow-sm hover-shadow">
									<div class="card-body d-flex flex-column">
										<h5 class="card-title">										<!-- Contoh: /artikel/linux-security-modules-lsm, /artikel/mandatory-access-control-mac -->											<a href="<?= BASE_URL ?>artikel/<?= $art['slug'] ?>" class="text-decoration-none text-primary">
												<?= htmlspecialchars($art['title']) ?>
											</a>
										</h5>
										<p class="card-text text-muted small">
											<i class="bi bi-calendar"></i> <?= date('d M Y', strtotime($art['date_add'])) ?>
											&nbsp; | &nbsp;
											<i class="bi bi-eye"></i> <?= $art['views'] ?? 0 ?> views
										</p>
										<p class="card-text flex-grow-1">
											<?= substr(strip_tags(cleanMarkdown($art['content'])), 0, 200) ?>...
										</p>
										<a href="<?= BASE_URL ?>artikel/<?= $art['slug'] ?>" class="btn btn-outline-primary btn-sm mt-2">
											Baca Selengkapnya →
										</a>
									</div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>

					<!-- PAGINATION -->
					<?php if ($total > $limit): ?>
					<nav class="mt-5">
					<ul class="pagination justify-content-center">
					<?php for ($i = 1; $i <= $totalPages; $i++): ?>
					<li class="page-item <?= $i == $page ? 'active' : '' ?>">
					    <a class="page-link" href="<?= BASE_URL ?>artikel<?= $is_search ? '/search/' . slugify($query) : '' ?>?page=<?= $i ?>">
					        <?= $i ?>
					    </a>
					</li>
					<?php endfor; ?>
					</ul>
					</nav>
					<?php endif; ?>

				<?php endif; ?>
			</div>
		</div>
	</div>

	<!-- FOOTER -->
	<footer class="bg-dark text-white py-4 mt-5">
		<div class="container text-center">
			<small>&copy; <?= date('Y') ?> MPC1. All rights reserved.</small>
		</div>
	</footer>

	<style>
		.hover-shadow:hover { box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15)!important; transition: .3s; }
	</style>
</body>
</html>