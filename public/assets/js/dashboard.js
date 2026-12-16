/**
 * public/assets/js/dashboard.js
 * Dashboard-specific JavaScript
 * - Load empty titles
 * - Handle "Buat Artikel" from empty
 * - Handle "Hapus" from empty_title
 * - Load stats (users & articles)
 */

$(document).ready(function () {
	const API_ARTICLES_URL = document.documentElement.dataset.apiarticlesUrl;
	const API_TOKEN = document.documentElement.dataset.apiToken;
	const API_URL = document.documentElement.dataset.apiUrl;

	// === 1. LOAD EMPTY TITLES ===
	// === FUNGSI: LOAD EMPTY TITLES (DIPAKAI ULANG) ===
	function loadEmptyTitles(promptCleanup) {
		// ANIMASI MEMUAT: tampilkan spinner sebelum daftar tampil
		$('#emptyTitlesList').html(`
			<div class="text-center py-5 wiki-loading">
				<div class="spinner-border text-warning" role="status" aria-hidden="true"></div>
				<p class="mt-2 mb-0 text-muted">Memuat daftar judul...</p>
			</div>
		`);
		// CACHE-BUSTER: pastikan data SELALU fresh (bukan cache browser),
		// sehingga angka heading ikut berubah setelah DELETE di empty_title.
		const cacheBust = new Date().getTime();
		$.get(`${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=getEmptyTitles&_=${cacheBust}`, data => {
			const $list = $('#emptyTitlesList').empty();
			// Bentuk baru: {total, items}; bentuk lama (fallback): array langsung
			const items = Array.isArray(data) ? data : (data && data.items) || [];
			const total = Array.isArray(data) ? data.length : (data && data.total != null ? Number(data.total) : items.length);
			if (!items || items.length === 0) {
				if (total === 0) {
					$list.html('<p class="text-success">Semua judul ditemukan!</p>');
					// Update heading when all titles are found
					$('#emptyTitlesHeading').text('Semua Judul Wiki Ditemukan');
				} else {
					// Aneh: total > 0 tapi tidak ada item (seharusnya tidak terjadi)
					$list.html('<p class="text-warning">Gagal memuat daftar judul (total ' + total + '). Coba Reload.</p>');
					$('#emptyTitlesHeading').text(`Judul Wiki Belum Dibuat (${total} judul)`);
				}
				return;
			}

			// Update heading dengan TOTAL SEBENAR dari DB (bukan jumlah kartu yang dibatasi LIMIT 50)
			$('#emptyTitlesHeading').text(`Judul Wiki Belum Dibuat (${total} judul)`);
			$('#emptyTitlesList').data('total', total);

			const $row = $('<div class="row g-3"></div>');
			items.forEach(item => {
				const title = escapeHtml(item.title);

				const buttons = `
					<button class="btn btn-sm btn-outline-info check-on-list me-1" data-title="${title}">
						<i class="bi bi-search"></i> @List
					</button>
					<button class="btn btn-sm btn-outline-info check-related me-1" data-title="${title}">
						<i class="bi bi-search"></i> @Modal
					</button>
					<button class="btn btn-sm btn-outline-primary create-from-empty me-1" data-title="${title}">
						<i class="bi bi-plus"></i> Buat
					</button>
				`;

				let deleteBtn = '';
				if (item.exists_in_articles == 1) {
					deleteBtn = `
						<button class="btn btn-sm btn-outline-danger delete-empty-title" data-title="${title}">
							<i class="bi bi-trash"></i> X
						</button>
					`;
				}

				const card = $(`
					<div class="col-12 col-md-6">
						<div class="card h-100 shadow-sm">
							<div class="card-body d-flex flex-column justify-content-center gap-2">
								<strong class="title-multiline">${title}</strong>
								<div class="wiki-usage-count">
									<span class="badge ${item.usage_count > 0 ? 'bg-warning text-dark' : 'bg-secondary'}"
										  title="Jumlah artikel yang memuat referensi [[*${title}]]">
										<i class="bi bi-collection"></i> dipakai di ${item.usage_count || 0} artikel
									</span>
								</div>
								<div class="d-flex flex-wrap gap-1">
									<button class="btn btn-sm btn-outline-secondary adjust-wiki-context" data-title="${title}" title="Buka artikel yang memuat [[*${title}]] di modal edit">
										<i class="bi bi-pencil-square"></i> Sesuaikan konteks di artikel
									</button>
									<button class="btn btn-sm btn-outline-danger remove-wiki-context" data-title="${title}" title="Ganti [[*${title}]] menjadi ${title} (teks polos)">
										<i class="bi bi-eraser"></i> Hapus
									</button>
								</div>
								<div class="text-end">
									${buttons}
									${deleteBtn}
								</div>
							</div>
						</div>
					</div>
				`);
				$row.append(card);
			});

			$list.append($row);
			resetEmptyTitlesFilter();

			// RELOAD + PEMBERSIHAN: judul yang "dipakai di 0 artikel" ditawarkan untuk
			// dihapus dari empty_title setelah konfirmasi Ya/Tidak (hanya saat tombol Reload diklik).
			if (promptCleanup && items.length > 0) {
				const stale = items.filter(it => (it.usage_count || 0) === 0);
				if (stale.length > 0) {
					const names = stale.map(it => '[[*' + it.title + ']]').join(', ');
					if (confirm('Ada ' + stale.length + ' judul tidak dipakai di artikel manapun:\n\n' + names + '\n\nHapus dari daftar sekarang?')) {
						let selesai = 0, sukses = 0, gagal = 0;
						stale.forEach(it => {
							$.get(`${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=deleteEmptyTitle&title=${encodeURIComponent(it.title)}`)
								.done(res => { if (res && res.success) sukses++; else gagal++; })
								.fail(() => gagal++)
								.always(() => {
									selesai++;
									if (selesai === stale.length) {
										if (sukses > 0) showToast(sukses + ' judul dihapus dari daftar', 'success');
										if (gagal > 0) showToast(gagal + ' judul gagal dihapus', 'danger');
										loadEmptyTitles(false); // muat ulang daftar (tanpa prompt ulang)
									}
								});
						});
					}
				}
			}
		}).fail(() => $('#emptyTitlesList').html('<p class="text-danger">Gagal memuat</p>'));
	}

	// === 2. KLIK "Buat Artikel" DARI EMPTY ===
	$(document).on('click', '.create-from-empty', function () {
		const title = $(this).data('title');
		$('#createForm')[0].reset();
		$('#addTitle').val(title);
		$('#createModal').modal('show');
		setTimeout(() => $('#addContent').focus(), 300);
	});

	// === 3. KLIK "Hapus" DARI empty_title ===
	$(document).on('click', '.delete-empty-title', function () {
		const title = $(this).data('title');
		const $card = $(this).closest('.col-12'); // ← GANTI: dari li ke .col-12
		if (!confirm(`Hapus "${title}" dari daftar judul belum dibuat?`)) return;

		$.get(`${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=deleteEmptyTitle&title=${encodeURIComponent(title)}`)
			.done(res => {
				if (res.success) {
					$card.fadeOut(300, function () {
						$(this).remove();
						// MUAT ULANG daftar: angka heading diambil dari COUNT(*) DB
						// (bukan hitung kartu sisa yang bisa terpotong LIMIT 50)
						loadEmptyTitles(false);
					});
					showToast(`"${title}" dihapus dari daftar`, 'info');
				} else {
					showToast('Gagal hapus', 'danger');
				}
			})
			.fail(() => showToast('Gagal koneksi', 'danger'));
	});

	// === 3b. "SESUAIKAN KONTEKS DI ARTIKEL": tampilkan DIALOG berisi daftar judul
	//          artikel yang kontennya memuat referensi [[*Judul]] ===
	$(document).on('click', '.adjust-wiki-context', function () {
		const title = $(this).data('title');
		$.get(`${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=findWikiContext&title=${encodeURIComponent(title)}`, arts => {
			if (!Array.isArray(arts) || arts.length === 0) {
				showToast(`Tidak ada artikel yang berisi [[*${title}]]`, 'warning');
				return;
			}

			// Isi dialog dengan LIST judul artikel yang memuat [[*Judul]]
			$('#wikiContextModalTitle').html(`Referensi <strong>[[*${escapeHtml(title)}]]</strong> \u2014 dipakai di ${arts.length} artikel`);
			const $list = $('#wikiContextList').empty();
			arts.forEach(art => {
				$list.append(`
					<button type="button" class="list-group-item list-group-item-action wiki-context-item" data-id="${art.id}">
						<i class="bi bi-pencil-square text-primary"></i> ${escapeHtml(art.title)}
						<span class="badge bg-secondary ms-2">#${art.id}</span>
					</button>
				`);
			});
			$('#wikiContextModal').data('wiki-title', title);
			$('#wikiContextModal').modal('show');
		}).fail(() => showToast('Gagal koneksi', 'danger'));
	});

	// === 3b-2. KLIK judul artikel pada dialog -> masuk mode edit artikel terpilih ===
	$(document).on('click', '.wiki-context-item', function () {
		const id = $(this).data('id');
		$('#wikiContextModal').modal('hide');

		if (typeof openEditModalById === 'function') {
			openEditModalById(id); // articles.js (halaman articles)
		} else {
			// fallback bila articles.js tidak dimuat (halaman dashboard)
			$.get(`${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=detail&id=${id}`, art => {
				if (art.error) return showToast(art.error, 'danger');
				$('#editId').val(art.id);
				$('#editTitle').val(art.title);
				$('#editContent').val(art.content || '');
				$('#editHashtags').val(art.hashtags || '');
				$('#editModal').modal('show');
			}).fail(() => showToast('Gagal memuat artikel', 'danger'));
		}
	});

	// === 3c. "HAPUS": konfirmasi "Update sekarang?" -> ganti [[*Judul]] menjadi Judul ===
	$(document).on('click', '.remove-wiki-context', function () {
		const title = $(this).data('title');
		if (!confirm('Update sekarang?')) return;

		$.get(`${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=replaceWikiContext&title=${encodeURIComponent(title)}`)
			.done(res => {
				if (res.success) {
					showToast(`[[*${title}]] diganti menjadi "${title}" di ${res.updated} artikel`, 'success');
					loadEmptyTitles(); // muat ulang daftar (judul sudah dibersihkan dari empty_title)
				} else {
					showToast(res.message || res.error || 'Gagal update', 'danger');
				}
			})
			.fail(() => showToast('Gagal koneksi', 'danger'));
	});

	// === 4. LOAD STAT: TOTAL USERS ===
	$.get(`${API_URL}users.php?token=${API_TOKEN}&action=getUsers&limit=1`, data => {
		$('#totalUsers').text(Array.isArray(data) ? data.length : 0);
	}).fail(() => $('#totalUsers').text('?'));

	// === 5. LOAD STAT: TOTAL ARTICLES ===
	$.get(`${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=getAll&limit=1`, res => {
		$('#totalArticles').text(res.total || 0);
	}).fail(() => $('#totalArticles').text('?'));


	// === TOMBOL TAMPILKAN / SEMBUNYIKAN ===
	$(document).on('click', '#toggleEmptyTitles', function () {
		const $btn = $(this);
		const $list = $('#emptyTitlesList');
		const isHidden = $list.is(':hidden');

		if (isHidden) {
			$btn.html('<i class="bi bi-eye-slash"></i> Sembunyikan').removeClass('btn-outline-warning').addClass('btn-outline-secondary');
			$list.slideDown(300, function () {
				if ($list.children().length === 0) {
					loadEmptyTitles(); // Load saat pertama dibuka
				}
			});
			$('#emptyTitlesSearchWrap').slideDown(200);
			$('#reloadEmptyTitles').show();
		} else {
			$btn.html('<i class="bi bi-eye"></i> Tampilkan').removeClass('btn-outline-secondary').addClass('btn-outline-warning');
			$list.slideUp(300);
			$('#emptyTitlesSearchWrap').slideUp(200);
			$('#reloadEmptyTitles').hide();
			resetEmptyTitlesFilter();
		}
	});

	// === TOMBOL RELOAD DAFTAR JUDUL (tampil saat daftar terbuka / tombol "Sembunyikan") ===
	// Pada halaman dashboard daftar memang tampil sejak awal -> tombol langsung muncul.
	if ($('#emptyTitlesList').is(':visible')) {
		$('#reloadEmptyTitles').show();
	}

	$(document).on('click', '#reloadEmptyTitles', function () {
		const $btn = $(this);
		$btn.prop('disabled', true).html('<i class="bi bi-arrow-clockwise"></i> Memuat...');
		loadEmptyTitles(true); // true = baca ulang DB + tawarkan hapus judul "dipakai di 0 artikel"
		setTimeout(() => {
			$btn.prop('disabled', false).html('<i class="bi bi-arrow-clockwise"></i> Reload');
		}, 500);
	});

	// === PENCARIAN JUDUL (filter sisi klien — cukup JS, tanpa API) ===
	function resetEmptyTitlesFilter() {
		$('#emptyTitlesSearch').val('');
		$('#emptyTitlesSearchInfo').text('');
		$('#emptyTitlesList .row > div').show();
	}

	$(document).on('input', '#emptyTitlesSearch', function () {
		const q = this.value.trim().toLowerCase();
		const $cards = $('#emptyTitlesList .row > div');
		if (!$cards.length) return;
		let visible = 0;
		$cards.each(function () {
			const t = $(this).find('.title-multiline').text().toLowerCase();
			const show = !q || t.indexOf(q) !== -1;
			$(this).toggle(show);
			if (show) visible++;
		});
		const total = $cards.length;
		$('#emptyTitlesSearchInfo').text(q ? `Menampilkan ${visible} dari ${total} judul` : '');
	});

	$(document).on('click', '#emptyTitlesSearchClear', function () {
		resetEmptyTitlesFilter();
	});

	$(document).on('click', '.check-related', function () {
		const title = $(this).data('title');
		const encoded = encodeURIComponent(title);
		const urlRelated = `${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=getAll&limit=50&search=${encoded}&search_on=title`;

		$('#checkModalTitle').text(title);
		$('#checkRelatedList').html('<p class="text-muted">Mencari artikel relevan...</p>');
		$('#checkModalFooter').empty();

		// CARI ARTIKEL DENGAN JUDUL MIRIP
		$.get(`${urlRelated}`, res => {
			console.log(`SEARCH = ${encoded}`);
			console.log(`urlRelated = ${urlRelated}`);
			const articles = res.data || [];
			const $list = $('#checkRelatedList').empty();

			if (articles.length === 0) {
				$list.html('<p class="text-warning">Tidak ada artikel dengan judul serupa.</p>');
				$('#checkModalFooter').html(`
					<button class="btn btn-success create-from-check" data-title="${title}">
						<i class="bi bi-plus"></i> Buat Artikel Baru
					</button>
				`);
			} else {
				const ul = $('<ul class="list-group"></ul>');

				// DI DALAM $.get(...) setelah data artikel diterima
				articles.forEach(art => {
					const isExactMatch = art.title.trim().toLowerCase() === title.trim().toLowerCase();
					
					const titleDisplay = escapeHtml(art.title);
					const badge = isExactMatch 
						? '<span class="badge bg-danger ms-2 animate__animated animate__pulse animate__infinite">SAMA PERSIS!</span>'
						: '<span class="badge bg-warning text-dark ms-2">Mirip</span>';

					const highlightClass = isExactMatch ? 'border-danger border-3 shadow-lg' : 'border-light';

					ul.append(`
					<li class="list-group-item d-flex justify-content-between align-items-center ${highlightClass} position-relative">
						<div class="flex-grow-1 pe-3">
							<strong>${titleDisplay}</strong>${badge}<br>
							<small class="text-muted">${art.date_add}</small>
							${isExactMatch ? '<div class="text-danger fw-bold mt-1"><i class="bi bi-exclamation-triangle-fill"></i> Judul ini 100% sama! Tidak perlu buat baru.</div>' : ''}
						</div>
						<div>
							<button class="btn btn-sm btn-outline-info view-detail me-1" data-id="${art.id}">
								<i class="bi bi-eye"></i> Lihat
							</button>
							${isExactMatch ? '' : `
							<button class="btn btn-sm btn-outline-success create-anyway" data-title="${title}">
								<i class="bi bi-plus-circle"></i> Buat Juga
							</button>
							`}
						</div>
					</li>
					`);
				});

				$list.append(ul);

				$('#checkModalFooter').html(`
					<button class="btn btn-danger delete-empty-check" data-title="${title}">
						<i class="bi bi-trash"></i> Hapus dari Daftar
					</button>
				`);
			}

			const modal = new bootstrap.Modal('#checkRelatedModal');
			modal.show();
		}).fail(() => {
			$('#checkRelatedList').html('<p class="text-danger">Gagal memuat artikel.</p>');
		});
	});    

	$(document).on('click', '.view-detail', function () {
		const id = $(this).data('id');
		if (!id) return;

		// Tutup modal check dulu
		$('#checkRelatedModal').modal('hide');

		// Tunggu sedikit biar transisi halus
		setTimeout(() => {
			// Cek: apakah kita sedang di halaman articles?
			if (typeof showDetailModalAfterHide === 'function') {
				// Kalau iya → langsung pakai fungsi yang sudah ada
				showDetailModalAfterHide(id);
			} 
			// Kalau tidak (misal dari dashboard) → redirect ke halaman articles + buka detail
			else {
				// Arahkan ke halaman articles + tambahkan parameter ?detail=id
				window.location.href = '/articles?detail=' + id;
			}
		}, 300);
	});

	$(document).on('click', '.create-from-check', function () {
		const title = $(this).data('title');
		$('#checkRelatedModal').modal('hide');
		$('#addTitle').val(title);
		$('#createModal').modal('show');
		$('#addContent').val('');
		$('#addHashtags').val('');
		setTimeout(() => $('#addContent').focus(), 300);
	});	

	$(document).on('click', '.delete-empty-check', function () {
		const title = $(this).data('title');
		if (!confirm(`Hapus "${title}" dari daftar judul tidak ditemukan?`)) return;

		$.get(`${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=deleteEmptyTitle&title=${encodeURIComponent(title)}`)
			.done(res => {
				if (res.success) {
					$('#checkRelatedModal').modal('hide');
					loadEmptyTitles(); // Refresh daftar
					showToast(`"${title}" dihapus dari daftar`, 'success');
				} else {
					showToast('Gagal hapus', 'danger');
				}
			});
	});

	// === INIT ===
	const isArticlesPage = window.location.pathname.includes('/articles');
	if (!isArticlesPage) {
		loadEmptyTitles(); // Hanya load otomatis di dashboard
	}

	// === 4. LOAD STAT: USER ONLINE ===
	const url = `${API_URL}users.php?token=${API_TOKEN}&action=getOnlineCount`;
	console.log('USER ONLINE = ' + url);
	$.get(url, data => {
		$('#onlineUsers').text(data.online || 0);
	}).fail(() => $('#onlineUsers').text('?'));

	// === 5. LOAD STAT: TOTAL USERS ===
	const url2 = `${API_URL}users.php?token=${API_TOKEN}&action=getUsers`;
	console.log('TOTAL USER = ' + url2);
	$.get(url2, data => {
		$('#totalUsers').text(Array.isArray(data) ? data.length : 0);
	}).fail(() => $('#totalUsers').text('?'));

	// === 6. LOAD STAT: TOTAL ARTICLES ===
	$.get(`${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=getAll&limit=1`, res => {
		$('#totalArticles').text(res.total || 0);
	}).fail(() => $('#totalArticles').text('?'));

	// === AUTO REFRESH STAT SETIAP 30 DETIK ===
	setInterval(() => {
		$.get(`${API_URL}users.php?token=${API_TOKEN}&action=getOnlineCount`, data => {
			$('#onlineUsers').text(data.online || 0);
		});
	}, 10000);

	// === STATISTIK /articles: TREN KUNJUNGAN (SVG murni) + TOP THREAD KOMENTAR ===
	function statEsc(text) {
		const div = document.createElement('div');
		div.textContent = text == null ? '' : String(text);
		return div.innerHTML;
	}

	let visitTrendDays = 30;

	function loadVisitTrend(days) {
		visitTrendDays = days;
		const cacheBust = new Date().getTime();
		$('#visitTrendChart').html(`
			<div class="text-center py-4 visit-loading">
				<div class="spinner-border text-primary" role="status" aria-hidden="true"></div>
				<p class="mt-2 mb-0 text-muted">Memuat grafik kunjungan...</p>
			</div>
		`);
		$.get(`${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=getVisitTrend&days=${days}&_=${cacheBust}`, res => {
			const series = (res && res.data) || [];
			renderVisitTrendChart(series, days);
			$('#visitTrendTotal').text(res && res.total != null ? `Total ${days} hari: ${Number(res.total).toLocaleString('id-ID')} kunjungan` : '');
		}).fail(() => $('#visitTrendChart').html('<p class="text-danger">Gagal memuat grafik kunjungan.</p>'));
	}

	// Grafik SVG/CSS murni: area + garis kunjungan per hari (tanpa dependensi)
	function renderVisitTrendChart(series, days) {
		const $box = $('#visitTrendChart').empty();
		if (!series.length) {
			$box.html('<p class="text-muted">Belum ada data kunjungan.</p>');
			return;
		}
		const W = 600, H = 180, PAD = 12;
		const n = series.length;
		const max = Math.max(1, ...series.map(s => s.total)) * 1.15;
		const stepX = (W - PAD * 2) / Math.max(1, n - 1);
		const pts = series.map((s, i) => [
			PAD + i * stepX,
			H - PAD - (s.total / max) * (H - PAD * 2)
		]);
		const line = pts.map(p => p[0].toFixed(1) + ',' + p[1].toFixed(1)).join(' ');
		const area = `${PAD},${H - PAD} ${line} ${W - PAD},${H - PAD}`;
		// Label tanggal: awal, tengah, akhir
		const labelAt = (i) => {
			const d = series[i].date.slice(5); // MM-DD
			const x = Math.min(W - 40, Math.max(4, pts[i][0] - 16));
			return `<text x="${x}" y="${H - 1}" font-size="10" fill="#64748b">${d}</text>`;
		};
		const mid = Math.floor((n - 1) / 2);
		const svg = `<?xml version="1.0"?>
			<svg width="100%" height="${H}" viewBox="0 0 ${W} ${H}" preserveAspectRatio="none" role="img" aria-label="Grafik kunjungan ${days} hari">
				<line x1="${PAD}" y1="${H - PAD}" x2="${W - PAD}" y2="${H - PAD}" stroke="#e2e8f0" stroke-width="1"/>
				<polygon points="${area}" fill="rgba(13,110,253,.12)"/>
				<polyline points="${line}" fill="none" stroke="#0d6efd" stroke-width="2.5"/>
				${labelAt(0)}${labelAt(mid)}${labelAt(n - 1)}
			</svg>`;
		$box.html(svg.replace(/<\?xml version="1\.0"\?>\s*/, ''));
	}

	function loadTopThreads() {
		const cacheBust = new Date().getTime();
		$('#topThreadsList').html(`
			<div class="text-center py-4 threads-loading">
				<div class="spinner-border text-danger" role="status" aria-hidden="true"></div>
				<p class="mt-2 mb-0 text-muted">Memuat top thread...</p>
			</div>
		`);
		$.get(`${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=getTopCommentThreads&limit=5&days=0&_=${cacheBust}`, res => {
			const threads = (res && res.data) || [];
			const $box = $('#topThreadsList').empty();
			if (!threads.length) {
				$box.html('<p class="text-muted"><i class="bi bi-chat-square-text"></i> Belum ada balasan komentar.</p>');
				return;
			}
			const maxReplies = Math.max(...threads.map(t => t.reply_count), 1);
			threads.forEach((t, i) => {
				const rankClass = i === 0 ? 'r1' : i === 1 ? 'r2' : i === 2 ? 'r3' : 'rx';
				$box.append(`
					<div class="d-flex gap-2 py-2 border-bottom ${i === threads.length - 1 ? 'border-0' : ''} thread-item">
						<div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded fw-bold stat-rank ${rankClass}" style="width:28px;height:28px;font-size:.85rem">${i + 1}</div>
						<div class="flex-grow-1 overflow-hidden">
							<div class="fw-semibold small">${statEsc(t.name)}</div>
							<div class="text-muted small text-truncate" title="${statEsc(t.content)}">"${statEsc(t.content)}"</div>
							<div class="small stat-art">\ud83d\udcc4 ${statEsc(t.article_title)}</div>
							<div class="progress mt-1" style="height:5px">
								<div class="progress-bar bg-info" style="width:${Math.round((t.reply_count / maxReplies) * 100)}%"></div>
							</div>
						</div>
						<div class="flex-shrink-0 text-end">
							<span class="badge bg-warning text-dark" title="Jumlah balasan">\ud83d\udcac ${t.reply_count}</span>
						</div>
					</div>
				`);
			});
		}).fail(() => $('#topThreadsList').html('<p class="text-danger">Gagal memuat top thread.</p>'));
	}

	// === GRAFIK PERTUMBUHAN: artikel baru, komentar, komentator unik, internal link baru ===
	let growthChartDays = 30;

	function loadGrowthTrend(days) {
		growthChartDays = days;
		const cacheBust = new Date().getTime();
		$('#growthChart').html(`
			<div class="text-center py-4">
				<div class="spinner-border text-success" role="status" aria-hidden="true"></div>
				<p class="mt-2 mb-0 text-muted">Memuat grafik pertumbuhan...</p>
			</div>
		`);
		$.get(`${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=getGrowthTrend&days=${days}&_=${cacheBust}`, res => {
			renderGrowthChart((res && res.data) || [], days);
		}).fail(() => $('#growthChart').html('<p class="text-danger">Gagal memuat grafik pertumbuhan.</p>'));
	}

	// Grafik SVG murni 4 garis (sama pola dengan grafik kunjungan)
	function renderGrowthChart(series, days) {
		const $box = $('#growthChart').empty();
		if (!series.length) {
			$box.html('<p class="text-muted">Belum ada data pertumbuhan.</p>');
			return;
		}
		const W = 600, H = 180, PAD = 12;
		const n = series.length;
		const keys = ['articles', 'comments', 'commenters', 'links'];
		const colors = { articles: '#0d6efd', comments: '#198754', commenters: '#fd7e14', links: '#6f42c1' };
		const max = Math.max(1, ...series.map(s => Math.max(s.articles, s.comments, s.commenters, s.links))) * 1.15;
		const stepX = (W - PAD * 2) / Math.max(1, n - 1);
		const xAt = (i) => PAD + i * stepX;
		const yAt = (v) => H - PAD - (v / max) * (H - PAD * 2);
		let svgLines = '';
		keys.forEach(k => {
			const pts = series.map((s, i) => xAt(i).toFixed(1) + ',' + yAt(s[k]).toFixed(1)).join(' ');
			svgLines += `<polyline points="${pts}" fill="none" stroke="${colors[k]}" stroke-width="2"/>`;
		});
		const labelAt = (i) => {
			const d = series[i].date.slice(5); // MM-DD
			const x = Math.min(W - 40, Math.max(4, xAt(i) - 16));
			return `<text x="${x}" y="${H - 1}" font-size="10" fill="#64748b">${d}</text>`;
		};
		const mid = Math.floor((n - 1) / 2);
		const svg = `
			<svg width="100%" height="${H}" viewBox="0 0 ${W} ${H}" preserveAspectRatio="none" role="img" aria-label="Grafik pertumbuhan ${days} hari">
				<line x1="${PAD}" y1="${H - PAD}" x2="${W - PAD}" y2="${H - PAD}" stroke="#e2e8f0" stroke-width="1"/>
				${svgLines}
				${labelAt(0)}${labelAt(mid)}${labelAt(n - 1)}
			</svg>`;
		$box.html(svg);
	}

	// Tab rentang hari grafik pertumbuhan
	$(document).on('click', '#growthChartTabs button', function () {
		$('#growthChartTabs button').removeClass('active');
		$(this).addClass('active');
		loadGrowthTrend(parseInt($(this).data('days'), 10) || 30);
	});

	// === ARTIKEL PALING BANYAK DIREFERENSIKAN (dari internal link [[Judul::token]]) ===
	function renderTopReferenced(rows) {
		const $box = $('#topReferencedList').empty();
		if (!rows || !rows.length) {
			$box.html('<p class="text-muted m-3"><i class="bi bi-link-45deg"></i> Belum ada internal link [[Judul::token]] di artikel mana pun.</p>');
			return;
		}
		const maxRef = Math.max(...rows.map(r => r.ref_count), 1);
		rows.forEach((r, i) => {
			const rankClass = i === 0 ? 'r1' : i === 1 ? 'r2' : i === 2 ? 'r3' : 'rx';
			const titleHtml = r.article_id
				? `<a href="#" class="topref-link fw-semibold small" data-id="${r.article_id}">${statEsc(r.title)}</a>${r.is_publish ? '' : ' <span class="badge bg-secondary">draft</span>'}`
				: `<span class="fw-semibold small">${statEsc(r.title)}</span> <span class="badge bg-warning text-dark" title="Judul tidak ditemukan di tabel artikel">judul belum dibuat?</span>`;
			$box.append(`
				<div class="d-flex gap-2 py-2 border-bottom ${i === rows.length - 1 ? 'border-0' : ''} topref-item">
					<div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded fw-bold stat-rank ${rankClass}" style="width:28px;height:28px;font-size:.85rem">${i + 1}</div>
					<div class="flex-grow-1 overflow-hidden">
						<div>${titleHtml}</div>
						<div class="progress mt-1" style="height:5px">
							<div class="progress-bar bg-primary" style="width:${Math.round((r.ref_count / maxRef) * 100)}%"></div>
						</div>
					</div>
					<div class="flex-shrink-0 text-end">
						<span class="badge bg-primary" title="Jumlah artikel yang me-link ke judul ini">\ud83d\udd17 ${r.ref_count}</span>
					</div>
				</div>
			`);
		});
	}

	// Klik judul di panel referensi -> buka detail artikel (pola navigasi yang sudah dipakai dashboard)
	$(document).on('click', '.topref-link', function (e) {
		e.preventDefault();
		const id = $(this).data('id');
		if (id) window.location.href = '/articles?detail=' + id;
	});

	// Tab rentang hari grafik kunjungan
	$(document).on('click', '#visitTrendTabs button', function () {
		$('#visitTrendTabs button').removeClass('active');
		$(this).addClass('active');
		loadVisitTrend(parseInt($(this).data('days'), 10) || 30);
	});

	// === STATISTIK PERKEMBANGAN: 4 list + penulis + komentator (1 panggilan API) ===
	let growthData = null;

	function fmtDur(sec) {
		sec = parseInt(sec, 10) || 0;
		if (sec < 60) return sec + ' detik';
		if (sec < 3600) return Math.round(sec / 60) + ' menit';
		if (sec < 86400) return Math.round(sec / 3600) + ' jam';
		return Math.round(sec / 86400) + ' hari';
	}
	function fmtNum(n) { return Number(n || 0).toLocaleString('id-ID'); }
	function fmtDate(d) { return d ? String(d).slice(0, 10) : '-'; }

	function renderGrowthTab(tab) {
		const $box = $('#growthList').empty();
		if (!growthData) return;
		let rows = [], html = '';
		if (tab === 'fastest') {
			rows = growthData.fastest_commented || [];
			html = rows.length ? rows.map(function (r, i) {
				return '<div class="d-flex justify-content-between align-items-center py-1 border-bottom growth-item">' +
					'<div class="me-2 overflow-hidden"><span class="stat-rank stat-rank-sm rounded me-1 ' + (i === 0 ? 'r1' : i === 1 ? 'r2' : i === 2 ? 'r3' : 'rx') + '">' + (i + 1) + '</span>' +
					'<span class="small fw-semibold">' + statEsc(r.title) + '</span>' +
					'<div class="text-muted" style="font-size:.75rem">terbit ' + fmtDate(r.article_date) + ' \u2192 komentar pertama ' + fmtDate(r.first_comment) + '</div></div>' +
					'<span class="badge bg-primary flex-shrink-0">\u26a1 ' + fmtDur(r.seconds) + '</span></div>';
			}).join('') : '<p class="text-muted">Belum ada artikel dengan komentar.</p>';
		} else if (tab === 'promotion') {
			rows = growthData.needs_promotion || [];
			html = rows.length ? rows.map(function (r, i) {
				return '<div class="d-flex justify-content-between align-items-center py-1 border-bottom growth-item">' +
					'<div class="me-2 overflow-hidden"><span class="stat-rank stat-rank-sm rounded me-1 ' + (i === 0 ? 'r1' : i === 1 ? 'r2' : i === 2 ? 'r3' : 'rx') + '">' + (i + 1) + '</span>' +
					'<span class="small fw-semibold">' + statEsc(r.title) + '</span>' +
					'<div class="text-muted" style="font-size:.75rem">terbit ' + fmtDate(r.date_add) + ' \u00b7 ' + fmtNum(r.comment_count) + ' komentar</div></div>' +
					'<span class="badge bg-warning text-dark flex-shrink-0">\ud83d\udc41 ' + fmtNum(r.views) + ' views</span></div>';
			}).join('') : '<p class="text-muted">Tidak ada artikel yang perlu promosi.</p>';
		} else if (tab === 'actions') {
			rows = growthData.top_actions || [];
			html = rows.length ? rows.map(function (r, i) {
				return '<div class="d-flex justify-content-between align-items-center py-1 border-bottom growth-item">' +
					'<div class="me-2 overflow-hidden"><span class="stat-rank stat-rank-sm rounded me-1 ' + (i === 0 ? 'r1' : i === 1 ? 'r2' : i === 2 ? 'r3' : 'rx') + '">' + (i + 1) + '</span>' +
					'<span class="small fw-semibold">' + statEsc(r.title) + '</span>' +
					'<div class="text-muted" style="font-size:.75rem">\ud83d\udccb ' + fmtNum(r.copy_md) + ' copy \u00b7 \ud83d\udcc4 ' + fmtNum(r.download_md) + ' .md \u00b7 \ud83d\udc96 ' + fmtNum(r.download_pdf) + ' PDF</div></div>' +
					'<span class="badge bg-info text-dark flex-shrink-0">' + fmtNum(r.total) + ' aksi</span></div>';
			}).join('') : '<p class="text-muted">Belum ada aksi copy/unduh tercatat.</p>';
		} else if (tab === 'votes') {
			rows = (growthData.vote_ranking || []).slice(0, 10);
			html = rows.length ? rows.map(function (r, i) {
				return '<div class="d-flex justify-content-between align-items-center py-1 border-bottom growth-item">' +
					'<div class="me-2 overflow-hidden"><span class="stat-rank stat-rank-sm rounded me-1 ' + (i === 0 ? 'r1' : i === 1 ? 'r2' : i === 2 ? 'r3' : 'rx') + '">' + (i + 1) + '</span>' +
					'<span class="small fw-semibold">' + statEsc(r.title) + '</span>' +
					'<div class="text-muted" style="font-size:.75rem">\u2705 ' + fmtNum(r.benar) + ' \u00b7 \ud83e\udd14 ' + fmtNum(r.meragukan) + ' \u00b7 \u274c ' + fmtNum(r.salah_total) + '</div></div>' +
					'<span class="badge bg-secondary flex-shrink-0">' + fmtNum(r.total) + ' vote</span></div>';
			}).join('') : '<p class="text-muted">Belum ada penilaian pembaca. Vote tersedia di halaman publik (wajib login).</p>';
		}
		$box.html('<div>' + html + '</div>');
	}

	function renderAuthorStats() {
		const $box = $('#authorStats').empty();
		const authors = (growthData && growthData.authors) || [];
		if (!authors.length) {
			$box.html('<p class="text-muted m-3">Belum ada penulis (owner artikel).</p>');
			return;
		}
		let html = '<table class="table table-sm mb-0" style="font-size:.8rem"><thead><tr>' +
			'<th>Penulis</th><th class="text-end">Artikel</th><th class="text-end">Komentar</th><th class="text-end">Tayang</th><th class="text-end">Rating (\u2705/\ud83e\udd14/\u274c)</th>' +
			'</tr></thead><tbody>';
		authors.slice(0, 15).forEach(function (a) {
			html += '<tr><td class="text-truncate" style="max-width:140px" title="' + statEsc(a.name) + '">' + statEsc(a.name) + '</td>' +
				'<td class="text-end fw-semibold">' + fmtNum(a.articles) + '</td>' +
				'<td class="text-end">' + fmtNum(a.comments) + '</td>' +
				'<td class="text-end">' + fmtNum(a.views) + '</td>' +
				'<td class="text-end text-nowrap"><span class="text-success">' + fmtNum(a.benar) + '</span>/<span class="text-warning-emphasis">' + fmtNum(a.meragukan) + '</span>/<span class="text-danger">' + fmtNum(a.salah_total) + '</span></td></tr>';
		});
		$box.html(html + '</tbody></table>');
	}

	function renderActiveCommenters() {
		const $box = $('#activeCommenters').empty();
		const list = (growthData && growthData.active_commenters) || [];
		if (!list.length) {
			$box.html('<p class="text-muted">Belum ada komentar yang disetujui.</p>');
			return;
		}
		const maxA = Math.max.apply(null, list.map(function (c) { return c.article_count; })) || 1;
		const html = list.map(function (c, i) {
			return '<div class="d-flex align-items-center gap-2 py-1 border-bottom growth-item">' +
				'<span class="stat-rank stat-rank-sm rounded ' + (i === 0 ? 'r1' : i === 1 ? 'r2' : i === 2 ? 'r3' : 'rx') + '">' + (i + 1) + '</span>' +
				'<div class="flex-grow-1 overflow-hidden"><span class="small fw-semibold">' + statEsc(c.name) + '</span>' +
				'<div class="progress mt-1" style="height:4px"><div class="progress-bar bg-info" style="width:' + Math.round((c.article_count / maxA) * 100) + '%"></div></div></div>' +
				'<span class="badge bg-info text-dark flex-shrink-0" title="Jumlah artikel berbeda">\ud83d\udcc4 ' + fmtNum(c.article_count) + '</span>' +
				'<span class="badge bg-light text-dark border flex-shrink-0" title="Total komentar">\ud83d\udcac ' + fmtNum(c.comment_count) + '</span></div>';
		}).join('');
		$box.html('<div class="row"><div class="col-md-6">' + html + '</div><div class="col-md-6"></div></div>');
	}

	function loadGrowthStats() {
		const cacheBust = new Date().getTime();
		$('#growthList, #authorStats, #activeCommenters').html('<p class="text-muted m-3">Memuat...</p>');
		$.get(`${API_ARTICLES_URL}articles.php?token=${API_TOKEN}&action=getGrowthStats&_=${cacheBust}`, res => {
			growthData = res || {};
			renderGrowthTab('fastest');
			renderAuthorStats();
			renderActiveCommenters();
			renderTopReferenced(growthData.top_referenced);
		}).fail(() => {
			$('#growthList').html('<p class="text-danger m-3">Gagal memuat statistik perkembangan.</p>');
			$('#authorStats').html('<p class="text-danger m-3">Gagal memuat.</p>');
			$('#activeCommenters').html('<p class="text-danger m-3">Gagal memuat.</p>');
			$('#topReferencedList').html('<p class="text-danger m-3">Gagal memuat.</p>');
		});
	}

	// Tab perkembangan artikel
	$(document).on('click', '#growthTabs button', function () {
		$('#growthTabs button').removeClass('active');
		$(this).addClass('active');
		renderGrowthTab($(this).data('tab'));
	});

	// Muat hanya bila elemen statistik ada (halaman /articles)
	if ($('#growthList').length) loadGrowthStats();
	if ($('#growthChart').length) loadGrowthTrend(30);

	// Muat hanya bila elemen statistik ada (halaman /articles)
	if ($('#visitTrendChart').length) loadVisitTrend(30);
	if ($('#topThreadsList').length) loadTopThreads();

});