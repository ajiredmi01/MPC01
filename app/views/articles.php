<?php
// app/views/articles.php

require_once APP_PATH .'/config/config.php';
require_once APP_PATH .'/app/models/ArticleModel.php';
require_once APP_PATH .'/app/presenters/ArticlePresenter.php';
require_once APP_PATH .'/app/controllers/ArticleController.php';

class ArticleView {
	public function render() {
		?>
		<!DOCTYPE html>
		<html lang="en" 
			data-api-baseurl		="<?= BASE_URL ?>" 
			data-api-url			="<?= API_URL ?>" 
			data-apiarticles-url	="<?= APIARTICLES_URL ?>" 
			data-api-token			="<?= API_TOKEN ?>"
			data-current-user-id	="<?= IDUSER ?>"
			data-is-off 			="<?= IS_OFF ?>"
			data-current-user-roles	="<?= $_SESSION['_user']['roles'] ?? 0 ?>"
			>
		<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<title>Daftar Artikel</title>
			<link rel="icon" type="image/x-icon" href="<?= ASSETS_URL ?>ico/favicon.ico">

			<!-- KaTeX + Auto Render (PASTI JALAN!) -->
			<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.10/dist/katex.min.css">

			<script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.10/dist/katex.min.js"></script>
			<script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.10/dist/contrib/auto-render.min.js"></script>

			<script>
			// PASTIKAN KAtex AUTO RENDER JALAN SETELAH SEMUA SCRIPT SELESAI!
			document.addEventListener("DOMContentLoaded", function() {
				if (typeof renderMathInElement !== "undefined") {
					// Render seluruh body (untuk konten statis)
					renderMathInElement(document.body, {
						delimiters: [
							{left: "$$", right: "$$", display: true},
							{left: "\\[", right: "\\]", display: true},
							{left: "\\(", right: "\\)", display: false}
						],
						throwOnError: false,
						errorColor: "#cc0000",
						strict: false
					});

					// BUAT FUNGSI GLOBAL AGAR BISA DIPANGGIL ULANG
					window.renderKaTeX = function(element) {
						if (typeof renderMathInElement === "function" && element) {
							renderMathInElement(element, {
								delimiters: [
									{left: "$$", right: "$$", display: true},
									{left: "\\[", right: "\\]", display: true},
									{left: "\\(", right: "\\)", display: false}
								],
								throwOnError: false
							});
						}
					};

					console.log("KaTeX Auto-Render SIAP! Gunakan window.renderKaTeX(el)");
				} else {
					console.error("KaTeX gagal load!");
				}
			});
			</script>
			

			<? 
			if(IS_OFF === 0) {
			// STATUS ONLINE : 192.168.0.100
			?>
			
			<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
			<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
			<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
			<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

			<? } else { 
			// STATUS OFFLINE : LOCALHOST
			?>

			<link rel="stylesheet" href="<?= ASSETS_URL ?>/offline/bootstrap.min.css?v=<?= time() ?>">
			<link rel="stylesheet" href="<?= ASSETS_URL ?>/offline/bootstrap-icons.min.css?v=<?= time() ?>">
			<script src="<?= ASSETS_URL ?>/offline/jquery.min.js"></script>
			<script src="<?= ASSETS_URL ?>/offline/bootstrap.bundle.min.js"></script>

			<? } ?>

			<script src="<?= ASSETS_URL ?>/js/detail-link.js?v=<?= time() ?>"></script>
			<script src="<?= ASSETS_URL ?>/js/md-image-link.js?v=<?= time() ?>"></script>
			<script src="<?= ASSETS_URL ?>/js/markdown-editor.js?v=<?= time() ?>" defer></script>
			<script src="<?= ASSETS_URL ?>/js/markdown-toolbar.js?v=<?= time() ?>" defer></script>
			
			<script src="<?= ASSETS_URL ?>/js/comment-link-card.js?v=<?= time() ?>" defer></script>
			<script src="<?= ASSETS_URL ?>/js/articles.js?v=<?= time() ?>" defer></script>
			<link href="<?= ASSETS_URL ?>/css/articles.css?v=<?= time() ?>" rel="stylesheet">
			<link href="<?= ASSETS_URL ?>/css/articles-modal.css?v=<?= time() ?>" rel="stylesheet">


			<script src="<?= ASSETS_URL ?>/js/dashboard.js?v=<?= time() ?>"></script>
			<script src="<?= ASSETS_URL ?>/js/navbar.js?v=<?= time() ?>"></script>

			<link href="<?= ASSETS_URL ?>/css/dashboard.css?v=<?= time() ?>" rel="stylesheet">

			<script src="<?= ASSETS_URL ?>/js/markdown-wiki-helper.js?v=<?= time() ?>" defer></script>

			<?php if(IS_OFF === 0) { ?>
				<!-- ONLINE: pakai CDN -->
				<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
			<?php } else { ?>
				<!-- OFFLINE: pakai file lokal -->
				<script>
					// Coba load dari lokal dulu
					const script = document.createElement('script');
					script.src = '<?= ASSETS_URL ?>/offline/marked.min.js?v=' + Date.now();
					script.onload = () => {
						console.log('marked.js berhasil dimuat (OFFLINE)');
						if (typeof marked !== 'undefined') {
							$(document).trigger('markedReady');
						}
					};
					script.onerror = () => {
						console.error('GAGAL muat marked.min.js dari folder offline!');
						alert('Error: marked.min.js tidak ditemukan!\nSilahkan download dan taruh di:\npublic/assets/offline/marked.min.js');
					};
					document.head.appendChild(script);
				</script>
			<?php } ?>


		</head>

		<body>

			<?php require_once APP_PATH . '/app/views/dashboard_innerbody.php'; // Tapi hanya navbar ?>

			<div class="container mt-4">

				<div class="container mt-5">
					<h1>Daftar Artikel</h1>
					<!-- <button id="resetDb" class="btn btn-outline-danger btn-sm">Reset DB (10)</button> -->

					<?php /*
					<div class="mb-3 d-flex align-items-center">
						<input type="text" id="searchInput" class="form-control me-2" placeholder="Cari judul...">
						<input type="text" id="hashtagFilter" class="form-control" placeholder="Filter hashtag: php, js">
						<span id="resultCount" class="text-muted"></span>
					</div> 
					*/ ?>

					<div class="mb-3 d-flex flex-wrap align-items-center gap-2">
						    <input type="text" id="searchInput" class="form-control flex-grow-1" placeholder="Kata kunci pencarian...">
					    <div class="d-flex gap-3 flex-wrap">
					        <label class="form-check form-check-inline">
					            <input type="checkbox" class="form-check-input" id="titleFilter" checked>
					            <span class="form-check-label">Title</span>
					        </label>
					        <label class="form-check form-check-inline">
					            <input type="checkbox" class="form-check-input" id="hashtagFilter">
					            <span class="form-check-label">Hashtags</span>
					        </label>
					        <label class="form-check form-check-inline">
					            <input type="checkbox" class="form-check-input" id="contentFilter" checked>
					            <span class="form-check-label">Content</span>
					        </label>
					        <label class="form-check form-check-inline">
					            <input type="checkbox" class="form-check-input" id="linkFilter">
					            <span class="form-check-label">Link [[*...]]</span>
					        </label>
					    </div>

					    <span id="resultCount" class="text-muted ms-auto"></span>
					</div>					


					<button id="addArticleBtn" class="btn btn-success mb-3 me-2">Tambah Artikel</button>
					<button id="showUnpublishedBtn" class="btn btn-warning mb-3 me-2">Unpublish Article</button>
					
					<button id="refresh" class="btn btn-primary mb-3">Refresh</button>

					<ul id="articleList" class="list-group mb-3"></ul>
					<nav><ul class="pagination" id="pagination"></ul></nav>

				</div>
				
				<!-- Modal Detail -->
				<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
					<div class="modal-dialog modal-dialog-centered">
						<div class="modal-content">
						<div class="modal-header">
							<h5 class="modal-title">Detail Artikel</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
						</div>
						<div class="modal-body">
							<p class="content-title"><!--<strong>Judul:</strong>--> <span id="detailTitle"></span></p>
							<p><!--<strong>Isi:</strong>--> <div id="detailContent"></div></p>
							
							<!-- Metadata Section (hidden by default) -->
							<div id="detailMetaSection" class="mt-3 p-3 bg-light rounded hidden-initial">
								<p class="mb-2"><strong>Hashtags:</strong> <span id="detailHashtags"></span></p>
								<p class="mb-2">
									<strong>Dibuat:</strong> <span id="detailDateAdd"></span>
									<strong>Diperbarui:</strong> <span id="detailDateUpdate"></span>
								</p>
								<p class="mb-0"><strong>Ukuran konten:</strong> <span id="detailByteSize"></span></p>
							</div>
							
							<!-- Related Articles Section (Admin) -->
							<div id="detailRelatedSection" class="mt-3 p-3 bg-light rounded hidden-initial">
								<h6 class="mb-3">
									<i class="bi bi-link-45deg"></i> Artikel Terkait
									<small class="text-muted">(<span id="detailRelatedCount">0</span>)</small>
								</h6>
								<div id="detailRelatedList" class="list-group list-group-sm">
									<p class="text-muted text-center py-2">Tidak ada artikel terkait</p>
								</div>
							</div>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-outline-secondary me-auto" id="backFromDetailBtn">Kembali</button>
							<button type="button" class="btn btn-warning" id="editFromDetailBtn">
								<i class="bi bi-pencil"></i> Edit
							</button>
							<button type="button" class="btn btn-danger" id="downloadPdfBtn">
								<i class="bi bi-file-pdf"></i> Download PDF
							</button>
							<button type="button" class="btn btn-success" id="copyMarkdownBtn">
								<i class="bi bi-markdown"></i> Copy Markdown
							</button>
							<button type="button" class="btn btn-sm btn-outline-secondary" id="toggleDetailMeta">
								<i class="bi bi-chevron-down"></i> Info
							</button>
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
						</div>
						</div>
					</div>
				</div>

				<!-- Modal Komentar -->
				<div class="modal fade" id="commentsModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
					<!-- Tetap di tengah layar: maks 50% lebar, full height; hanya tertutup manual (backdrop/Escape tidak menutup) -->
					<div class="modal-dialog modal-dialog-centered comments-modal-dialog">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title">
									<i class="bi bi-chat-dots"></i> Komentar Artikel
								</h5>
								<div class="d-flex align-items-center gap-2 ms-auto">
									<!-- PENCARIAN JUDUL: klik icon cari -> input muncul -->
									<div class="comments-search-wrap" id="commentsSearchWrap">
										<button type="button" class="btn btn-sm btn-outline-secondary" id="btnCommentsSearch"
											title="Cari judul artikel">
											<i class="bi bi-search"></i>
										</button>
										<div class="comments-search-panel" id="commentsSearchPanel">
											<input type="text" class="form-control form-control-sm" id="commentsSearchInput"
												placeholder="Cari judul artikel..." autocomplete="off">
											<div class="comments-search-results" id="commentsSearchResults"></div>
										</div>
									</div>
									<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
								</div>
							</div>
							<!-- AREA STATIS (tidak ikut scroll): navigasi + judul + statistik -->
							<div class="comments-modal-static">
								<div class="d-flex align-items-center gap-2 mb-2">
									<!-- NAVIGASI ANTAR ARTIKEL: < = terbaru, > = terlama -->
									<div class="btn-group btn-group-sm flex-shrink-0" id="commentsNav">
										<button type="button" class="btn btn-outline-secondary" id="commentsNavPrev"
											title="Artikel terbaru" disabled>&lt;</button>
										<button type="button" class="btn btn-outline-secondary" id="commentsNavNext"
											title="Artikel terlama" disabled>&gt;</button>
									</div>
									<h6 id="commentsArticleTitle" class="fw-bold mb-0 text-truncate flex-grow-1"></h6>
								</div>
								<div class="d-flex gap-3 flex-wrap">
									<span class="badge bg-primary fs-6">
										<i class="bi bi-eye"></i> <span id="commentsViewCount">0</span> dilihat
									</span>
									<span class="badge bg-info fs-6">
										<i class="bi bi-chat-dots"></i> <span id="commentsCount">0</span> komentar
									</span>
								</div>
								<hr class="my-2">
							</div>
							<div class="modal-body">
								<!-- AKSI MASSAL: Tandai Semua + Terima (approve semua yang ditandai) -->
								<div class="d-flex flex-wrap align-items-center gap-2 mb-3" id="commentsBulkBar">
									<button type="button" class="btn btn-sm btn-outline-secondary" id="btnMarkAllComments">
										<i class="bi bi-check2-square"></i> Tandai Semua
									</button>
									<button type="button" class="btn btn-sm btn-success" id="btnApproveMarked" disabled>
										<i class="bi bi-check-all"></i> Terima
									</button>
									<!-- TOLAK: khusus komentar yang sudah approved (batalkan approval) -->
									<button type="button" class="btn btn-sm btn-danger" id="btnRejectMarked" disabled
										title="Khusus komentar yang sudah approved — aktif jika yang diceklist adalah approved">
										<i class="bi bi-x-lg"></i> TOLAK
									</button>
									<small class="text-muted" id="commentsMarkInfo"></small>
								</div>
								<div id="commentsList">
									<p class="text-muted text-center">Memuat komentar...</p>
								</div>
							</div>
							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
							</div>
						</div>
					</div>
				</div>

				<!-- Modal Edit -->
				<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
					<div class="modal-dialog modal-lg modal-dialog-centered">
						<div class="modal-content">
							<div class="modal-header">
								<div class="d-flex flex-wrap align-items-center w-100 gap-2">
									<h5 class="modal-title mb-0 text-nowrap">Edit Artikel</h5>

									<!-- VERSI-2: mode editor gaya diagnosa (preview scroll sendiri).
										Diletakkan di BARIS JUDUL (sebelum toolbar yang full-width)
										agar header tetap 2 baris rapi dan tidak memakan ruang
										editor/preview. -->
									<button type="button" class="btn btn-sm btn-outline-primary ms-auto md-v2-toggle" id="editMdV2Toggle"
										title="Versi 2: preview menggulung dirinya sendiri seperti halaman diagnosa">Versi 2</button>
									<!-- VERSI 3: gaya diagnosa penuh (split 50/50, tipografi diagnosa) -->
									<button type="button" class="btn btn-sm btn-outline-primary md-v3-toggle"
										title="Versi 3: gaya halaman diagnosa penuh — split 50/50, tipografi diagnosa, tanpa distraksi">Versi 3</button>

									<!-- HOVER: preview mengikuti pointer editor (on/off) -->
									<button type="button" class="btn btn-sm btn-outline-secondary md-hover-toggle"
										title="Hover: preview mengikuti gerakan pointer di editor (bawaan mati)">Hover</button>

									<!-- SYNC: saklar utama sinkronisasi gulung editor → preview (on/off) -->
									<button type="button" class="btn btn-sm btn-outline-secondary active md-sync-toggle"
										title="Sync (utama): on/off SEMUA sinkronisasi gulung preview — caret, seleksi, dan hover">Sync</button>

									<!-- PREVIEW: tampil/sembunyikan panel preview -->
									<button type="button" class="btn btn-sm btn-outline-secondary active md-preview-toggle"
										title="Tampilkan / sembunyikan panel preview">Preview</button>

									<!-- WARNA: pewarnaan sintaks markdown di panel editor -->
									<button type="button" class="btn btn-sm btn-outline-secondary active md-color-toggle"
										title="Warna: pewarnaan sintaks markdown di panel editor (bahasa tetap markdown)">Warna</button>

									<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

									<!-- MARKDOWN TOOLBAR - BARIS SENDIRI (full width) -->
									<div class="markdown-toolbar-container">
										<?php require APP_PATH .'/app/views/toolbars.php' ?>
									</div>
								</div>
							</div>
							<div class="modal-body">
								<form id="editForm">
									<input type="hidden" name="id" id="editId">
									<input type="hidden" name="iduser" id="editOwnerId"> <!-- TAMBAH INI -->
									<div class="mb-3">
										<label>Pemilik</label>
										<select class="form-control" name="iduser_select" id="editOwner"></select>
									</div>
									<div class="mb-3">
										<!-- <label>Judul <span class="text-danger">*</span></label> -->
										<input type="text" class="form-control" name="title" id="editTitle" required>
									</div>
										<div class="mb-3">
											<label>Hashtags</label>
											<input type="text" class="form-control" name="hashtags" id="editHashtags" placeholder="php, js, ai">
											<small class="text-muted">Pisahkan dengan koma</small>
										</div>
										<!-- GANTI BAGIAN <textarea> di #editModal -->
										<div class="mb-3 md-editor-slot">
											<!-- <label>Isi</label> -->
											<div class="row g-0 border rounded overflow-hidden markdown-editor-container position-relative">
												<!-- KIRI: TEXTAREA (full width di mobile, 50% di desktop) -->
												<div class="col-12 col-md-6 p-0">
													<textarea 
														class="form-control h-100 border-0 rounded-0 markdown-textarea" 
														name="content" 
														id="editContent" 
														placeholder="Tulis Markdown di sini..."></textarea>
												</div>
												<!-- KANAN: PREVIEW (hidden di mobile, tampil di desktop) -->
												<div class="d-none d-md-block col-md-6 p-3 bg-light overflow-auto markdown-preview-panel" 
													 id="editContent-preview">
													<em class="text-muted">Preview akan muncul di sini...</em>
												</div>
												<div class="col-md-6 p-3 bg-light overflow-auto markdown-preview-panel hidden-initial" 
													 id="editContent-preview-link">
													<em class="text-muted">Preview LINK akan muncul di sini...</em>
												</div>
											</div>
										</div>
										<div class="mb-2 text-end">
											<small class="text-muted"><i class="bi bi-fonts"></i> <span id="editContentCharCount">0</span> karakter</small>
										</div>
										<!-- <div class="mb-3 form-check">
											<input type="checkbox" class="form-check-input" name="is_publish" id="editPublish" value="1">
											<label class="form-check-label" for="editPublish">Publikasikan artikel ini</label>
										</div> -->
										
								</form>
							</div>
								<div class="modal-footer">
									<button type="button" class="btn btn-secondary me-auto" data-bs-dismiss="modal">Batal</button>
									<button type="submit" class="btn btn-primary" form="editForm">Simpan</button>		
								</div>
						</div>
					</div>
				</div>

				<!-- Modal Tambah -->
				<div class="modal fade" id="createModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
					<div class="modal-dialog modal-dialog-centered">
						<div class="modal-content">
							<div class="modal-header d-flex flex-column">
								<div class="d-flex justify-content-between align-items-center w-100">
									<h5 class="modal-title mb-0">Tambah Artikel Baru</h5>
									<div class="d-flex align-items-center gap-2">
										<!-- VERSI 3: gaya diagnosa penuh (split 50/50, tipografi diagnosa) -->
										<button type="button" class="btn btn-sm btn-outline-primary md-v3-toggle"
											title="Versi 3: gaya halaman diagnosa penuh — split 50/50, tipografi diagnosa, tanpa distraksi">Versi 3</button>
										<!-- HOVER: preview mengikuti pointer editor (on/off) -->
										<button type="button" class="btn btn-sm btn-outline-secondary md-hover-toggle"
											title="Hover: preview mengikuti gerakan pointer di editor (bawaan mati)">Hover</button>
										<!-- SYNC: saklar utama sinkronisasi gulung editor → preview (on/off) -->
										<button type="button" class="btn btn-sm btn-outline-secondary active md-sync-toggle"
											title="Sync (utama): on/off SEMUA sinkronisasi gulung preview — caret, seleksi, dan hover">Sync</button>
										<!-- PREVIEW: tampil/sembunyikan panel preview -->
										<button type="button" class="btn btn-sm btn-outline-secondary active md-preview-toggle"
											title="Tampilkan / sembunyikan panel preview">Preview</button>
										<!-- WARNA: pewarnaan sintaks markdown di panel editor -->
										<button type="button" class="btn btn-sm btn-outline-secondary active md-color-toggle"
											title="Warna: pewarnaan sintaks markdown di panel editor (bahasa tetap markdown)">Warna</button>
									</div>
									<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
								</div>

								<!-- MARKDOWN TOOLBAR - SELALU TERLIHAT -->
								<div class="markdown-toolbar-container mt-2">
									<?php require APP_PATH .'/app/views/toolbars.php' ?>
								</div>
							</div>
							<div class="modal-body">
								<form id="createForm">
									<div class="mb-3">
										<label>Pemilik</label>
										<select class="form-control" name="iduser" id="addOwner"></select>
									</div>
									<div class="mb-3">
										<!-- <label>Judul <span class="text-danger">*</span></label> -->
										<input type="text" class="form-control" name="title" id="addTitle" placeholder="Judul Artikel" required>
									</div>
										<div class="mb-3">
											<label>Hashtags</label>
											<input type="text" class="form-control" name="hashtags" id="addHashtags" placeholder="php, js, ai">
											<small class="text-muted">Pisahkan dengan koma</small>
										</div>
										<!-- GANTI BAGIAN <textarea> di #createModal -->
										<div class="mb-3 md-editor-slot">
											<!-- <label>Isi</label> -->
											<div class="row g-0 border rounded overflow-hidden markdown-editor-container position-relative">
												<!-- KIRI: TEXTAREA (full width di mobile, 50% di desktop) -->
												<div class="col-12 col-md-6 p-0">
													<textarea class="form-control h-100 border-0 rounded-0 markdown-textarea" 
															name="content" id="addContent" 
															placeholder="Tulis Markdown di sini..."></textarea>
												</div>
												<!-- KANAN: PREVIEW (hidden di mobile, tampil di desktop) -->
												<div class="d-none d-md-block col-md-6 p-3 bg-light overflow-auto markdown-preview-panel" 
													 id="addContent-preview">
													<em class="text-muted">Preview akan muncul di sini...</em>
												</div>
												<div class="col-md-6 p-3 bg-light overflow-auto markdown-preview-panel hidden-initial" 
													 id="addContent-preview-link">
													<em class="text-muted">Preview LINK akan muncul di sini...</em>
												</div>
											</div>
										</div>
										<div class="mb-2 text-end">
											<small class="text-muted"><i class="bi bi-fonts"></i> <span id="addContentCharCount">0</span> karakter</small>
										</div>
								</form>
							</div>
							<div class="modal-footer">		
								<button type="button" class="btn btn-secondary me-auto" data-bs-dismiss="modal">Batal</button>
								<button type="submit" class="btn btn-primary" form="createForm">Simpan Artikel Baru</button>
							</div>
						</div>
					</div>
				</div>

				<script src="<?= ASSETS_URL ?>/js/toast.js?v=<?= time() ?>"></script>
				<div class="toast-container position-fixed bottom-0 end-0 p-3 toast-container-custom"></div>
			
			</div>	

			<script src="<?= ASSETS_URL ?>/js/session-timer.js?v=<?= time() ?>"></script>
		</body>
		</html>
		<?php
	}
}
?>