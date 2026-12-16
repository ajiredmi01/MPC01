<?php
// app/views/dashboard_innerbody.php

	require_once APP_PATH . '/app/views/navbar.php';
	?>

	<!-- DASHBOARD CONTENT -->
	<div class="container mt-4">
		<h2 class="mb-4"><i class="bi bi-speedometer2"></i> Dashboard</h2>

		<h1>Selamat Datang, <strong><?= htmlspecialchars($_SESSION['_user']['user_name'] ?? 'Guest') ?></strong>!</h1>
		<p>Email: <?= htmlspecialchars($_SESSION['_user']['user_email'] ?? '-') ?></p>
		<hr>

		<div class="row g-4">
			<!-- STAT: USER ONLINE -->
			<div class="col-md-4">
				<div class="card stat-card border-success shadow-sm">
					<div class="card-body text-center">
						<h5 class="card-title text-success"><i class="bi bi-person-check-fill"></i> User Online</h5>
						<h3 class="text-success" id="onlineUsers">0</h3>
						<p class="text-muted">Saat ini aktif</p>
					</div>
				</div>
			</div>

			<!-- STAT: TOTAL PENGGUNA -->
			<div class="col-md-4">
				<div class="card stat-card border-primary shadow-sm">
					<div class="card-body text-center">
						<h5 class="card-title text-primary"><i class="bi bi-people-fill"></i> Total Pengguna</h5>
						<h3 class="text-primary" id="totalUsers">0</h3>
						<p class="text-muted">Terdaftar di sistem</p>
					</div>
				</div>
			</div>

			<!-- STAT: TOTAL ARTIKEL -->
			<div class="col-md-4">
				<div class="card stat-card border-info shadow-sm">
					<div class="card-body text-center">
						<h5 class="card-title text-info"><i class="bi bi-journal-text"></i> Artikel</h5>
						<h3 class="text-info" id="totalArticles">0</h3>
						<p class="text-muted">Total dipublikasikan</p>
					</div>
				</div>
			</div>
		</div>

		<?php if($_GET['url'] === 'dashboard') { ?>
		<!-- ARTIKEL TERBARU (PINTEREST STYLE) - Hanya tampil di Dashboard -->
		<div class="mt-5">
			<h3 class="mb-4"><i class="bi bi-newspaper"></i> Artikel Terbaru</h3>
			<div class="row g-4" id="latestArticlesGrid">
				<!-- Cards akan dimuat via JavaScript -->
				<div class="col-12 text-center text-muted">Memuat artikel...</div>
			</div>
		</div>
		<?php } ?>

	<?php if($_GET['url']==='articles') { ?>

				<!-- STATISTIK: TREN KUNJUNGAN (SVG murni) + TOP THREAD KOMENTAR -->
				<div class="mt-5" id="statistikSection">
					<div class="row g-3">
						<div class="col-12 col-lg-7">
							<div class="card shadow-sm h-100">
								<div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
									<span class="fw-bold"><i class="bi bi-graph-up text-primary"></i> Statistik Kunjungan</span>
									<div class="btn-group btn-group-sm" role="group" id="visitTrendTabs">
										<button type="button" class="btn btn-outline-primary" data-days="7">7 hari</button>
										<button type="button" class="btn btn-outline-primary active" data-days="30">30 hari</button>
										<button type="button" class="btn btn-outline-primary" data-days="90">90 hari</button>
									</div>
								</div>
								<div class="card-body">
									<div id="visitTrendChart"><p class="text-muted">Memuat...</p></div>
									<div class="d-flex gap-3 small text-muted mt-2">
										<span><span class="d-inline-block rounded" style="width:10px;height:10px;background:#0d6efd"></span> Kunjungan/hari</span>
										<span id="visitTrendTotal"></span>
									</div>
								</div>
							</div>
						</div>
						<div class="col-12 col-lg-5">
							<div class="card shadow-sm h-100">
								<div class="card-header bg-white fw-bold"><i class="bi bi-fire text-danger"></i> Komentar Paling Banyak Dibalas</div>
								<div class="card-body" id="topThreadsList"><p class="text-muted">Memuat...</p></div>
							</div>
						</div>
					</div>

					<div class="row g-3 mt-3">
						<div class="col-12 col-lg-7">
							<div class="card shadow-sm h-100">
								<div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
									<span class="fw-bold"><i class="bi bi-graph-up-arrow text-success"></i> Grafik Pertumbuhan</span>
									<div class="btn-group btn-group-sm" role="group" id="growthChartTabs">
										<button type="button" class="btn btn-outline-success" data-days="7">7 hari</button>
										<button type="button" class="btn btn-outline-success active" data-days="30">30 hari</button>
										<button type="button" class="btn btn-outline-success" data-days="90">90 hari</button>
									</div>
								</div>
								<div class="card-body">
									<div id="growthChart"><p class="text-muted">Memuat...</p></div>
									<div class="d-flex gap-3 flex-wrap small text-muted mt-2" id="growthChartLegend">
										<span><span class="d-inline-block rounded" style="width:10px;height:10px;background:#0d6efd"></span> Judul artikel</span>
										<span><span class="d-inline-block rounded" style="width:10px;height:10px;background:#198754"></span> Komentar</span>
										<span><span class="d-inline-block rounded" style="width:10px;height:10px;background:#fd7e14"></span> Komentator unik</span>
										<span><span class="d-inline-block rounded" style="width:10px;height:10px;background:#6f42c1"></span> Internal link baru ([[Judul::token]])</span>
									</div>
								</div>
							</div>
						</div>
						<div class="col-12 col-lg-5">
							<div class="card shadow-sm h-100">
								<div class="card-header bg-white fw-bold"><i class="bi bi-link-45deg text-primary"></i> Artikel Paling Banyak Direferensikan <small class="text-muted fw-normal">(dari internal link [[Judul::token]])</small></div>
								<div class="card-body" id="topReferencedList" style="max-height:420px;overflow-y:auto"><p class="text-muted">Memuat...</p></div>
							</div>
						</div>
					</div>

					<div class="row g-3 mt-3">
						<div class="col-12 col-lg-7">
							<div class="card shadow-sm h-100">
								<div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
									<span class="fw-bold"><i class="bi bi-rocket-takeoff text-success"></i> Perkembangan Artikel</span>
									<ul class="nav nav-pills nav-fill growth-tabs" id="growthTabs">
										<li class="nav-item"><button type="button" class="nav-link active py-1 px-2" data-tab="fastest" title="Selisih tanggal artikel dengan komentar pertama">⚡ Tercepat</button></li>
										<li class="nav-item"><button type="button" class="nav-link py-1 px-2" data-tab="promotion" title="Publish >= 7 hari dengan kunjungan paling sedikit">📣 Butuh Promosi</button></li>
										<li class="nav-item"><button type="button" class="nav-link py-1 px-2" data-tab="actions" title="Copy markdown / unduh PDF / unduh markdown">📋 Copy/Unduh</button></li>
										<li class="nav-item"><button type="button" class="nav-link py-1 px-2" data-tab="votes" title="Penilaian pembaca (wajib login)">⭐ Rating</button></li>
									</ul>
								</div>
								<div class="card-body" id="growthList" style="max-height:420px;overflow-y:auto"><p class="text-muted">Memuat...</p></div>
							</div>
						</div>
						<div class="col-12 col-lg-5">
							<div class="card shadow-sm h-100">
								<div class="card-header bg-white fw-bold"><i class="bi bi-people text-primary"></i> Statistik Penulis</div>
								<div class="card-body p-0" id="authorStats" style="max-height:420px;overflow-y:auto"><p class="text-muted m-3">Memuat...</p></div>
							</div>
						</div>
					</div>

					<div class="row g-3 mt-3">
						<div class="col-12">
							<div class="card shadow-sm">
								<div class="card-header bg-white fw-bold"><i class="bi bi-chat-heart text-info"></i> Komentator Paling Aktif <small class="text-muted fw-normal">(jumlah artikel berbeda yang dikomentarinya)</small></div>
								<div class="card-body" id="activeCommenters"><p class="text-muted">Memuat...</p></div>
							</div>
						</div>
					</div>
				</div>

				<!-- DAFTAR JUDUL YANG TIDAK DITEMUKAN -->
				<div class="mt-5" id="emptyTitlesSection">
					<div class="d-flex justify-content-between align-items-center mb-3">
					<h4 class="m-0" id="emptyTitlesHeading"><i class="bi bi-exclamation-triangle text-warning"></i> Judul Wiki Belum Dibuat</h4>
						<?php if ($_GET['url'] === 'articles'){ ?>
							<button id="reloadEmptyTitles" class="btn btn-outline-warning btn-sm" style="display:none;" title="Muat ulang daftar judul">
								<i class="bi bi-arrow-clockwise"></i> Reload
							</button>
							<button id="toggleEmptyTitles" class="btn btn-outline-warning btn-sm">
								<i class="bi bi-eye"></i> Tampilkan
							</button>
						<?php } ?>
					</div>
					<!-- PENCARIAN JUDUL (filter sisi klien, JS saja) -->
					<div id="emptyTitlesSearchWrap" style="display:none;" class="mb-3">
						<div class="input-group input-group-sm">
							<span class="input-group-text"><i class="bi bi-search"></i></span>
							<input type="text" id="emptyTitlesSearch" class="form-control" placeholder="Cari judul di daftar ini..." autocomplete="off">
							<button class="btn btn-outline-secondary" id="emptyTitlesSearchClear" type="button">Reset</button>
						</div>
						<small class="text-muted" id="emptyTitlesSearchInfo"></small>
					</div>
					<div id="emptyTitlesList" style="<?= ($_GET['url'] === 'articles') ? 'display: none;' : '' ?>">
						<?php if ($_GET['url'] !== 'articles'){ ?>
							<p class="text-muted">Memuat...</p>
						<?php } ?>
					</div>
				</div>

				<!-- DAFTAR ARTIKEL DENGAN KOMENTAR PENDING -->
				<div class="mt-5" id="pendingCommentsSection">
					<div class="d-flex justify-content-between align-items-center mb-3">
						<h4 class="m-0" id="pendingCommentsHeading">
							<i class="bi bi-chat-left-dots text-info"></i> Artikel dengan Komentar Belum Approval 
							<span class="badge bg-info" id="pendingCommentsCount">0</span>
						</h4>
						<button id="reloadPendingComments" class="btn btn-outline-info btn-sm" style="display:none;" title="Muat ulang daftar artikel">
							<i class="bi bi-arrow-clockwise"></i> Reload
						</button>
						<button id="togglePendingComments" class="btn btn-outline-info btn-sm">
							<i class="bi bi-eye"></i> Tampilkan
						</button>
					</div>
					<!-- PENCARIAN ARTIKEL PENDING (filter sisi klien, JS saja) -->
					<div id="pendingCommentsSearchWrap" style="display:none;" class="mb-3">
						<div class="input-group input-group-sm">
							<span class="input-group-text"><i class="bi bi-search"></i></span>
							<input type="text" id="pendingCommentsSearch" class="form-control" placeholder="Cari judul artikel di daftar ini..." autocomplete="off">
							<button class="btn btn-outline-secondary" id="pendingCommentsSearchClear" type="button">Reset</button>
						</div>
						<small class="text-muted" id="pendingCommentsSearchInfo"></small>
					</div>
					<div id="pendingCommentsList" style="display: none;">
						<p class="text-muted">Memuat...</p>
					</div>
				</div>

		<?php } ?>

		<!-- DIALOG: daftar judul artikel yang memuat referensi [[*Judul]]
		     (dibuka dari tombol "Sesuaikan konteks di artikel") -->
		<div class="modal fade" id="wikiContextModal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="wikiContextModalTitle">Referensi wiki</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
					</div>
					<div class="modal-body">
						<p class="text-muted small mb-2">Klik judul artikel di bawah untuk membukanya di mode edit:</p>
						<div class="list-group" id="wikiContextList">
							<p class="text-muted">Memuat...</p>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
					</div>
				</div>
			</div>
		</div>

	<?php if($_GET['url']==='articles') { ?>

			<!-- Modal Cek Artikel Terkait -->
			<div class="modal fade" id="checkRelatedModal" tabindex="-1" aria-hidden="true">
				<div class="modal-dialog modal-dialog-centered">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">Artikel Terkait: <span id="checkModalTitle"></span></h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
							</div>
							<div class="modal-body">
								<div id="checkRelatedList">
									<p class="text-muted">Memuat...</p>
								</div>
							</div>
							<div class="modal-footer" id="checkModalFooter">
								<!-- Tombol akan ditambahkan via JS -->
							</div>
						</div>
				</div>
			</div>
	<?php } ?>

	<script>
		$(document).ready(function () {
			const apiToken = document.documentElement.dataset.apiToken;
			const apiUrl = document.documentElement.dataset.apiUrl;
			const apiArticlesUrl = document.documentElement.dataset.apiarticlesUrl;

			// LOAD TOTAL USERS
			$.ajax({
				url: `${apiUrl}users.php?token=${apiToken}&action=getUsers&limit=1`,
				method: 'GET',
				dataType: 'json',
				xhrFields: { withCredentials: true },
				success: data => $('#totalUsers').text(Array.isArray(data) ? data.length : 0),
				error: () => $('#totalUsers').text('?')
			});
			
			// LOAD TOTAL ARTICLES
			$.ajax({
				url: `${apiArticlesUrl}articles.php?token=${apiToken}&action=getAll&limit=1`,
				method: 'GET',
				dataType: 'json',
				xhrFields: { withCredentials: true },
				success: res => $('#totalArticles').text(res.total || 0),
				error: () => $('#totalArticles').text('?')
			});

			// LOAD LATEST ARTICLES (Pinterest Style)
			$.ajax({
				url: `${apiArticlesUrl}articles.php?token=${apiToken}&action=getAll&limit=10&offset=0`,
				method: 'GET',
				dataType: 'json',
				xhrFields: { withCredentials: true },
				success: res => {
				const $grid = $('#latestArticlesGrid');
				$grid.empty();

				if (!res || !res.data || res.data.length === 0) {
					$grid.html('<div class="col-12 text-center text-muted">Tidak ada artikel</div>');
					return;
				}

				// Helper function to extract image URL from markdown
				const extractImageUrl = (content) => {
					if (!content) return null;
					// Match pattern: ![...](url)
					const match = content.match(/!\[.*?\]\((.*?)\)/);
					return match ? match[1] : null;
				};

				// Helper function to clean markdown from text
				const cleanMarkdown = (text) => {
					if (!text) return '';
					return text
						// Remove images: ![alt](url)
						.replace(/!\[.*?\]\(.*?\)/g, '')
						// Remove links: [text](url)
						.replace(/\[.*?\]\(.*?\)/g, '')
						// Remove bold/italic: **text**, *text*, __text__, _text_
						.replace(/[\*_]{1,2}(.*?)[\*_]{1,2}/g, '$1')
						// Remove strikethrough: ~~text~~
						.replace(/~~(.*?)~~/g, '$1')
						// Remove code blocks: ```...```
						.replace(/```[\s\S]*?```/g, '')
						// Remove inline code: `text`
						.replace(/`([^`]+)`/g, '$1')
						// Remove headings: # text
						.replace(/^#+\s+/gm, '')
						// Remove blockquotes: > text
						.replace(/^>\s*/gm, '')
						// Remove list markers: - text, * text, + text, 1. text
						.replace(/^[-*+]\s+/gm, '')
						.replace(/^\d+\.\s+/gm, '')
						// Remove horizontal rules: ---, ***, ___
						.replace(/^[-*_]{3,}$/gm, '')
						// Replace multiple newlines with single space
						.replace(/\n+/g, ' ')
						// Remove extra spaces
						.replace(/\s+/g, ' ')
						.trim();
				};

				res.data.forEach(article => {
					// Get first character for icon (if no image)
					const firstChar = (article.title || 'A')[0].toUpperCase();
					
					// Extract image URL from markdown content
					const imageUrl = extractImageUrl(article.content);
					
					// Clean preview text (remove all markdown)
					const preview = cleanMarkdown(article.content).substring(0, 100);

					// Create image element or icon
					let imageHtml;
					if (imageUrl) {
						imageHtml = `<img src="${imageUrl}" alt="${article.title}" class="w-100 h-100" style="object-fit: cover;">`;
					} else {
						imageHtml = `<span style="font-size: 3rem;">${firstChar}</span>`;
					}

					const card = `
						<div class="col-12 col-sm-6 col-lg-4 col-xl-3">
							<div class="article-card" data-id="${article.id}">
								<div class="article-card-image">
									${imageHtml}
								</div>
								<div class="article-card-body">
									<h5 class="article-card-title">${article.title || 'Untitled'}</h5>
									<p class="article-card-content">${preview}...</p>
									<div class="article-card-stats">
										<div class="article-card-stat">
											<i class="bi bi-eye"></i>
											<span>${article.views || 0}</span>
										</div>
										<div class="article-card-stat">
											<i class="bi bi-hand-thumbs-up"></i>
											<span>0</span>
										</div>
										<div class="article-card-stat">
											<i class="bi bi-chat-dots"></i>
											<span>0</span>
										</div>
									</div>
								</div>
							</div>
						</div>
					`;
					$grid.append(card);
				});

				// Click handler untuk membuka detail artikel versi admin.
				// Modal detail (#detailModal) hanya ada di halaman articles —
				// trigger .detail-btn di dashboard tidak akan berbuat apa-apa,
				// jadi kartu (termasuk thumbnail) mengarah ke halaman articles
				// dengan parameter ?detail=<id> yang otomatis membuka modal
				// detail versi admin (ditangani articles.js).
				$grid.off('click', '.article-card').on('click', '.article-card', function() {
					const id = $(this).data('id');
					window.location.href = '<?= BASE_URL ?>articles?detail=' + encodeURIComponent(id);
				});
				},
				error: () => {
					$('#latestArticlesGrid').html('<div class="col-12 text-center text-danger">Gagal memuat artikel</div>');
				}
			});

			// === LOAD ARTIKEL DENGAN KOMENTAR PENDING ===
			// Layout KARTU 2 KOLOM responsif (sama dengan "Judul Wiki Belum Dibuat"):
			// spinner memuat, cache-buster, kartu col-12 col-md-6, filter pencarian klien.
			function pcEscapeHtml(text) {
				const div = document.createElement('div');
				div.textContent = text == null ? '' : String(text);
				return div.innerHTML;
			}

			function resetPendingCommentsFilter() {
				$('#pendingCommentsSearch').val('');
				$('#pendingCommentsSearchInfo').text('');
				$('#pendingCommentsList .row > div').show();
			}

			function loadPendingCommentsArticles() {
				// ANIMASI MEMUAT: spinner sebelum daftar tampil (sama dengan daftar judul)
				$('#pendingCommentsList').html(`
					<div class="text-center py-5 pc-loading">
						<div class="spinner-border text-info" role="status" aria-hidden="true"></div>
						<p class="mt-2 mb-0 text-muted">Memuat daftar artikel...</p>
					</div>
				`);
				// CACHE-BUSTER: data selalu fresh, angka badge ikut benar setelah approval
				const cacheBust = new Date().getTime();
				$.ajax({
					url: `${apiArticlesUrl}articles.php?token=${apiToken}&action=getArticlesWithPendingComments&_=${cacheBust}`,
					method: 'GET',
					dataType: 'json',
					xhrFields: { withCredentials: true },
					success: res => {
						const $list = $('#pendingCommentsList').empty();
						const total = res.total || 0;
						
						$('#pendingCommentsCount').text(total);
						
						if (total === 0) {
							$list.html('<p class="text-muted"><i class="bi bi-check-circle text-success"></i> Tidak ada komentar yang menunggu approval.</p>');
							return;
						}
						
						// KARTU 2 KOLOM RESPONSIF (persis layout "Judul Wiki Belum Dibuat")
						const $row = $('<div class="row g-3"></div>');
						res.data.forEach(art => {
							const title = pcEscapeHtml(art.title);
							$row.append(`
								<div class="col-12 col-md-6">
									<div class="card h-100 shadow-sm">
										<div class="card-body d-flex flex-column justify-content-center gap-2">
											<strong class="title-multiline">${title}</strong>
											<div class="d-flex flex-wrap gap-1 align-items-center">
												<span class="badge bg-warning text-dark" title="Jumlah komentar menunggu approval">
													<i class="bi bi-chat-left-dots"></i> ${art.pending_count} pending
												</span>
												<button class="btn btn-sm btn-info view-pending-comments-btn" data-id="${art.id}" title="Lihat komentar">
													<i class="bi bi-eye"></i> Lihat
												</button>
											</div>
										</div>
									</div>
								</div>
							`);
						});
						$list.append($row);
						resetPendingCommentsFilter();
					},
					error: () => {
						$('#pendingCommentsList').html('<p class="text-danger">Gagal memuat data.</p>');
					}
				});
			}
			
			// Toggle show/hide pending comments list (+ tampil/sembunyi Reload & pencarian,
			// perilaku sama dengan toggle "Judul Wiki Belum Dibuat")
			$('#togglePendingComments').on('click', function() {
				const $list = $('#pendingCommentsList');
				
				if ($list.is(':visible')) {
					$list.slideUp();
					$(this).html('<i class="bi bi-eye"></i> Tampilkan').removeClass('btn-outline-secondary').addClass('btn-outline-info');
					$('#pendingCommentsSearchWrap').slideUp(200);
					$('#reloadPendingComments').hide();
					resetPendingCommentsFilter();
				} else {
					$(this).html('<i class="bi bi-eye-slash"></i> Sembunyikan').removeClass('btn-outline-info').addClass('btn-outline-secondary');
					$list.slideDown();
					$('#pendingCommentsSearchWrap').slideDown(200);
					$('#reloadPendingComments').show();
				}
			});

			// Tombol reload daftar artikel pending (tampil saat daftar terbuka)
			$(document).on('click', '#reloadPendingComments', function () {
				const $btn = $(this);
				$btn.prop('disabled', true).html('<i class="bi bi-arrow-clockwise"></i> Memuat...');
				loadPendingCommentsArticles();
				setTimeout(() => {
					$btn.prop('disabled', false).html('<i class="bi bi-arrow-clockwise"></i> Reload');
				}, 500);
			});

			// PENCARIAN ARTIKEL PENDING (filter sisi klien — cukup JS, tanpa API)
			$(document).on('input', '#pendingCommentsSearch', function () {
				const q = this.value.trim().toLowerCase();
				const $cards = $('#pendingCommentsList .row > div');
				if (!$cards.length) return;
				let visible = 0;
				$cards.each(function () {
					const t = $(this).find('.title-multiline').text().toLowerCase();
					const show = !q || t.indexOf(q) !== -1;
					$(this).toggle(show);
					if (show) visible++;
				});
				const total = $cards.length;
				$('#pendingCommentsSearchInfo').text(q ? `Menampilkan ${visible} dari ${total} artikel` : '');
			});

			$(document).on('click', '#pendingCommentsSearchClear', function () {
				resetPendingCommentsFilter();
			});
			
			// View pending comments - open modal
			// mode 'pending': navigasi < > hanya antar artikel yang punya komentar belum di-approve;
			// jika semua komentar sudah di-approve, dialog tidak dibuka.
			$(document).on('click', '.view-pending-comments-btn', function() {
				const articleId = $(this).data('id');
				if (typeof openCommentsModal === 'function') {
					openCommentsModal(articleId, 'pending');
				} else {
					// Fallback jika fungsi tidak tersedia
					alert('Silakan buka halaman Articles untuk melihat komentar.');
				}
			});
			
			// Jadikan fungsi global agar bisa dipanggil dari articles.js
			window.loadPendingCommentsArticles = loadPendingCommentsArticles;
			
			// Panggil saat load
			loadPendingCommentsArticles();
		});
	</script>