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
						<button id="togglePendingComments" class="btn btn-outline-info btn-sm">
							<i class="bi bi-eye"></i> Tampilkan
						</button>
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
			function loadPendingCommentsArticles() {
				$.ajax({
					url: `${apiArticlesUrl}articles.php?token=${apiToken}&action=getArticlesWithPendingComments`,
					method: 'GET',
					dataType: 'json',
					xhrFields: { withCredentials: true },
					success: res => {
						const $list = $('#pendingCommentsList');
						const total = res.total || 0;
						
						$('#pendingCommentsCount').text(total);
						
						if (total === 0) {
							$list.html('<p class="text-muted"><i class="bi bi-check-circle text-success"></i> Tidak ada komentar yang menunggu approval.</p>');
							return;
						}
						
						let html = '<ul class="list-group">';
						res.data.forEach(art => {
							html += `
								<li class="list-group-item d-flex justify-content-between align-items-center">
									<div>
										<strong>${art.title}</strong>
									</div>
									<div>
										<span class="badge bg-warning text-dark me-2">
											<i class="bi bi-chat-left-dots"></i> ${art.pending_count} pending
										</span>
										<button class="btn btn-sm btn-info view-pending-comments-btn" data-id="${art.id}" title="Lihat komentar">
											<i class="bi bi-eye"></i>
										</button>
									</div>
								</li>
							`;
						});
						html += '</ul>';
						$list.html(html);
					},
					error: () => {
						$('#pendingCommentsList').html('<p class="text-danger">Gagal memuat data.</p>');
					}
				});
			}
			
			// Toggle show/hide pending comments list
			$('#togglePendingComments').on('click', function() {
				const $list = $('#pendingCommentsList');
				const $icon = $(this).find('i');
				
				if ($list.is(':visible')) {
					$list.slideUp();
					$icon.removeClass('bi-eye-slash').addClass('bi-eye');
					$(this).html('<i class="bi bi-eye"></i> Tampilkan');
				} else {
					$list.slideDown();
					$icon.removeClass('bi-eye').addClass('bi-eye-slash');
					$(this).html('<i class="bi bi-eye-slash"></i> Sembunyikan');
				}
			});
			
			// View pending comments - open modal
			$(document).on('click', '.view-pending-comments-btn', function() {
				const articleId = $(this).data('id');
				if (typeof openCommentsModal === 'function') {
					openCommentsModal(articleId);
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