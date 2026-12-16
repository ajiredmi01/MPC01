// public/assets/js/articles.js

let BASE_URL, API_URL_USERS, API_URL_ARTICLES, API_TOKEN;

let currentPage = 1;
const limit = 20;
let searchQuery = '';
let usersCache = null;
let isUnpublishedMode = false; // NEW: Track mode unpublish

// === LOADING HELPER FUNCTIONS ===
function showLoading(target, message = 'Loading...') {
	const $target = $(target);
	if ($target.length) {
		$target.html(`<div class="text-center py-4"><span class="loading-spinner"></span> <span class="ms-2">${message}</span></div>`);
	}
}

function showButtonLoading($btn) {
	$btn.addClass('btn-loading').prop('disabled', true);
	$btn.data('original-text', $btn.html());
	$btn.html(`<span class="btn-text">${$btn.html()}</span>`);
}

function hideButtonLoading($btn) {
	$btn.removeClass('btn-loading').prop('disabled', false);
	const originalText = $btn.data('original-text');
	if (originalText) {
		$btn.html(originalText);
	}
}

function escapeHtml(text) {
	const div = document.createElement('div');
	div.textContent = text;
	return div.innerHTML;
}

function sanitizeText(text) {
	// 1. ESCAPE HTML dulu (aman dari XSS)
	const div = document.createElement('div');
	div.textContent = text;
	let clean = div.innerHTML;

	// 2. HAPUS SEMUA KARAKTER SELAIN YANG DIIZINKAN
	clean = clean.replace(/[^a-zA-Z0-9\s.,!?;:'"\-()\[\]{}@$%&\/\+=]/g, '');

	// 3. BERSIHKAN SPASI BERLEBIH
	clean = clean.replace(/\s+/g, ' ').trim();

	return clean;
}

// Strip Markdown formatting untuk membersihkan teks dari markup
function stripMarkdown(text) {
	if (!text) return '';
	return text
		// Hapus **bold**, *italic*, __underline__
		.replace(/\*\*([^*]+)\*\*/g, '$1')
		.replace(/\*([^*]+)\*/g, '$1')
		.replace(/__([^_]+)__/g, '$1')
		.replace(/_([^_]+)_/g, '$1')
		// Hapus `code`
		.replace(/`([^`]+)`/g, '$1')
		// Hapus ~~strikethrough~~
		.replace(/~~([^~]+)~~/g, '$1')
		// Hapus [link](url)
		.replace(/\[([^\]]+)\]\([^\)]+\)/g, '$1')
		// Hapus ![alt](url)
		.replace(/!\[([^\]]*)\]\([^\)]+\)/g, '$1')
		// Hapus [[wiki links]]
		.replace(/\[\[([^\]]+)\]\]/g, '$1')
		// Hapus #, -, >, dll (opsional, jika ingin lebih bersih)
		.replace(/^[#\-*>]+\s*/gm, '')
		// Bersihkan spasi berlebih
		.replace(/\s+/g, ' ')
		.trim();
}

function getPreviewText(content, wordLimit = 30) {
	if (!content) return '<em>Tanpa isi</em>';

	// Strip Markdown & HTML
	let text = content
		.replace(/!\[[^\]]*\]\([^)]*\)/g, '')       // Image
		.replace(/\[([^\]]+)\]\([^)]*\)/g, '$1')    // Link
		.replace(/#{1,6}\s+/g, '')                  // Heading
		.replace(/(\*\*|__)(.*?)\1/g, '$2')         // Bold
		.replace(/(\*|_)(.*?)\1/g, '$2')            // Italic
		.replace(/`{3}[\s\S]*?`{3}/g, '')           // Code block
		.replace(/`(.+?)`/g, '$1')                  // Inline code
		.replace(/^\s*>\s+/gm, '')                  // Blockquote
		.replace(/^\s*[-+*]\s+/gm, '')              // List
		.replace(/\[\[([^\]|]+)\]\]/g, '$1')        // Wiki
		.replace(/\[\[([^\]]+)\]\]/g, '$1')         // Wiki backup
		.replace(/<\/?[^>]+(>|$)/g, "");            // HTML tags

	// Normalize whitespace
	text = text.replace(/\s+/g, ' ').trim();

	// Split words
	const words = text.split(' ');
	
	if (words.length > wordLimit) {
		return words.slice(0, wordLimit).join(' ') + '...';
	}

	return text;
}

$(document).ready(function () {
	// Assign dari dataset
	// BASE_URL = ????????;
	API_URL_USERS = document.documentElement.dataset.apiUrl;
	API_URL_ARTICLES = document.documentElement.dataset.apiarticlesUrl;
	API_TOKEN = document.documentElement.dataset.apiToken;

	window.API_URL_ARTICLES = API_URL_ARTICLES;
	window.API_TOKEN = API_TOKEN;

	console.log('API_URL_USERS:', API_URL_USERS);
	console.log('API_URL_ARTICLES:', API_URL_ARTICLES);
	console.log('API_TOKEN:', API_TOKEN);

	// Pastikan minimal 1 filter aktif saat load
    const anyChecked = $('#titleFilter, #hashtagFilter, #contentFilter, #linkFilter').is(':checked');
    if (!anyChecked) {
        $('#titleFilter').prop('checked', true);
    }

	// Pastikan tidak undefined
	if (!API_URL_ARTICLES || !API_TOKEN) {
		console.error('API URL atau Token tidak ditemukan di HTML');
		return;
	}

	// === LOAD USERS KE DROPDOWN EDIT (sekali, setelah API_URL_USERS siap) ===
		$.get(`${API_URL_USERS}users.php?token=${API_TOKEN}&action=getUsers&limit=100`, data => {
			const $select = $('#editOwner').empty();
			$select.append('<option value="">Pilih Pemilik</option>');
			if (Array.isArray(data)) {
				data.forEach(u => {
					$select.append(`<option value="${u.id}">${u.name}</option>`);
				});
			}
		}).fail(() => {
			$('#editOwner').append('<option value="">Gagal load user</option>');
		});

		// === LOAD USERS KE DROPDOWN CREATE (juga di sini) ===
		$.get(`${API_URL_USERS}users.php?token=${API_TOKEN}&action=getUsers&limit=100`, data => {
			const $select = $('#createModal select[name="iduser"]').empty();
			$select.append('<option value="">Pilih Pemilik</option>');
			if (Array.isArray(data)) {
				data.forEach(u => {
					$select.append(`<option value="${u.id}">${u.name}</option>`);
				});
			}
		});

	// === CHARACTER COUNT FOR CONTENT TEXTAREA ===
	$('#editContent').on('input', function() {
		$('#editContentCharCount').text($(this).val().length);
	});
	
	$('#addContent').on('input', function() {
		$('#addContentCharCount').text($(this).val().length);
	});

	function loadArticles(page = 1, search = '', hashtag = '') {
		const offset = (page - 1) * limit; // TAMBAH INI

		let url = `${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getAll&limit=${limit}&offset=${offset}`;

		// Bangun parameter pencarian sesuai filter
		let searchParams = [];

		if (search && search.trim()) {
			const q = search.trim();

			if (filterOptions.title)    searchParams.push(`title:${q}`);
			if (filterOptions.hashtags) searchParams.push(`hashtag:${q}`);
			if (filterOptions.content)  searchParams.push(`content:${q}`);
			if (filterOptions.link)     searchParams.push(`link:${q}`);
			
			const finalQuery = searchParams.join('|');
			url += `&search=${encodeURIComponent(finalQuery)}`;
		}

		if (hashtag) url += `&hashtag=${encodeURIComponent(hashtag)}`;

		console.log('120:AJAX URL:', url);

		// Show loading indicator
		showLoading('#articleList', 'Memuat artikel...');

		$.ajax({
			url: url,
			method: 'GET',
			dataType: 'json',

			success: function (res) {
				const $list = $('#articleList').empty();
				const $count = $('#resultCount').text('');

				console.log('res : ', res);

				// === VALIDASI RESPONSE ===
				if (!res || typeof res !== 'object') {
					$list.append('<li class="list-group-item text-danger">Error: Response tidak valid</li>');
					return;
				}

				if (res.error) {
					$list.append(`<li class="list-group-item text-danger">${res.message || res.error}</li>`);
					return;
				}

				// Pastikan res.data adalah array
				if (!Array.isArray(res.data)) {
					$list.append('<li class="list-group-item text-danger">Error: Data tidak valid</li>');
					return;
				}

				if (res.data.length === 0) {
					$list.append('<li class="list-group-item text-muted">Tidak ada artikel</li>');
					$count.text('Menampilkan 0 dari 0 artikel');
					updatePagination(page, 0, limit);
					return;
				}

				// Render artikel
				res.data.forEach(art => {
					const byteInfo = art.byte_size !== undefined && art.byte_size !== null
						? `<small class="text-muted"><span class="badge bg-${art.byte_size >= 1000000 ? 'warning' : 'info'}">${formatBytes(art.byte_size)}</span></small>`
						: '';
					
					// Hitung jumlah link internal [[...]]
					const linkMatches = (art.content || '').match(/\[\[([^\]]+)\]\]/g);
					const linkCount = linkMatches ? linkMatches.length : 0;
					const linkBadge = linkCount > 0
						? `<small class="text-muted"><span class="badge bg-primary" title="${linkCount} link internal"><i class="bi bi-link-45deg"></i> ${linkCount}</span></small>`
						: '';
					
					$list.append(`
						<li class="list-group-item d-flex justify-content-between align-items-center">
							<div>
								<strong>${art.title}</strong><br>
								<small class="text-muted">
									<span class="badge bg-${art.is_publish == 1 ? 'success' : 'secondary'}">
										${art.is_publish == 1 ? 'Dipublikasikan' : 'Draft'}
									</span>
								</small>
								${byteInfo}
								<small class="text-muted"></span>${art.is_replicated == 0 ? '<span class="badge bg-warning">Replika pending</span>' : '<span class="badge bg-success">Replika ok!</span>'}</small>
								<small class="text-muted"><span class="border border-dark text-dark badge bg-white">${art.date_update}</span></small>
								<small class="text-muted"><span class="owner-name border border-dark text-dark badge bg-white" data-id="${art.id}">Loading...</span></small>
								${linkBadge}
								<small class="text-muted">
									<span class="badge bg-secondary comment-count-badge" data-id="${art.id}" role="button" title="Klik untuk lihat komentar">
										<i class="bi bi-chat-dots"></i> <span class="comment-count">...</span>
									</span>
								</small>
								<small class="text-muted d-block">
									${getPreviewText(art.content, 30)}
									${art.content && art.content.split(/\s+/).length > 30 
										? `<a href="#" class="text-decoration-underline read-more" data-id="${art.id}">baca selengkapnya</a>`
										: ''
									}
								</small>
								<small class="text-muted d-block">
									${art.hashtags 
										? art.hashtags.split(',').map(tag => 
											`<span class="badge bg-info text-dark me-1">${tag.trim()}</span>`
											).join('')
										: ''
									}
								</small>
							</div>
							<div>
								${art.is_publish == 1 
									? `<button class="btn btn-outline-secondary btn-sm me-1 unpublish-btn" data-id="${art.id}">Unpublish</button>`
									: `<button class="btn btn-outline-success btn-sm me-1 publish-btn" data-id="${art.id}">Publish</button>`
								}
								<button class="btn btn-info btn-sm me-1 detail-btn" data-id="${art.id}">Detail</button>
								<button class="btn btn-warning btn-sm me-1 edit-btn" data-id="${art.id}">Edit</button>
								<button class="btn btn-outline-primary btn-sm me-1 comment-open-btn" data-id="${art.id}" title="Kelola komentar artikel ini">Komentar</button>
								<button class="btn btn-danger btn-sm delete-btn" data-id="${art.id}">Hapus</button>
							</div>
						</li>`);
				});

				// Load pemilik dan jumlah komentar
				res.data.forEach(art => {
					const articleId = art.id;
					
					// Load pemilik
					$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getOwner&id=${articleId}`, ownerId => {
						if (!ownerId) {
							$(`.owner-name[data-id="${articleId}"]`).text('Tidak diketahui');
							return;
						}
						$.get(`${API_URL_USERS}users.php?token=${API_TOKEN}&action=detail&id=${ownerId}`, user => {
							$(`.owner-name[data-id="${articleId}"]`).text(user?.name || 'Anonim');
						}).fail(() => {
							$(`.owner-name[data-id="${articleId}"]`).text('Error');
						});
					}).fail(() => {
						$(`.owner-name[data-id="${articleId}"]`).text('Tidak diketahui');
					});
					
					// Load jumlah komentar
					$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getCommentCount&article_id=${articleId}`, response => {
						const count = response.count || 0;
						const pending = response.pending || 0;
						const $badge = $(`.comment-count-badge[data-id="${articleId}"]`);
						
						// Tampilkan total komentar
						if (pending > 0) {
							// Ada komentar pending - tampilkan dengan indikator
							$badge.find('.comment-count').html(`${count} <span class="badge bg-warning text-dark ms-1" title="${pending} menunggu approval">!</span>`);
							$badge.removeClass('bg-secondary').addClass('bg-info');
						} else if (count > 0) {
							$badge.find('.comment-count').text(count);
							$badge.removeClass('bg-secondary').addClass('bg-success');
						} else {
							$badge.find('.comment-count').text(count);
						}
					}).fail(() => {
						$(`.comment-count-badge[data-id="${articleId}"] .comment-count`).text('?');
					});
				});

				$count.text(`Halaman ${page} · Menampilkan ${res.data.length} dari ${res.total || 0} artikel`);
				updatePagination(page, res.total || 0, limit);

				$(document).trigger('articlesLoaded');
			}

		});
	}


	// === TOMBOL "Cek on List" dari Empty Titles → langsung cari di list artikel ===
	$(document).on('click', '.check-on-list', function (e) {
	    e.preventDefault;
	   
	    const title = $(this).data('title')?.trim();
	    if (!title) {
	        showToast('Judul tidak ditemukan!', 'danger');
	        return;
	    }

	    // === COPY JUDUL KE CLIPBOARD ===
	    if (navigator.clipboard && navigator.clipboard.writeText) {
	        navigator.clipboard.writeText(title).then(() => {
	            showToast(`"${title}" berhasil dicopy ke clipboard!`, 'success');
	        }).catch(() => {
	            fallbackCopyTextToClipboard(title);
	        });
	    } else {
	        fallbackCopyTextToClipboard(title);
	    }

	    // 1. Pindah ke tab Articles (jika belum)
	    if (!window.location.href.includes('/articles')) {
	        window.location.href = '/articles';
	        return;
	    }

	    // 2. Isi search input + trigger pencarian
	    $('#searchInput')
	        .val(title)
	        .trigger('input')
	        .focus();

	    // 3. Langsung cari (bypass delay 900ms)
	    clearTimeout(window.searchTimeout);
	    searchQuery = title;
	    currentPage = 1;
	    loadArticles(1, title);

	    // 4. Scroll ke #searchInput + highlight
	    const $searchInput = $('#searchInput');
	    if ($searchInput.length) {
	        $('html, body').animate({
	            scrollTop: $searchInput.offset().top - 120
	        }, 600, 'swing', function() {
	            $searchInput
	                .focus()
	                .addClass('highlight-search')
	                .delay(2000)
	                .queue(function(next) {
	                    $(this).removeClass('highlight-search');
	                    next();
	                });
	        });
	    }
	});

	// === FALLBACK COPY UNTUK BROWSER LAMA (IE, dll) ===
	function fallbackCopyTextToClipboard(text) {
	    const textArea = document.createElement("textarea");
	    textArea.value = text;
	    textArea.style.position = "fixed";
	    textArea.style.left = "-999999px";
	    textArea.style.top = "-999999px";
	    document.body.appendChild(textArea);
	    textArea.focus();
	    textArea.select();

	    try {
	        document.execCommand('copy');
	        showToast(`"${text}" berhasil dicopy ke clipboard!`, 'success');
	    } catch (err) {
	        showToast('Gagal copy ke clipboard', 'danger');
	    }
	    document.body.removeChild(textArea);
	}

	// === FILTER OPTIONS & EVENT (DIBAWAH loadArticles!) ===
	let filterOptions = {
		title: true,
		hashtags: false,
		content: true,
		link: false
	};

	// === CEK: Minimal 1 filter harus aktif ===
	$(document).on('change', '#titleFilter, #hashtagFilter, #contentFilter, #linkFilter', function () {
	    const checked = $('#titleFilter').is(':checked') + 
	                    $('#hashtagFilter').is(':checked') + 
	                    $('#contentFilter').is(':checked') + 
	                    $('#linkFilter').is(':checked');

	    // Jika semua dicentang off → otomatis aktifkan "Title"
	    if (checked === 0) {
	        $('#titleFilter').prop('checked', true);
	        showToast('Minimal satu filter harus aktif! Title diaktifkan otomatis.', 'warning');
	    }

	    // Update filterOptions
	    filterOptions.title    = $('#titleFilter').is(':checked');
	    filterOptions.hashtags = $('#hashtagFilter').is(':checked');
	    filterOptions.content  = $('#contentFilter').is(':checked');
	    filterOptions.link     = $('#linkFilter').is(':checked');

	    // Trigger pencarian ulang
	    const query = $('#searchInput').val().trim();
	    if (query) {
	        currentPage = 1;
	        loadArticles(1, query);
	    }
	});	

	$(document).on('click', '.read-more', function (e) {
		e.preventDefault();
		const id = $(this).data('id');
		$(`.detail-btn[data-id="${id}"]`).trigger('click');
	});

	function updatePagination(current, total, limit) {
		const totalPages = Math.ceil(total / limit);
		const $pagination = $('#pagination').empty();
		if (totalPages <= 1) return;

		const add = (text, page, disabled = false, active = false) => {
			$pagination.append(`
				<li class="page-item ${disabled?'disabled':''} ${active?'active':''}">
					<a class="page-link" href="#" data-page="${page}">${text}</a>
				</li>`);
		};

		add('First', 1, current === 1);
		add('Prev', current - 1, current === 1);
		for (let i = Math.max(1, current - 2); i <= Math.min(totalPages, current + 2); i++) {
			add(i, i, false, i === current);
		}
		add('Next', current + 1, current === totalPages);
		add('Last', totalPages, current === totalPages);
	}

	// Events
	$(document).on('input', '#searchInput', function () {
		clearTimeout(window.searchTimeout);
		searchQuery = this.value.trim();
		currentPage = 1;
		window.searchTimeout = setTimeout(() => loadArticles(1, searchQuery), 900);
	});

	$(document).on('click', '#refresh', () => { 
		currentPage = 1; 
		searchQuery = ''; 
		$('#searchInput').val(''); 
		isUnpublishedMode = false;
		$('#showUnpublishedBtn').removeClass('active').removeClass('btn-info').addClass('btn-warning').text('Unpublish Article');
		loadArticles(1); 
	});
	
	// Function untuk load unpublished articles dengan pagination
	function loadUnpublishedArticles(page = 1) {
		const offset = (page - 1) * limit;
		const url = `${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getAll&limit=10000&offset=0`;
		
		$.ajax({
			url: url,
			method: 'GET',
			dataType: 'json',
			success: function (res) {
				const $list = $('#articleList').empty();
				const $count = $('#resultCount');

				if (!res || !Array.isArray(res.data) || res.data.length === 0) {
					$list.append('<li class="list-group-item text-muted">Tidak ada artikel unpublished</li>');
					$count.text('Menampilkan 0 artikel unpublished');
					updatePagination(1, 0, limit);
					return;
				}

				// Filter hanya artikel dengan is_publish = 0
				const unpublished = res.data.filter(art => parseInt(art.is_publish) === 0);
				
				if (unpublished.length === 0) {
					$list.append('<li class="list-group-item text-muted">Tidak ada artikel unpublished</li>');
					$count.text('Menampilkan 0 artikel unpublished');
					updatePagination(1, 0, limit);
					return;
				}

				// Terapkan pagination pada hasil filter
				const paginatedUnpublished = unpublished.slice(offset, offset + limit);
				
				// Render unpublished articles untuk halaman ini saja
				paginatedUnpublished.forEach(art => {
					const byteInfo = art.byte_size !== undefined && art.byte_size !== null
						? `<small class="text-muted"><span class="badge bg-${art.byte_size >= 1000000 ? 'warning' : 'info'}">${formatBytes(art.byte_size)}</span></small>`
						: '';
					$list.append(`
						<li class="list-group-item d-flex justify-content-between align-items-center">
							<div>
								<strong>${art.title}</strong><br>
								<small class="text-muted">
									<span class="badge bg-secondary">Draft</span>
								</small>
								${byteInfo}
								<small class="text-muted"></span>${art.is_replicated == 0 ? '<span class="badge bg-warning">Replika pending</span>' : '<span class="badge bg-success">Replika ok!</span>'}</small>
								<small class="text-muted"><span class="border border-dark text-dark badge bg-white">${art.date_update}</span></small>
								<small class="text-muted"><span class="owner-name border border-dark text-dark badge bg-white" data-id="${art.id}">Loading...</span></small>
								<small class="text-muted d-block">
									${getPreviewText(art.content, 30)}
									${art.content && art.content.split(/\s+/).length > 30 
										? `<a href="#" class="text-decoration-underline read-more" data-id="${art.id}">baca selengkapnya</a>`
										: ''
									}
								</small>
							</div>
							<div>
								<button class="btn btn-outline-success btn-sm me-1 publish-btn" data-id="${art.id}">Publish</button>
								<button class="btn btn-info btn-sm me-1 detail-btn" data-id="${art.id}">Detail</button>
								<button class="btn btn-warning btn-sm me-1 edit-btn" data-id="${art.id}">Edit</button>
								<button class="btn btn-outline-primary btn-sm me-1 comment-open-btn" data-id="${art.id}" title="Kelola komentar artikel ini">Komentar</button>
								<button class="btn btn-danger btn-sm delete-btn" data-id="${art.id}">Hapus</button>
							</div>
						</li>
					`);

					// Load owner info
					const articleId = art.id;
					$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getOwner&id=${articleId}`, ownerId => {
						if (!ownerId) {
							$(`.owner-name[data-id="${articleId}"]`).text('Tidak diketahui');
							return;
						}
						$.get(`${API_URL_USERS}users.php?token=${API_TOKEN}&action=detail&id=${ownerId}`, user => {
							$(`.owner-name[data-id="${articleId}"]`).text(user?.name || 'Anonim');
						}).fail(() => {
							$(`.owner-name[data-id="${articleId}"]`).text('Error');
						});
					}).fail(() => {
						$(`.owner-name[data-id="${articleId}"]`).text('Tidak diketahui');
					});
				});

				$count.text(`Menampilkan ${unpublished.length} artikel unpublished`);
				updatePagination(page, unpublished.length, limit);
			},
			error: function(xhr, status, error) {
				$('#articleList').html('<li class="list-group-item text-danger">Gagal memuat artikel unpublished</li>');
			}
		});
	}
	

	// TOGGLE UNPUBLISHED ARTICLES
	$(document).on('click', '#showUnpublishedBtn', function () {
		const $btn = $(this);
		const isShowingUnpublished = $btn.hasClass('active');

		if (isShowingUnpublished) {
			// Reset to show all articles
			isUnpublishedMode = false;
			$btn.removeClass('active').removeClass('btn-info').addClass('btn-warning');
			$btn.text('Unpublish Article');
			currentPage = 1;
			searchQuery = '';
			$('#searchInput').val('');
			loadArticles(1);
		} else {
			// Show only unpublished articles (is_publish = 0)
			isUnpublishedMode = true;
			$btn.addClass('active').removeClass('btn-warning').addClass('btn-info');
			$btn.text('Showing Unpublished ✓');
			currentPage = 1;
			searchQuery = '';
			$('#searchInput').val('');
			loadUnpublishedArticles(1);
		}
	});
	
	$(document).on('click', '#pagination .page-link', function (e) {
		e.preventDefault();
		const page = $(this).data('page');
		const hashtag = $('#hashtagFilter').val().trim();
		if (page) {
			currentPage = page;
			// Check apakah dalam mode unpublish
			if (isUnpublishedMode) {
				loadUnpublishedArticles(page);
			} else {
				loadArticles(page, searchQuery, hashtag);
			}
		}
	});

	let currentDetailId = null; // <-- TAMBAH GLOBAL

	$(document).on('click', '.detail-btn', function () {
		const id = $(this).data('id');
		currentDetailId = id; // SIMPAN ID
		openDetailModal(id); // Gunakan fungsi existing
	});


	// === TOMBOL EDIT DARI MODAL DETAIL ===
	$(document).on('click', '#editFromDetailBtn', function () {
		const id = this.dataset.id; // LANGSUNG DARI TOMBOL
		if (!id) return;

		const $btn = $(this);
		showButtonLoading($btn);

		$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=detail&id=${id}`, art => {
			hideButtonLoading($btn);
			if (art.error) return showToast(art.error, 'danger');

			$('#editId').val(art.id);
			$('#editTitle').val(art.title);
			$('#editContent').val(art.content || '');
			$('#editHashtags').val(art.hashtags || '');

			const loadOwner = () => {
				$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getOwner&id=${id}`, ownerId => {
					$('#editOwner').val(ownerId || '');
					$('#editModal').modal('show');
				});
			};

			if (usersCache) {
				loadOwner();
			} else {
				$.get(`${API_URL_USERS}users.php?token=${API_TOKEN}&action=getUsers&limit=100`, data => {
					usersCache = data;
					loadOwner();
				});
			}
		});
	});

	// === TOMBOL DOWNLOAD PDF DARI MODAL DETAIL ===
	$(document).on('click', '#downloadPdfBtn', function () {
		const id = $('#editFromDetailBtn').data('id');
		if (!id) return showToast('ID artikel tidak ditemukan', 'danger');

		const title = $('#detailTitle').text() || 'artikel';
		const content = $('#detailContent').html();
		
		// Create a printable version
		const printWindow = window.open('', '_blank');
		printWindow.document.write(`
			<!DOCTYPE html>
			<html>
			<head>
				<title>${title}</title>
				<style>
					body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; }
					h1 { color: #333; border-bottom: 2px solid #333; padding-bottom: 10px; }
					img { max-width: 100%; height: auto; }
					pre { background: #f4f4f4; padding: 10px; overflow-x: auto; }
					code { background: #f4f4f4; padding: 2px 5px; }
					@media print {
						body { margin: 20px; }
					}
				</style>
			</head>
			<body>
				<h1>${title}</h1>
				${content}
			</body>
			</html>
		`);
		printWindow.document.close();
		
		// Wait for content to load then trigger print
		setTimeout(() => {
			printWindow.print();
		}, 500);
		
		showToast('Dialog print/PDF terbuka di tab baru', 'info');
	});

	// === TOMBOL COPY MARKDOWN DARI MODAL DETAIL ===
	$(document).on('click', '#copyMarkdownBtn', function () {
		const id = $('#editFromDetailBtn').data('id');
		if (!id) return showToast('ID artikel tidak ditemukan', 'danger');

		const $btn = $(this);
		const originalHtml = $btn.html();
		$btn.prop('disabled', true);
		
		// Fetch original markdown content
		$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=detail&id=${id}`, art => {
			$btn.prop('disabled', false);
			$btn.html(originalHtml);
			
			if (art.error) {
				return showToast(art.error, 'danger');
			}
			
			const markdown = art.content || '';
			const title = art.title || 'Untitled';
			const fullMarkdown = `# ${title}\n\n${markdown}`;
			
			// Show modal with copyable content
			const modalHtml = `
				<div class="modal fade" id="copyMarkdownModal" tabindex="-1">
					<div class="modal-dialog modal-lg">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title"><i class="bi bi-markdown"></i> Copy Markdown</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
							</div>
							<div class="modal-body">
								<p class="text-muted small">Tekan Ctrl+A untuk select all, lalu Ctrl+C untuk copy:</p>
								<textarea id="markdownCopyArea" class="form-control" rows="15" readonly style="font-family: monospace; font-size: 13px;">${fullMarkdown.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</textarea>
							</div>
							<div class="modal-footer">
								<button type="button" class="btn btn-primary" id="selectAllMarkdownBtn">
									<i class="bi bi-cursor-text"></i> Select All
								</button>
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
							</div>
						</div>
					</div>
				</div>
			`;
			
			// Remove existing modal if any
			$('#copyMarkdownModal').remove();
			$('body').append(modalHtml);
			
			const modal = new bootstrap.Modal(document.getElementById('copyMarkdownModal'));
			modal.show();
			
			// Auto select when modal shown
			$('#copyMarkdownModal').on('shown.bs.modal', function() {
				const textarea = document.getElementById('markdownCopyArea');
				textarea.value = fullMarkdown; // Set actual value (not escaped)
				textarea.focus();
				textarea.select();
			});
			
			// Select All button
			$(document).off('click', '#selectAllMarkdownBtn').on('click', '#selectAllMarkdownBtn', function() {
				const textarea = document.getElementById('markdownCopyArea');
				textarea.focus();
				textarea.select();
				showToast('Text sudah dipilih - tekan Ctrl+C untuk copy', 'info');
			});
			
			// Cleanup on close
			$('#copyMarkdownModal').on('hidden.bs.modal', function() {
				$(this).remove();
			});
			
		}).fail(() => {
			$btn.prop('disabled', false);
			$btn.html(originalHtml);
			showToast('Gagal mengambil data artikel', 'danger');
		});
	});

	$(document).on('click', '.edit-btn', function () {
		const id = $(this).data('id');
		const $btn = $(this);
		openEditModalById(id, $btn);
	});

	// Buka modal EDIT untuk artikel tertentu (dipakai .edit-btn DAN alur
	// "simpan artikel lalu lanjut edit" setelah CREATE).
	function openEditModalById(id, $btn) {
		if ($btn) showButtonLoading($btn);

		$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=detail&id=${id}`, art => {
			if ($btn) hideButtonLoading($btn);
			if (art.error) return showToast(art.error, 'danger');
			$('#editId').val(art.id);
			$('#editTitle').val(art.title);
			$('#editContent').val(art.content || '');
			$('#editHashtags').val(art.hashtags || '');

			// Tunggu usersCache siap
			const loadOwner = () => {
				$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getOwner&id=${id}`, ownerId => {
					$('#editOwner').val(ownerId || '');
					$('#editModal').modal('show');
				});
			};
			if (usersCache) {
				loadOwner();
			} else {
				$.get(`${API_URL_USERS}users.php?token=${API_TOKEN}&action=getUsers&limit=100`, data => {
					usersCache = data;
					loadOwner();
				});
			}
		}).fail(() => {
			if ($btn) hideButtonLoading($btn);
			showToast('Gagal memuat data artikel', 'danger');
		});
	}


	$('#editForm').on('submit', function (e) {
		e.preventDefault();
		
		const id = $('#editId').val();
		const title = $('#editTitle').val();
		const content = $('#editContent').val();
		const hashtags = $('#editHashtags').val();
		const is_publish = $('#editPublish').is(':checked') ? 1 : 0;
		const c = $('#editOwnerId').val(); // user lama
		const iduser = $('#editOwner').val(); // AMBIL DARI SELECT
		const iduser_text = $('#editOwner').find(':selected').text(); // AMBIL DARI SELECT

		// TAMBAH iduser KE formData
		const formData = new FormData();
		formData.append('id', id);
		formData.append('title', title);
		formData.append('content', content);
		formData.append('hashtags', hashtags);
		formData.append('is_publish', is_publish);
		if (iduser) formData.append('iduser', iduser); // ← KIRIM!

		// Pastikan iduser ikut (jika diubah)
		if ($('#editOwner').val()) formData.append('iduser', $('#editOwner').val());

		// Show loading on save button
		const $saveBtn = $('#editForm button[type="submit"]');
		showButtonLoading($saveBtn);

		$.ajax({
			url: `${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=edit`,
			method: 'POST',
			data: formData,
			processData: false,
			contentType: false,
			success: function(res) {
				hideButtonLoading($saveBtn);
				if (res.error) return showToast(res.message || res.error, 'danger');
				// if(editOwnerId !== editOwner){
				// 	showToast('Pemilik baru >> ID user = '+ iduser +', Nama user = ' + iduser_text, 'info');
				// }
				if (saveContinueEnabled()) {
					// Preferensi "simpan lalu lanjut edit": modal TIDAK ditutup,
					// user melanjutkan mengedit artikel yang sama.
					showToast('Artikel diperbarui — lanjut edit', 'success');
				} else {
					showToast('Artikel diperbarui!', 'success');
					$('#editModal').modal('hide');
				}
				// Refresh hanya modal detail terakhir yang aktif
				const lastId = detailModalStack[detailModalStack.length - 1];
				if (lastId && lastId == id) {
					openDetailModal(id); // Refresh konten modal detail terakhir
				}

				loadArticles(currentPage, searchQuery);
			},
			error: function(xhr) {
				hideButtonLoading($saveBtn);
				showToast('Gagal simpan: ' + (xhr.responseJSON?.message || xhr.responseJSON?.error || 'Server error'), 'danger');
			}
		});
	});

	$(document).on('click', '.delete-btn', function () {
		const id = $(this).data('id');
		const $btn = $(this);
		if (!confirm('Yakin hapus artikel ini?')) return;

		showButtonLoading($btn);
		$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=delete&id=${id}`, res => {
			hideButtonLoading($btn);
			if (res.error) return showToast(res.message || res.error, 'danger');
			showToast('Artikel dihapus!', 'info');
			loadArticles(currentPage, searchQuery);
		}).fail(() => {
			hideButtonLoading($btn);
			showToast('Gagal menghapus artikel', 'danger');
		});
	});

	$(document).on('click', '#resetDb', function () {
		if (!confirm('Yakin reset semua artikel? Akan diisi 10 artikel baru.')) return;
		const $btn = $(this);
		showButtonLoading($btn);
		$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=reset&ngen=10`, res => {
			hideButtonLoading($btn);
			showToast(res.message, 'info');
			loadArticles(1);
		}).fail(() => {
			hideButtonLoading($btn);
			showToast('Gagal reset database', 'danger');
		});
	});

	// Load user ke dropdown
	$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getAll&limit=100`, res => {
		const $select = $('#createModal select[name="iduser"]').empty();
		res.data.forEach(u => $select.append(`<option value="${u.id}">${u.name}</option>`));
	});

	$('#createForm').on('submit', function (e) {
		e.preventDefault();
	 
		const title = $('#addTitle').val().trim();
		const content = $('#addContent').val();
		const hashtags = $('#addHashtags').val();
		const iduser = $('#addOwner').val();
		const is_publish = 0;

		const formData = `title=${encodeURIComponent(title)}&content=${encodeURIComponent(content)}&hashtags=${encodeURIComponent(hashtags)}&is_publish=${is_publish}`;

		// Show loading on save button
		const $saveBtn = $('#createForm button[type="submit"], button[form="createForm"]');
		showButtonLoading($saveBtn);

		$.post(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=create`, formData)
		.done(res => {
			if (res.error) {
				hideButtonLoading($saveBtn);
				return showToast(res.message || res.error, 'danger');
			}
			const idarticle = res.id;

			// === 1. SET PEMILIK (jika ada) ===
			if (iduser) {
				$.post(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=setOwner`, {idarticle, iduser})
				.done(() => {
					hideButtonLoading($saveBtn);
					
					// Tampilkan pesan dengan info konversi link
					let message = 'Artikel dibuat & pemilik diset!';
					if (res.links_converted && res.links_converted > 0) {
						message += ` (${res.links_converted} link wiki dikonversi)`;
					}
					showToast(message, 'success');
					
					$('#createModal').modal('hide');
					loadArticles(1);
					// Preferensi "simpan lalu lanjut edit": buka artikel baru di mode Edit
					if (saveContinueEnabled()) openEditModalById(idarticle);
				});
			} else {
				hideButtonLoading($saveBtn);
				
				// Tampilkan pesan dengan info konversi link
				let message = 'Artikel dibuat!';
				if (res.links_converted && res.links_converted > 0) {
					message += ` (${res.links_converted} link wiki dikonversi)`;
				}
				showToast(message, 'success');
				
				$('#createModal').modal('hide');
				loadArticles(1);
				// Preferensi "simpan lalu lanjut edit": buka artikel baru di mode Edit
				if (saveContinueEnabled()) openEditModalById(idarticle);
			}

			// === 2. UPDATE EMPTY TITLES LIST (REAL-TIME) ===
			if (typeof loadEmptyTitles === 'function') {
				loadEmptyTitles(); // ← GENIUS: RELOAD LIST LANGSUNG!
			}

		})
		.fail(() => {
			hideButtonLoading($saveBtn);
			showToast('Gagal buat artikel', 'danger');
		});
	});

	$(document).on('input', '#hashtagFilter', function () {
		const hashtag = this.value.trim();
		currentPage = 1;
		loadArticles(1, searchQuery, hashtag); // TAMBAH hashtag
	});

	// === GLOBAL VARIABLE ===
	let allUsers = []; // Simpan semua user

	// 1. LOAD USER SEKALI SAJA (di awal)
	$.get(`${API_URL_USERS}users.php?token=${API_TOKEN}&action=getUsers&limit=100`, data => {
		if (Array.isArray(data)) {
			allUsers = data;
			usersCache = data;

			// Isi dropdown edit (jika sudah ada)
			if ($('#editOwner').length) {
				fillSelect('#editOwner');
			}
		}
	}).fail(() => {
		console.error('Gagal load user untuk dropdown');
	});

	// Fungsi isi dropdown
	function fillSelect(selector, selectedId = null) {
		const $select = $(selector);
		$select.empty();
		$select.append('<option value="">Pilih Pemilik</option>');
		allUsers.forEach(u => {
			$select.append(`<option value="${u.id}">${u.name}</option>`);
		});
		if (selectedId) {
			$select.val(selectedId);
		}
	}

	// 2. PASTIKAN SETIAP KALI MODAL CREATE DIBUKA → LANGSUNG PILIH USER LOGIN
	$(document).on('shown.bs.modal', '#createModal', function () {
		const currentUserId = document.documentElement.dataset.currentUserId;

		if (!currentUserId) {
			console.warn('Tidak ada user login (session habis?)');
			return;
		}

		const $select = $('#addOwner');

		// Pastikan dropdown sudah terisi
		if ($select.find('option').length <= 1) {
			fillSelect('#addOwner', currentUserId);
		}

		// FORCE SELECT USER YANG LOGIN (INI YANG PALING PENTING!)
		$select.val(currentUserId);

		// Jika masih kosong → isi dulu baru set
		if ($select.val() !== currentUserId) {
			fillSelect('#addOwner', currentUserId);
		}

		console.log('Force select user ID:', currentUserId, '| Terpilih:', $select.val());
		$select.focus();
	});

	$(document).on('hidden.bs.modal', '.modal', function () {
		// Pastikan aria-hidden = true saat tersembunyi
		$(this).attr('aria-hidden', 'true');

		// Kembalikan fokus ke tombol trigger (tombol Detail/Edit)
		const trigger = $(this).data('bs.modal')?._trigger;
		if (trigger && trigger.length) {
			trigger.focus();
		} else {
			$('body').focus(); // fallback
		}
	});

	$(document).on('shown.bs.modal', '.modal', function () {
		// Pastikan aria-hidden = false saat muncul
		$(this).attr('aria-hidden', 'false');

		// Fokus ke konten atau tombol pertama
		const $firstInput = $(this).find('input, textarea, button, [tabindex]:not([tabindex="-1"])').first();
		if ($firstInput.length) {
			$firstInput.focus();
		}
	});

	// === VERSI-2 (gaya diagnosa) untuk modal EDIT ===
	// Preview menjadi scroll-container sendiri — perilaku sinkron identik
	// dengan halaman diagnosa. Pilihan disimpan di localStorage.
	function applyMdV2(on) {
		$('#editModal').toggleClass('md-v2', !!on);
		$('#editMdV2Toggle').toggleClass('active', !!on);
		try { localStorage.setItem('mdV2', on ? '1' : '0'); } catch (e) {}
		// Peta baris visual tergantung lebar — paksa rebuild, lalu sinkron
		// ulang posisi caret setelah layout berubah.
		$(window).trigger('resize');
		$('#editContent').trigger('keyup');
	}
	$(document).off('click.mdv2').on('click.mdv2', '#editMdV2Toggle', function () {
		// Versi 2 & Versi 3 saling eksklusif — aktifkan salah satu mematikan lainnya.
		if ($('#editModal').hasClass('md-v2')) applyMdV2(false);
		else {
			if ($('#editModal').hasClass('md-v3') || $('#createModal').hasClass('md-v3')) applyMdV3(false);
			applyMdV2(true);
		}
	});

	// === VERSI 3 (gaya diagnosa penuh, tanpa distraksi) ===
	// Mengadopsi sepenuhnya halaman diagnosa-sinkron-preview.html sebagai
	// mode editor: split 50/50 penuh, tipografi diagnosa (monospace 16px,
	// padding 12px, border 0), preview panel sendiri latar #f8f9fa — tanpa
	// panel/marker apa pun di atas area kerja. Tersimpan di localStorage.
	function applyMdV3(on) {
		$('#editModal').toggleClass('md-v3', !!on);
		$('#createModal').toggleClass('md-v3', !!on);
		$('.md-v3-toggle').toggleClass('active', !!on);
		try { localStorage.setItem('mdV3', on ? '1' : '0'); } catch (e) {}
		// Peta baris visual tergantung lebar/tinggi — paksa rebuild, lalu
		// sinkron ulang posisi caret setelah layout berubah.
		$(window).trigger('resize');
		$('#editContent, #addContent').trigger('keyup');
	}
	$(document).off('click.mdv3').on('click.mdv3', '.md-v3-toggle', function () {
		if ($('#editModal').hasClass('md-v3') || $('#createModal').hasClass('md-v3')) {
			applyMdV3(false);
		} else {
			if ($('#editModal').hasClass('md-v2')) applyMdV2(false);
			applyMdV3(true);
		}
	});

	// ==== TOGGLE "Hover" & "Preview" (baris judul modal) ====
	// localStorage: mdHoverSync ('1' = on, bawaan OFF — preview hanya mengikuti
	// caret/seleksi, bukan gerakan/scroll mouse), mdScrollSync ('0' = off,
	// bawaan ON), mdPreviewShow ('0' = sembunyi, bawaan tampil).
	function getEditorPref(key, defaultOn) {
		let v = null;
		try { v = localStorage.getItem(key); } catch (e) {}
		return v === null ? defaultOn : v !== '0';
	}
	// Preferensi "simpan artikel lalu lanjut edit" (mdSaveContinue, bawaan OFF).
	// Dibaca LIVE (bukan cache) supaya perubahan di halaman Preferensi langsung
	// berlaku tanpa reload.
	function saveContinueEnabled() {
		let v = null;
		try { v = localStorage.getItem('mdSaveContinue'); } catch (e) {}
		return v === '1';
	}
	function applyEditorLayoutPrefs() {
		const hoverOn = getEditorPref('mdHoverSync', false);
		const syncOn = getEditorPref('mdScrollSync', true);
		const previewOn = getEditorPref('mdPreviewShow', true);
		// Status tombol di SEMUA modal (edit + create)
		$('.md-hover-toggle').toggleClass('active', hoverOn);
		$('.md-sync-toggle').toggleClass('active', syncOn);
		$('.md-preview-toggle').toggleClass('active', previewOn);
		// Visibility preview di semua container editor
		$('.markdown-editor-container').toggleClass('md-preview-hidden', !previewOn);
		// Editor fit-height: tandai modal agar CSS merentangkan editor
		// mengisi sisa ruang modal saat preview disembunyikan.
		$('#editModal, #createModal').toggleClass('md-preview-off', !previewOn);
		// Lebar textarea berubah (full width saat preview sembunyi) → rebuild peta visual
		$(window).trigger('resize.vmap');
	}
	$(document).off('click.mdhover').on('click.mdhover', '.md-hover-toggle', function () {
		const next = !getEditorPref('mdHoverSync', false);
		try { localStorage.setItem('mdHoverSync', next ? '1' : '0'); } catch (e) {}
		applyEditorLayoutPrefs();
	});
	$(document).off('click.mdsync').on('click.mdsync', '.md-sync-toggle', function () {
		const next = !getEditorPref('mdScrollSync', true);
		try { localStorage.setItem('mdScrollSync', next ? '1' : '0'); } catch (e) {}
		applyEditorLayoutPrefs();
	});
	$(document).off('click.mdpreview').on('click.mdpreview', '.md-preview-toggle', function () {
		const next = !getEditorPref('mdPreviewShow', true);
		try { localStorage.setItem('mdPreviewShow', next ? '1' : '0'); } catch (e) {}
		applyEditorLayoutPrefs();
	});
	$(document).off('click.mdcolor').on('click.mdcolor', '.md-color-toggle', function () {
		let next = true;
		try { next = localStorage.getItem('mdSyntaxColor') !== '0' ? false : true; } catch (e) {}
		try { localStorage.setItem('mdSyntaxColor', next ? '1' : '0'); } catch (e) {}
		if (typeof window.applyMdSyntaxColor === 'function') window.applyMdSyntaxColor();
	});
	$(document).on('shown.bs.modal.mdv2', '#editModal', function () {
		let saved = null;
		try { saved = localStorage.getItem('mdV2'); } catch (e) {}
		if (saved === '1') applyMdV2(true);
		// Versi 3: terapkan preferensi tersimpan saat modal dibuka.
		try { saved = localStorage.getItem('mdV3'); } catch (e) {}
		if (saved === '1') applyMdV3(true);
		// PREFERENSI (halaman Preferensi): terapkan ukuran font editor
		// tersimpan setiap kali modal dibuka.
		if (typeof window.applyMdEditorPrefs === 'function') window.applyMdEditorPrefs();
		// Toggle Hover & Preview: sinkronkan status tombol + visibility preview.
		applyEditorLayoutPrefs();
		// Toggle "Warna" (pewarnaan sintaks panel editor).
		if (typeof window.applyMdSyntaxColor === 'function') window.applyMdSyntaxColor();
	});

	$(document).on('shown.bs.modal', '#editModal', function () {
		setTimeout(() => {
			initHashtagAutocomplete('#editHashtags');
			initMarkdownSplit('#editContent', '#editContent-preview');
			$('#editTitle').focus();

			// PERBAIKI: DEKLARASI art DULU
			const art = {
				is_publish: $('#editPublish').is(':checked') ? 1 : 0
			};
			$('#editPublish').prop('checked', art.is_publish == 1);
			
			// Update character count
			$('#editContentCharCount').text($('#editContent').val().length);
		}, 100);
	});

	$(document).on('shown.bs.modal', '#createModal', function () {
		setTimeout(() => {
			initHashtagAutocomplete('#addHashtags');
			initMarkdownSplit('#addContent', '#addContent-preview'); // GANTI INI
			// Toggle Hover & Preview: sinkronkan status tombol + visibility
			applyEditorLayoutPrefs();
			if (typeof window.applyMdSyntaxColor === 'function') window.applyMdSyntaxColor();
			// Versi 3: terapkan preferensi tersimpan saat modal dibuka.
			let v3saved = null;
			try { v3saved = localStorage.getItem('mdV3'); } catch (e) {}
			if (v3saved === '1') applyMdV3(true);
			$('#addOwner').focus();
			
			// Reset and update character count
			$('#addContentCharCount').text($('#addContent').val().length);
		}, 100);
	});

	$(document).on('click', '#addArticleBtn', function () {
		// Bersihkan form
		$('#createForm')[0].reset();
		$('#addOwner').val('');
		$('#createModal').modal('show');
	});

	$(document).on('click', '.wiki-link', function (e) {
		e.preventDefault();
		const url = this.href;
		console.log('URL = ' + url);
		const urlObj = new URL(url);
		const action = urlObj.searchParams.get('action');

		if (action === 'searchByTitle') {
				const title = urlObj.searchParams.get('title');
				console.log('TITLE = ' + title);
				$.get(url, function (article) {
					if (article && article.id) {
						openDetailModal(article.id); // GANTI INI
					} else {
						openCreateModalWithAI(title);
					}
				}).fail(() => {
					showToast('ART574 : Gagal mencari artikel', 'danger');
				});
		} else {
				const search = urlObj.searchParams.get('search');
				const clean = stripMarkdown(decodeURIComponent(search));
				$('#searchInput').val(clean).trigger('input').focus();
				currentPage = 1;
				searchQuery = clean;
				loadArticles(1, clean);
		}
	});

	$(document).on('click', '.wiki-special-link', function (e) {
	e.preventDefault();
	const id = $(this).data('id');

	$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=detail&id=${id}`, data => {
		if (data && data.id) {
			openDetailModal(data.id); // GANTI INI
		} else {
			$('#addTitle').val($(this).data('name'));
			$('#addContent').val(`ID tidak ditemukan`);
			$('#addHashtags').val('');
			$('#createModal').modal('show');
			setTimeout(() => $('#addContent').focus(), 300);
			}
		}).fail(() => {
			showToast('Gagal memeriksa artikel', 'danger');
		});
	});


	// loadArticles(1);

	function startApp() {
		loadArticles(1);
	}

	// Di akhir $(document).ready()
	if (typeof marked === 'undefined') {
		const script = document.createElement('script');
		// script.src = 'https://cdn.jsdelivr.net/npm/marked/marked.min.js';
		script.src = 'http://localhost:8897/assets/offline/marked.min.js';
		script.onload = () => startApp();
		document.head.appendChild(script);
	} else {
		startApp();
	}

	// Di akhir $(document).ready()
	$(document).on('click', '.publish-btn, .unpublish-btn', function () {
		const id = $(this).data('id');
		const isPublish = $(this).hasClass('publish-btn');
		const action = isPublish ? 'publish' : 'unpublish';
		const confirmMsg = isPublish ? 'Publikasikan artikel ini?' : 'Jadikan draft?';

		if (!confirm(confirmMsg)) return;

		$.post(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=${action}`, { id })
			.done(res => {
				if (res.error) return showToast(res.message || res.error, 'danger');
				showToast(isPublish ? 'Artikel dipublikasikan!' : 'Artikel jadi draft.', 'success');
				loadArticles(currentPage, searchQuery);
			})
			.fail(() => showToast('Gagal update status', 'danger'));
	});

	// === TOGGLE DETAIL META SECTION ===
	$(document).on('click', '#toggleDetailMeta', function () {
		const $section = $('#detailMetaSection');
		const $icon = $(this).find('i');
		
		if ($section.is(':visible')) {
			$section.slideUp(200);
			$icon.removeClass('bi-chevron-up').addClass('bi-chevron-down');
			$(this).html('<i class="bi bi-chevron-down"></i> Info Artikel');
		} else {
			$section.slideDown(200);
			$icon.removeClass('bi-chevron-down').addClass('bi-chevron-up');
			$(this).html('<i class="bi bi-chevron-up"></i> Sembunyikan Info');
		}
	});

	// === KLIK BADGE KOMENTAR → BUKA MODAL KOMENTAR ===
	// mode 'all': navigasi sepanjang seluruh list artikel
	$(document).on('click', '.comment-count-badge', function (e) {
		e.preventDefault();
		e.stopPropagation();
		const articleId = $(this).data('id');
		if (articleId) {
			openCommentsModal(articleId, 'all');
		}
	});

	// === TOMBOL [KOMENTAR] DI KARTU ARTIKEL → BUKA MODAL KOMENTAR ===
	// mode 'all': navigasi sepanjang seluruh list artikel
	// (beda dengan kartu "Artikel dengan Komentar Belum Approval" yang memakai mode 'pending')
	$(document).on('click', '.comment-open-btn', function (e) {
		e.preventDefault();
		e.stopPropagation();
		const articleId = $(this).data('id');
		if (articleId) {
			openCommentsModal(articleId, 'all');
		}
	});

	// === APPROVE KOMENTAR ===
	$(document).on('click', '.approve-comment-btn', function (e) {
		e.preventDefault();
		e.stopPropagation();
		const commentId = $(this).data('id');
		const $btn = $(this);
		
		if (!confirm('Approve komentar ini?')) return;
		
		$btn.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i>');
		
		$.ajax({
			url: `${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=approveComment`,
			method: 'POST',
			contentType: 'application/json',
			data: JSON.stringify({ comment_id: commentId })
		})
		.done(res => {
			if (res.success) {
				showToast('Komentar berhasil di-approve!', 'success');
				// Refresh modal komentar
				const articleId = window.currentCommentsArticleId;
				if (articleId) openCommentsModal(articleId);
				// Refresh list artikel untuk update badge
				loadArticles(currentPage, searchQuery);
				// Refresh list pending comments
				if (typeof window.loadPendingCommentsArticles === 'function') {
					window.loadPendingCommentsArticles();
				}
			} else {
				showToast(res.message || res.error || 'Gagal approve komentar', 'danger');
				$btn.prop('disabled', false).html('<i class="bi bi-check-lg"></i>');
			}
		})
		.fail(() => {
			showToast('Gagal approve komentar', 'danger');
			$btn.prop('disabled', false).html('<i class="bi bi-check-lg"></i>');
		});
	});

	// === HAPUS KOMENTAR ===
	$(document).on('click', '.delete-comment-btn', function (e) {
		e.preventDefault();
		e.stopPropagation();
		const commentId = $(this).data('id');
		const $btn = $(this);
		
		if (!confirm('Hapus komentar ini? Balasan juga akan dihapus.')) return;
		
		$btn.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i>');
		
		$.ajax({
			url: `${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=deleteComment`,
			method: 'POST',
			contentType: 'application/json',
			data: JSON.stringify({ comment_id: commentId })
		})
		.done(res => {
			if (res.success) {
				showToast('Komentar berhasil dihapus!', 'success');
				// Refresh modal komentar
				const articleId = window.currentCommentsArticleId;
				if (articleId) openCommentsModal(articleId);
				// Refresh list artikel untuk update badge
				loadArticles(currentPage, searchQuery);
				// Refresh list pending comments
				if (typeof window.loadPendingCommentsArticles === 'function') {
					window.loadPendingCommentsArticles();
				}
			} else {
				showToast(res.message || res.error || 'Gagal hapus komentar', 'danger');
				$btn.prop('disabled', false).html('<i class="bi bi-trash"></i>');
			}
		})
		.fail(() => {
			showToast('Gagal hapus komentar', 'danger');
			$btn.prop('disabled', false).html('<i class="bi bi-trash"></i>');
		});
	});

	// === AKSI MASSAL KOMENTAR: checkbox, [Tandai Semua], [Terima] ===
	// Checkbox diubah → update status tombol [Terima]
	$(document).on('change', '#commentsList .comment-mark', function () {
		updateApproveMarkedState();
	});

	// [Tandai Semua] → centang semua checkbox komentar
	// [Tandai Semua] TOGGLE: klik 1x → centang semua; klik lagi → uncheck semua
	$(document).on('click', '#btnMarkAllComments', function () {
		const $boxes = $('#commentsList .comment-mark');
		const allChecked = $boxes.length > 0 && $boxes.filter(':checked').length === $boxes.length;
		$boxes.prop('checked', !allChecked);
		updateApproveMarkedState();
	});

	// [Terima] → approve semua komentar yang ditandai (hanya yang belum approved)
	$(document).on('click', '#btnApproveMarked', function () {
		const ids = [];
		$('#commentsList .comment-mark:checked').each(function () {
			if ($(this).data('approved') != 1) ids.push($(this).data('id'));
		});
		if (ids.length === 0) {
			showToast('Tidak ada komentar baru yang ditandai', 'warning');
			return;
		}
		if (!confirm(`Terima (approve) ${ids.length} komentar yang ditandai?`)) return;
		
		const $btn = $(this);
		$btn.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i>');
		
		$.ajax({
			url: `${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=approveCommentsBulk`,
			method: 'POST',
			contentType: 'application/json',
			data: JSON.stringify({ comment_ids: ids })
		})
		.done(res => {
			if (res.success) {
				showToast(res.message || `${ids.length} komentar berhasil di-approve!`, 'success');
				const articleId = window.currentCommentsArticleId;
				if (articleId) openCommentsModal(articleId);
				loadArticles(currentPage, searchQuery);
				if (typeof window.loadPendingCommentsArticles === 'function') {
					window.loadPendingCommentsArticles();
				}
			} else {
				showToast(res.message || res.error || 'Gagal approve massal', 'danger');
				$btn.prop('disabled', false).html('<i class="bi bi-check-all"></i> Terima');
			}
		})
		.fail(() => {
			showToast('Gagal approve massal', 'danger');
			$btn.prop('disabled', false).html('<i class="bi bi-check-all"></i> Terima');
		});
	});

	// === [TOLAK] MASSAL: khusus komentar yang sudah approved — batalkan approval ===
	$(document).on('click', '#btnRejectMarked', function () {
		const ids = [];
		$('#commentsList .comment-mark:checked').each(function () {
			if ($(this).data('approved') == 1) ids.push($(this).data('id'));
		});
		if (ids.length === 0) {
			showToast('Tandai komentar yang sudah approved untuk ditolak', 'warning');
			return;
		}
		if (!confirm(`Tolak (batalkan approval) ${ids.length} komentar yang ditandai?`)) return;
		
		const $btn = $(this);
		$btn.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i>');
		
		$.ajax({
			url: `${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=rejectCommentsBulk`,
			method: 'POST',
			contentType: 'application/json',
			data: JSON.stringify({ comment_ids: ids })
		})
		.done(res => {
			if (res.success) {
				showToast(res.message || `${ids.length} komentar ditolak`, 'success');
				const articleId = window.currentCommentsArticleId;
				if (articleId) openCommentsModal(articleId);
				loadArticles(currentPage, searchQuery);
				if (typeof window.loadPendingCommentsArticles === 'function') {
					window.loadPendingCommentsArticles();
				}
			} else {
				showToast(res.message || res.error || 'Gagal tolak massal', 'danger');
				$btn.prop('disabled', false).html('<i class="bi bi-x-lg"></i> TOLAK');
			}
		})
		.fail(() => {
			showToast('Gagal tolak massal', 'danger');
			$btn.prop('disabled', false).html('<i class="bi bi-x-lg"></i> TOLAK');
		});
	});

	// === PENCARIAN JUDUL di modal komentar: klik icon cari -> input muncul ===
	$(document).on('click', '#btnCommentsSearch', function () {
		const $wrap = $('#commentsSearchWrap');
		$wrap.toggleClass('open');
		if ($wrap.hasClass('open')) {
			$('#commentsSearchInput').trigger('focus');
		} else {
			$('#commentsSearchResults').empty().hide();
		}
	});

	let commentsSearchTimer = null;
	$(document).on('input', '#commentsSearchInput', function () {
		const q = this.value.trim();
		if (commentsSearchTimer) clearTimeout(commentsSearchTimer);
		const $res = $('#commentsSearchResults');
		if (!q) { $res.empty().hide(); return; }
		commentsSearchTimer = setTimeout(() => {
			$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getAll&search=${encodeURIComponent(q)}&limit=8`)
				.done(res => {
					const items = (res && res.data) || [];
					if (!items.length) {
						$res.html('<div class="comments-search-empty">Tidak ada judul yang cocok.</div>').show();
						return;
					}
					$res.html(items.map(a =>
						`<button type="button" class="comments-search-item" data-id="${a.id}">${escapeHtml(a.title || '')}</button>`
					).join('')).show();
				})
				.fail(() => { $res.empty().hide(); });
		}, 300);
	});

	// Pilih hasil pencarian -> buka modal komentar artikel itu (lingkup mode dipertahankan)
	$(document).on('click', '.comments-search-item', function () {
		const id = $(this).data('id');
		$('#commentsSearchWrap').removeClass('open');
		$('#commentsSearchResults').empty().hide();
		$('#commentsSearchInput').val('');
		if (id) openCommentsModal(id, window.currentCommentsModalMode || 'all');
	});

	// Klik di luar panel pencarian -> tutup
	$(document).on('click', function (e) {
		if ($(e.target).closest('#commentsSearchWrap').length) return;
		$('#commentsSearchWrap').removeClass('open');
		$('#commentsSearchResults').hide();
	});

	// === NAVIGASI ANTAR ARTIKEL di modal komentar: < = terbaru, > = terlama ===
	// Lingkup navigasi mengikuti mode modal: 'pending' (hanya artikel berkomentar pending)
	// atau 'all' (seluruh list artikel)
	$(document).on('click', '#commentsNavPrev', function () {
		const prevId = (window.currentCommentsNav || {}).prev_id;
		if (prevId) openCommentsModal(prevId, window.currentCommentsModalMode || 'all');
	});
	$(document).on('click', '#commentsNavNext', function () {
		const nextId = (window.currentCommentsNav || {}).next_id;
		if (nextId) openCommentsModal(nextId, window.currentCommentsModalMode || 'all');
	});

	// === FIX: Blur focused element before modal hides to prevent aria-hidden warning ===
	$('#commentsModal, #detailModal, #editModal, #createModal').on('hide.bs.modal', function () {
		const activeEl = document.activeElement;
		if (activeEl && this.contains(activeEl)) {
			activeEl.blur();
		}
	});

	// === DASHBOARD: kartu artikel mengarah ke sini dengan ?detail=<id> —
	// buka otomatis modal detail versi admin, lalu bersihkan URL agar
	// reload/refresh tidak membuka modal lagi.
	const dashDetailId = new URLSearchParams(window.location.search).get('detail');
	if (dashDetailId) {
		history.replaceState(null, '', window.location.pathname);
		openDetailModal(dashDetailId);
	}

}); // EO document.ready ------------------------

// === HELPER AKSI MASSAL KOMENTAR ===
// Update status tombol [Terima] + teks info (aktif hanya jika ada yang ditandai).
// Label [Tandai Semua] juga mengikuti keadaan: semua tercentang → "Batal Tandai"
function updateApproveMarkedState() {
	const $boxes = $('#commentsList .comment-mark');
	const total = $boxes.filter(':checked').length;
	const approvedChecked = $boxes.filter(':checked').filter(function () { return $(this).data('approved') == 1; }).length;
	$('#btnApproveMarked').prop('disabled', total === 0);
	// [TOLAK] khusus komentar yang sudah approved: aktif jika ada yang diceklist ber-status approved
	$('#btnRejectMarked').prop('disabled', approvedChecked === 0);
	$('#commentsMarkInfo').text(total > 0 ? `${total} komentar ditandai` + (approvedChecked > 0 ? ` · ${approvedChecked} approved` : '') : '');
	$('#btnMarkAllComments').html(total > 0 && total === $boxes.length
		? '<i class="bi bi-square"></i> Batal Tandai'
		: '<i class="bi bi-check2-square"></i> Tandai Semua');
}

// Reset semua tanda (uncheck + matikan [Terima] + hapus info + label tombol kembali)
function resetCommentsMarking() {
	$('#commentsList .comment-mark').prop('checked', false);
	$('#btnApproveMarked').prop('disabled', true).html('<i class="bi bi-check-all"></i> Terima');
	$('#btnRejectMarked').prop('disabled', true).html('<i class="bi bi-x-lg"></i> TOLAK');
	$('#commentsMarkInfo').text('');
}

// === FUNGSI BUKA MODAL KOMENTAR ===
// mode 'all'    : dari list artikel (badge / tombol [Komentar]) — navigasi sepanjang list artikel
// mode 'pending': dari kartu "Artikel dengan Komentar Belum Approval" — navigasi hanya antar
//                 artikel yang punya komentar belum di-approve; jika tidak ada komentar pending,
//                 dialog tidak dibuka.
function openCommentsModal(articleId, mode) {
	// Tutup panel pencarian judul saat membuka artikel lain
	$('#commentsSearchWrap').removeClass('open');
	$('#commentsSearchResults').empty().hide();
	
	// Simpan article ID untuk refresh setelah approve/delete
	window.currentCommentsArticleId = articleId;
	// Mode dipertahankan saat dipanggil ulang tanpa parameter (refresh setelah approve/delete)
	mode = mode || window.currentCommentsModalMode || 'all';
	window.currentCommentsModalMode = mode;
	
	const $modal = $('#commentsModal');
	const $list = $('#commentsList');
	
	// Reset dan tampilkan loading
	$('#commentsArticleTitle').text('Memuat...');
	$('#commentsViewCount').text('...');
	$('#commentsCount').text('...');
	$list.html('<p class="text-muted text-center"><i class="bi bi-hourglass-split"></i> Memuat komentar...</p>');
	
	// Buka modal
	const modal = bootstrap.Modal.getOrCreateInstance($modal[0]);
	modal.show();
	
	// Fetch data komentar
	$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getCommentsWithReplies&article_id=${articleId}&mode=${mode}`)
		.done(response => {
			if (response.error) {
				$list.html(`<p class="text-danger text-center">${response.message || response.error}</p>`);
				return;
			}
			
			// MODE PENDING: jika semua komentar artikel ini selesai di-approve (list pending kosong):
			// berpindah ke artikel pending berikutnya (lebih dulu yang LEBIH LAMA: next_id, lalu yang
			// LEBIH BARU: prev_id dari navigasi lingkup pending) — JIKA ADA; jika tidak ada lagi,
			// tutup modal (antrean pending habis).
			if (mode === 'pending') {
				const pendingCount = (response.data || []).filter(c => !c.is_approved).length;
				if (pendingCount === 0) {
					const nav = response.nav || {};
					const nextPendingArticle = nav.next_id || nav.prev_id;
					if (nextPendingArticle) {
						if (typeof showToast === 'function') {
							showToast('Semua komentar artikel ini sudah di-approve — lanjut ke artikel berikutnya.', 'info');
						}
						openCommentsModal(nextPendingArticle, 'pending');
						return;
					}
					// Tidak ada lagi artikel dengan komentar pending -> tutup modal
					modal.hide();
					$list.empty();
					if (typeof showToast === 'function') {
						showToast('Semua komentar sudah di-approve. Tidak ada lagi yang pending.', 'success');
					}
					return;
				}
			}
			
			// Update info artikel
			$('#commentsArticleTitle').text(response.article?.title || 'Artikel');
			$('#commentsViewCount').text(response.article?.views || 0);
			$('#commentsCount').text(response.comment_count || 0);
			
			// Penandaan email komentator (jumlah komentar yang pernah dihapus per email)
			window.currentCommentDeletionFlags = response.deletion_flags || {};
			
			// Navigasi antar artikel: < = terbaru, > = terlama (disabled di ujung)
			window.currentCommentsNav = response.nav || {};
			$('#commentsNavPrev').prop('disabled', !window.currentCommentsNav.prev_id);
			$('#commentsNavNext').prop('disabled', !window.currentCommentsNav.next_id);
			
			// Reset tanda massal dari artikel sebelumnya
			resetCommentsMarking();
			
			// Render komentar
			const comments = response.data || [];
			if (comments.length === 0) {
				$list.html('<p class="text-muted text-center"><i class="bi bi-chat"></i> Belum ada komentar.</p>');
				return;
			}
			
			// Build comment tree
			const commentTree = buildCommentTree(comments);
			$list.html(renderCommentTree(commentTree, 0));
			updateApproveMarkedState();
			// URL /artikel/<slug> yang di-paste -> link card (teks / gambar+teks)
			if (typeof window.upgradeCommentArticleLinks === 'function') {
				window.upgradeCommentArticleLinks($list[0], {
					apiBase: `${API_URL_ARTICLES}articles.php?action=`,
					token: API_TOKEN,
					siteName: 'MPC1'
				});
			}
		})
		.fail(() => {
			$list.html('<p class="text-danger text-center"><i class="bi bi-exclamation-circle"></i> Gagal memuat komentar.</p>');
		});
}

// === BUILD COMMENT TREE (untuk indentasi balasan) ===
function buildCommentTree(comments) {
	const commentMap = {};
	const tree = [];
	
	// Buat map berdasarkan id
	comments.forEach(c => {
		c.children = [];
		commentMap[c.id] = c;
	});
	
	// Susun tree
	comments.forEach(c => {
		if (c.parent_id && commentMap[c.parent_id]) {
			commentMap[c.parent_id].children.push(c);
		} else {
			tree.push(c);
		}
	});
	
	// Sort by date desc (terbaru di atas)
	tree.sort((a, b) => new Date(b.date_add) - new Date(a.date_add));
	
	return tree;
}

// === RENDER COMMENT TREE (dengan indentasi) ===
function renderCommentTree(comments, level = 0) {
	if (!comments || comments.length === 0) return '';
	
	let html = '';
	const maxIndent = 4; // Max level indentasi
	const actualLevel = Math.min(level, maxIndent);
	const marginLeft = actualLevel * 24; // 24px per level
	
	comments.forEach(c => {
		const isApproved = c.is_approved == 1;
		const statusBadge = isApproved 
			? '<span class="badge bg-success ms-2"><i class="bi bi-check-circle"></i> Approved</span>' 
			: '<span class="badge bg-warning text-dark ms-2"><i class="bi bi-hourglass-split"></i> Menunggu approval</span>';
		const bgClass = isApproved ? '' : 'bg-light border-warning';
		const isReply = level > 0;
		
		// Checkbox penandaan (untuk aksi massal Tandai Semua / Terima)
		const markBox = `<input type="checkbox" class="form-check-input comment-mark ms-1" data-id="${c.id}" data-approved="${c.is_approved}" data-email="${escapeHtml(c.email || '')}" title="Tandai komentar">`;
		
		// Badge penandaan email: jumlah komentar komentator ini yang sudah dihapus
		const delFlags = window.currentCommentDeletionFlags || {};
		const delCount = delFlags[String(c.email || '').toLowerCase()] || 0;
		const delBadge = delCount > 0 
			? `<span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1" title="Email ini sudah memiliki ${delCount} komentar yang dihapus"><i class="bi bi-trash3"></i> ${delCount} dihapus</span>` 
			: '';
		
		// Tombol aksi admin
		const approveBtn = !isApproved 
			? `<button class="btn btn-sm btn-success approve-comment-btn" data-id="${c.id}" title="Approve komentar"><i class="bi bi-check-lg"></i></button>` 
			: '';
		const deleteBtn = `<button class="btn btn-sm btn-danger delete-comment-btn" data-id="${c.id}" title="Hapus komentar"><i class="bi bi-trash"></i></button>`;
		
		html += `
			<div class="comment-item mb-3 ${isReply ? 'reply-comment' : ''}" style="margin-left: ${marginLeft}px;" data-comment-id="${c.id}">
				<div class="card ${bgClass}">
					<div class="card-body py-2 px-3">
						<div class="d-flex justify-content-between align-items-start mb-1">
							<div class="d-flex align-items-center flex-wrap">
								${markBox}
								<strong class="text-primary ms-1">${escapeHtml(c.name)}</strong>
								${statusBadge}
								${delBadge}
								${isReply ? '<span class="badge bg-info ms-1"><i class="bi bi-reply"></i> Balasan</span>' : ''}
							</div>
							<div class="d-flex align-items-center gap-2">
								<small class="text-muted">
									<i class="bi bi-calendar3"></i> ${formatCommentDate(c.date_add)}
								</small>
								<div class="btn-group btn-group-sm">
									${approveBtn}
									${deleteBtn}
								</div>
							</div>
						</div>
						<p class="card-text mb-0 small">${window.safeCommentHtml ? safeCommentHtml(c.content) : escapeHtml(c.content)}</p>
					</div>
				</div>
			</div>
		`;
		
		// Render children (balasan)
		if (c.children && c.children.length > 0) {
			// Sort children by date asc (balasan lama di atas)
			c.children.sort((a, b) => new Date(a.date_add) - new Date(b.date_add));
			html += renderCommentTree(c.children, level + 1);
		}
	});
	
	return html;
}

// === FORMAT TANGGAL KOMENTAR ===
function formatCommentDate(dateStr) {
	if (!dateStr) return '-';
	const date = new Date(dateStr);
	return date.toLocaleDateString('id-ID', {
		day: 'numeric',
		month: 'short',
		year: 'numeric',
		hour: '2-digit',
		minute: '2-digit'
	});
}

// === TAMBAH VARIABEL GLOBAL UNTUK TRACKING STACK MODAL DETAIL ===
let detailModalStack = []; // Menyimpan ID artikel yang sedang dibuka di modal detail

// Update tombol kembali berdasarkan status stack
function updateBackButton() {
	const $backBtn = $('#backFromDetailBtn');
	if (detailModalStack.length > 1) {
		$backBtn.prop('disabled', false).removeClass('disabled');
	} else {
		$backBtn.prop('disabled', true).addClass('disabled');
	}
}

// Ganti fungsi showDetailModalAfterHide & openDetailModal jadi seperti ini:
function openDetailModal(id) {
	// Show loading in detail content
	$('#detailTitle').html('<span class="loading-spinner loading-spinner-sm"></span>');
	$('#detailContent').html('<div class="text-center py-4"><span class="loading-spinner"></span> <span class="ms-2">Memuat artikel...</span></div>');
	$('#detailRelatedList').html('<p class="text-muted text-center py-2">Memuat artikel terkait...</p>');
	
	// Show modal first with loading state
	const modalEl = document.getElementById('detailModal');
	const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
	modal.show();

	$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=detail&id=${id}`, data => {
		if (data.error) return showToast(data.error, 'danger');

		$('#detailTitle').text(data.title);
		$('#detailHashtags').text(data.hashtags || '-');
		$('#detailDateAdd').text(data.date_add);
		$('#detailDateUpdate').text(data.date_update || data.date_add);
		$('#detailByteSize').text(formatBytes(data.byte_size || 0));
		$('#editFromDetailBtn').attr('data-id', id);

		let processed = marked.parse(data.content || '', { breaks: true, gfm: true, sanitize: false });
		if (window.renderDetailMarkdown) processed = window.renderDetailMarkdown(data.content);

		renderMarkdownWithRelated(processed, id).then(finalHtml => {
			$('#detailContent').html(finalHtml);
			if (window.upgradeImageLinks) window.upgradeImageLinks(document.getElementById('detailContent'));

			// === BARIS BARU: PASTIKAN SCROLL KE ATAS ===
			const $modalBody = $('#detailModal .modal-body');
			if ($modalBody.length) {
				$modalBody.scrollTop(0);           // Reset scroll modal body
			}
			// Jaga-jaga kalau konten langsung di .modal-dialog
			$('#detailModal').scrollTop(0);

			// Tambahkan ID artikel ke stack (hanya jika belum ada di paling atas)
			if (detailModalStack[detailModalStack.length - 1] !== id) {
				detailModalStack.push(id);
			}
			
			// Update tombol kembali
			updateBackButton();

			// Render KaTeX setelah modal muncul
			if (typeof window.renderKaTeX === 'function') {
				window.renderKaTeX(document.getElementById('detailContent'));
			}
		});
		
		// Load related articles
		if (data.related) {
			loadAndDisplayRelatedArticles(data.related);
		} else {
			$('#detailRelatedList').html('<p class="text-muted text-center py-2">Tidak ada artikel terkait</p>');
			$('#detailRelatedCount').text('0');
		}
	}).fail(() => showToast('Gagal memuat artikel', 'danger'));
}

// Load and display related articles in detail modal
function loadAndDisplayRelatedArticles(relatedStr) {
	if (!relatedStr || relatedStr.trim() === '') {
		$('#detailRelatedList').html('<p class="text-muted text-center py-2">Tidak ada artikel terkait</p>');
		$('#detailRelatedCount').text('0');
		return;
	}

	const ids = relatedStr.split(',').map(id => id.trim()).filter(id => id);
	if (ids.length === 0) {
		$('#detailRelatedList').html('<p class="text-muted text-center py-2">Tidak ada artikel terkait</p>');
		$('#detailRelatedCount').text('0');
		return;
	}

	// Parse IDs and build query
	const idParam = ids.join(',');
	
	$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getByIds&ids=${idParam}`, data => {
		if (!data || !data.articles || data.articles.length === 0) {
			$('#detailRelatedList').html('<p class="text-muted text-center py-2">Tidak ada artikel terkait</p>');
			$('#detailRelatedCount').text('0');
			return;
		}

		// Build HTML for related articles list
		let html = '<ul class="list-group">';
		data.articles.forEach(article => {
			const title = escapeHtml(article.title);
			const views = article.views || 0;
			html += `
				<li class="list-group-item list-group-item-action cursor-pointer d-flex justify-content-between align-items-start" onclick="openDetailModal(${article.id})">
					<div class="flex-grow-1">
						<h6 class="mb-1 font-size-sm">${title}</h6>
						<small class="text-muted">
							<i class="bi bi-calendar"></i> ${article.date_add}
							<span class="ms-2"><i class="bi bi-eye"></i> ${views} views</span>
						</small>
					</div>
					<span class="badge bg-primary rounded-pill ms-2">&rarr;</span>
				</li>
			`;
		});
		html += '</ul>';

		$('#detailRelatedList').html(html);
		$('#detailRelatedCount').text(data.articles.length);
	}).fail(() => {
		$('#detailRelatedList').html('<p class="text-danger text-center py-2">Gagal memuat artikel terkait</p>');
		$('#detailRelatedCount').text('0');
	});
}

// Hapus fungsi showDetailModalAfterHide → kita ganti jadi langsung buka (tidak perlu hide dulu)
// Handler untuk .detail-link sudah ada di detail-link.js

function formatBytes(bytes, decimals = 2) {
	if (!bytes || bytes === 0) return '0 B';
	const k = 1024;
	const dm = decimals < 0 ? 0 : decimals;
	const sizes = ['B', 'KB', 'MB', 'GB'];
	const i = Math.floor(Math.log(bytes) / Math.log(k));
	return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}

function openCreateModalWithAI(title) {
	// Prompt akademis & teknis — langsung to the point
	const query = `Jabaran lengkap dan detail tentang "${title}". Gunakan bahasa Indonesia formal, tersusun rapi, akademis dan teknis. Hindari gaya sokratik.`;

	// URL AI terpilih (hanya yang terbaik & stabil)
	const aiLinks = [
		{ name: "Grok",     url: "https://grok.com/?q=" },
		{ name: "ChatGPT",  url: "https://chatgpt.com/?q=" },
		{ name: "Perplexity", url: "https://perplexity.ai/?q=" },
		{ name: "DeepSeek", url: "https://chat.deepseek.com/?q=" }
	];

	// Bangun prompt Markdown dengan link AI
	const promptLines = aiLinks.map(ai => 
		`[Cari "${title}" di ${ai.name}](${ai.url}${encodeURIComponent(query)}){:target="_blank"}`
	).join('\n\n---\n\n');

	const fullPrompt = promptLines + '\n';

	// Isi form & buka modal
	$('#addTitle').val(title);
	$('#addContent').val(fullPrompt).trigger('input'); // trigger biar preview langsung update
	$('#addHashtags').val('');
	
	$('#createModal').modal('show');

	// Fokus + select semua teks biar mudah dihapus/ganti
	setTimeout(() => {
		const $content = $('#addContent');
		$content.focus();
		$content[0].setSelectionRange(0, fullPrompt.length);
	}, 350);
}


function initHashtagAutocomplete(inputId) {
	const $input = $(inputId);

	if (!$input.length || !$input.is(':visible')) {
		return;
	}

	let timeout;
	let $tooltip = null;

	const showSuggestions = (q) => {
		$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getHashtagSuggestions&q=${encodeURIComponent(q)}`, data => {
			if ($tooltip) $tooltip.remove();
			if (!Array.isArray(data) || data.length === 0) return;

			$tooltip = $(`
				<div id="hashtagTooltip" class="position-absolute bg-white border rounded shadow-sm p-2" style="z-index: 1050; max-width: 300px; font-size: 0.9rem;">
					${data.map(item => `
						<div class="hashtag-suggest p-1 border-bottom cursor-pointer" data-tag="${item.hashtag}">
							<strong>#${item.hashtag}</strong>
							<small class="text-muted float-end">${item.num_article} artikel</small>
						</div>
					`).join('')}
				</div>
			`);

			// CEK OFFSET VALID
			const pos = $input.offset();
			if (!pos || pos.top === 0) {
				console.warn('Offset tidak valid, coba lagi...');
				setTimeout(() => showSuggestions(q), 50);
				return;
			}

			$tooltip.css({
				top: pos.top + $input.outerHeight() + 5,
				left: pos.left,
				minWidth: $input.outerWidth()
			});

			$('body').append($tooltip);

			$tooltip.off('click').on('click', '.hashtag-suggest', function () {
				const tag = $(this).data('tag');
				const value = $input.val();
				const lastComma = value.lastIndexOf(',');
				const newValue = lastComma !== -1 
					? value.slice(0, lastComma + 1) + ' ' + tag + ', '
					: tag + ', ';
				$input.val(newValue);
				hideTooltip();
				$input.focus();
			});
		});
	};

	const hideTooltip = () => {
		if ($tooltip) {
			$tooltip.remove();
			$tooltip = null;
		}
	};

	$input.off('input.hashtag').on('input.hashtag', function () {
		clearTimeout(timeout);
		const value = this.value;
		const lastComma = value.lastIndexOf(',');
		let q = lastComma !== -1 ? value.slice(lastComma + 1).trim() : value.trim();

		if (q.length < 1) {
			hideTooltip();
			return;
		}
		timeout = setTimeout(() => showSuggestions(q), 300);
	});

	// HILANGKAN SAAT KLIK LUAR
	$(document).off('click.hashtagTooltip').on('click.hashtagTooltip', function (e) {
		if (!$(e.target).closest(inputId).length && !$(e.target).closest('#hashtagTooltip').length) {
			hideTooltip();
		}
	});

	// HILANGKAN SAAT MODAL DITUTUP
	$(document).off('hidden.bs.modal.hashtag').on('hidden.bs.modal.hashtag', '#editModal, #createModal', hideTooltip);
}

async function renderMarkdownWithRelated(html, currentArticleId) {
	// GANTI: JANGAN PAKAI $$ → PAKAI REGEX YANG BENAR!
	//const relatedRegex = /\[artikel-terkait:text:([^\]]+)\]/g;
	// BARU: SUPPORT word1|word2|word3
	const relatedRegex = /\[artikel-terkait:text:([^|\]]+(?:\|[^|\]]+)*)\]/g;
	
	let placeholders = [];
	let index = 0;

	html = html.replace(relatedRegex, (match, query) => {
		const placeholder = `__RELATED_${index}__`;
		placeholders.push({ placeholder, query: query.trim() });
		index++;
		return placeholder;
	});

	// GANTI SEMUA PLACEHOLDER
	for (const item of placeholders) {
		const block = await buildRelatedBlock(item.query, currentArticleId);
		html = html.replace(item.placeholder, block);
	}

	return html;
}

function buildRelatedBlock(query, currentArticleId) {
	return new Promise(resolve => {
		// PECAH KATA KUNCI
		const keywords = query.split('|').map(k => k.trim()).filter(k => k);
		if (keywords.length === 0) {
			resolve(`<p class="text-muted"><em>Query kosong</em></p>`);
			return;
		}

		// KIRIM SEMUA KATA KE API (action=getRelatedArticles)
		const url = `${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getRelatedArticles&limit=5&keywords=${encodeURIComponent(keywords.join('|'))}`;
		$.get(url, articles => {
			if (!articles || articles.length === 0) {
				resolve(`<p class="text-muted"><em>Tidak ada artikel terkait: "${escapeHtml(query)}"</em></p>`);
				return;
			}

			const list = articles
				.filter(a => a.id != currentArticleId)
				.map(a => `
					<li>
						<a href="#" class="text-decoration-none detail-link" data-id="${a.id}">
							${escapeHtml(a.title)}
						</a>
					</li>
				`).join('');

			const keywords = query.split('|').map(k => k.trim()).filter(k => k);
			const displayKeywords = keywords.map(k => `'${escapeHtml(k)}'`).join(', ');
			const block = `
				<div class="alert alert-light border-start border-primary border-3 mt-3 mb-3">
					<strong>ARTIKEL TERKAIT :</strong><br><em>${displayKeywords}</em>
					<ul class="mt-2 mb-0 ps-3">
						${list || '<li class="text-muted">Tidak ada artikel terkait</li>'}
					</ul>
				</div>
			`;
			resolve(block);
		}).fail(() => {
			resolve(`<p class="text-danger">Gagal memuat: "${escapeHtml(query)}"</p>`);
		});
	});
}


// PASTIKAN SEMUA MODAL TIDAK BISA DITUTUP OTOMATIS
$(document).ready(function () {
	// Hapus event default Bootstrap yang menutup modal saat klik backdrop / ESC
	$('.modal').each(function () {
		this.addEventListener('click', function (e) {
			if (e.target === this) {
				e.stopPropagation(); // cegah klik backdrop menutup modal
			}
		});
	});

	// Alternatif: pakai Bootstrap API langsung (lebih bersih)
	['#detailModal', '#editModal', '#createModal'].forEach(selector => {
		const modalEl = document.querySelector(selector);
		if (modalEl) {
			const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
			modal._config.backdrop = 'static';
			modal._config.keyboard = false;
		}
	});
});


// === Tombol "Kembali" di modal detail - navigasi seperti browser history ===
$(document).on('click', '#backFromDetailBtn', function () {
	// Hapus artikel saat ini dari stack
	detailModalStack.pop();

	// Jika masih ada artikel sebelumnya di history
	if (detailModalStack.length > 0) {
		const prevId = detailModalStack[detailModalStack.length - 1];
		
		// Load artikel sebelumnya tanpa menutup modal
		$('#detailTitle').html('<span class="loading-spinner loading-spinner-sm"></span>');
		$('#detailContent').html('<div class="text-center py-4"><span class="loading-spinner"></span> <span class="ms-2">Memuat artikel sebelumnya...</span></div>');
		
		$.get(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=detail&id=${prevId}`, data => {
			if (data.error) {
				showToast(data.error, 'danger');
				// Jika error, tutup modal
				const modalEl = document.getElementById('detailModal');
				const modal = bootstrap.Modal.getInstance(modalEl);
				if (modal) modal.hide();
				detailModalStack = [];
				return;
			}

			$('#detailTitle').text(data.title);
			$('#detailHashtags').text(data.hashtags || '-');
			$('#detailDateAdd').text(data.date_add);
			$('#detailDateUpdate').text(data.date_update || data.date_add);
			$('#detailByteSize').text(formatBytes(data.byte_size || 0));
			$('#editFromDetailBtn').attr('data-id', prevId);

			let processed = marked.parse(data.content || '', { breaks: true, gfm: true, sanitize: false });
			if (window.renderDetailMarkdown) processed = window.renderDetailMarkdown(data.content);

			renderMarkdownWithRelated(processed, prevId).then(finalHtml => {
				$('#detailContent').html(finalHtml);
				if (window.upgradeImageLinks) window.upgradeImageLinks(document.getElementById('detailContent'));

				// Scroll ke atas
				const $modalBody = $('#detailModal .modal-body');
				if ($modalBody.length) {
					$modalBody.scrollTop(0);
				}
				$('#detailModal').scrollTop(0);
				
				// Update tombol kembali
				updateBackButton();

				// Render KaTeX
				if (typeof window.renderKaTeX === 'function') {
					window.renderKaTeX(document.getElementById('detailContent'));
				}
			});
		}).fail(() => {
			showToast('Gagal memuat artikel sebelumnya', 'danger');
			// Jika fail, tutup modal
			const modalEl = document.getElementById('detailModal');
			const modal = bootstrap.Modal.getInstance(modalEl);
			if (modal) modal.hide();
			detailModalStack = [];
		});
	} else {
		// Tidak ada history, tutup modal
		const modalEl = document.getElementById('detailModal');
		const modal = bootstrap.Modal.getInstance(modalEl);
		if (modal) modal.hide();
		detailModalStack = [];
	}
});

// Reset stack ketika modal detail ditutup (dengan tombol Tutup atau X)
$('#detailModal').on('hidden.bs.modal', function () {
	detailModalStack = [];
	updateBackButton();
});

// Update tombol kembali ketika modal muncul
$('#detailModal').on('shown.bs.modal', function () {
	updateBackButton();
});

// Pastikan semua AI links terbuka di tab baru
// Mencakup link ke Grok, ChatGPT, dan Perplexity yang dihasilkan oleh openCreateModalWithAI
$(document).on('click', 'a[href*="grok.com"], a[href*="chatgpt.com"], a[href*="perplexity.ai"], a[href*="deepseek.com"]', function (e) {
	e.preventDefault();
	try {
		window.open(this.href, '_blank', 'noopener');
	} catch (err) {
		// fallback jika window.open diblokir
		this.setAttribute('target', '_blank');
		this.setAttribute('rel', 'noopener noreferrer');
		location.href = this.href;
	}
});
