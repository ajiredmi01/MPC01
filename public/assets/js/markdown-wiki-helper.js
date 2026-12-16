// public/assets/js/markdown-wiki-helper.js
/**
 * WIKI LINK AUTOCOMPLETE V8.0 — IN-PANEL SUGGESTION (NO OVERLAY!)
 * FITUR: [[judul]] → tampil di panel preview-link → tidak nutup textarea!
 */
(function () {
	const TEXTAREA_IDS = ['#addContent', '#editContent'];
	const PREVIEW_ID = (id) => id.replace('Content', 'Content-preview');
	const PREVIEW_LINK_ID = (id) => id.replace('Content', 'Content-preview-link');

	let currentTextarea = null;
	let $preview = null;
	let $previewLink = null;
	let lastQuery = '';

	// === FIX: URL API DENGAN .htaccess REWRITE ===
	function getWikiApiUrl() {
		const token = window.API_TOKEN;
		const apiUrl = document.documentElement.dataset.apiarticlesUrl;
		return `${apiUrl}articles.php?token=${token}&`;
	}

	function isCursorInsideWiki(textarea) {
		const start = textarea.selectionStart;
		const value = textarea.value;
		const before = value.substring(0, start);
		const after = value.substring(start);

		const openMatch = before.match(/\[\[([^\]]*)$/);
		const closeMatch = after.match(/^([^\]]*)\]\]/);

		if (openMatch) {
			const inside = openMatch[1];
			const fullAfter = closeMatch ? closeMatch[1] : '';
			
			// Extract query: only the part before :: (title part)
			const queryWithId = inside.trim();
			const query = queryWithId.split('::')[0].trim();
			
			const isClosed = closeMatch && !fullAfter.includes('::') && !fullAfter.includes('*');

			return {
				inside: true,
				query: query,
				full: inside + fullAfter,
				isClosed: isClosed,
				openPos: before.length - inside.length - 2
			};
		}
		return { inside: false };
	}

	function showSuggestionsInPanel(query_) {
		if (!$previewLink?.length) return;

		// Remove leading * and extract only the title part (before ::)
		let query = query_.replace(/^\*+/, '').trim();
		query = query.split('::')[0].trim();

		if (query === '') {
			$previewLink.removeClass('hidden-initial').html(`
				<div class="p-3 text-center">
					<small class="text-primary d-block mb-2">Ketik judul di dalam [[ ]]</small>
					<small class="text-success">Klik → otomatis jadi link</small>
				</div>
			`).show();
			return;
		}

		if (query.length < 2) {
			$previewLink.removeClass('hidden-initial').html(`<div class="text-muted small p-3">Ketik minimal 2 huruf...</div>`).show();
			return;
		}

		const apiUrl = getWikiApiUrl();
		const url = `${apiUrl}action=getAll&limit=300&inpanel=1&search=${encodeURIComponent(query)}`;
		console.log('WIKI IN-PANEL URL:', url);

		$previewLink.removeClass('hidden-initial').html(`
			<div class="p-3 text-center">
				<div class="spinner-border spinner-border-sm text-primary"></div>
				<em class="ms-2">Mencari: "${query}"...</em>
			</div>
		`).show();

		$.get(url)
			.done(res => {
				console.log('WIKI IN-PANEL RES:', res);
				// showToast(`${url}`,'info');
				if (!res || res.error || !res.data || res.data.length === 0) {
					$previewLink.removeClass('hidden-initial').html(`
						<div class="p-3 text-center">
							<div class="text-danger mb-2">Tidak ditemukan: "${query}"</div>
							<button class="btn btn-sm btn-success w-100 create-wiki-btn">
								<i class="bi bi-plus"></i> Buat: <strong>*${query}</strong>
							</button>
						</div>
					`);
					bindPanelEvents();
					return;
				}

				let html = `<div class="p-2 border-bottom bg-light" id="preview-wiki-suggest"><strong>"${query}"</strong><br><strong>${res.data.length} ditemukan</strong></div>`;
				res.data.forEach(art => {
					const isExact = art.title.toLowerCase() === query.toLowerCase();
					const id_token = art.token ? art.token : art.id;
					let prevContent = getPreviewText(art.content);
					html += `
						<div class="wiki-suggest p-2 border-bottom cursor-pointer hover-bg ${isExact ? 'bg-success text-white' : ''}"
							 data-id="${id_token}" data-title="${art.title}">
							<div class="dd-flex justify-content-between">
								<strong>${art.title}</strong>
								<small>ID: ${art.id}</small>
								<small>${prevContent}</small>
								<small>Token: ${art.token}</small>
							</div>
							<small class="text-muted">Klik [[${art.title}::${id_token}]]</small>
						</div>
					`;
				});

				$previewLink.removeClass('hidden-initial').html(html);
				bindPanelEvents();
			})
			.fail(xhr => {
				console.error('WIKI AJAX FAILED:', xhr.status, xhr.responseText);
				$previewLink.removeClass('hidden-initial').html(`
					<div class="p-3 text-center text-danger">
						Gagal memuat! (Status: ${xhr.status})
					</div>
				`);
			});
	}

	function bindPanelEvents() {
		$previewLink.off('click', '.wiki-suggest').on('click', '.wiki-suggest', function () {
			const title = $(this).data('title');
			const id = $(this).data('id');
			insertWikiLink(title, id); // PASS token
		});

		$previewLink.off('click', '.create-wiki-btn').on('click', '.create-wiki-btn', () => {
			const query = lastQuery;
			// Tombol hijau "+ Buat: *Judul" → BUKA MODAL TAMBAH ARTIKEL BARU
			// dengan judul terisi dari referensi wiki (bukan hanya menyisipkan [[*Judul]]).
			const $form = $('#createForm');
			if ($form.length && $('#createModal').length) {
				if ($('#createModal').hasClass('show')) {
					// Sudah di modal create: cukup isi judul + fokus ke konten
					$('#addTitle').val(query);
					$('#addContent').focus();
				} else {
					$form[0].reset();
					$('#addTitle').val(query);
					if ($('#editModal').hasClass('show')) {
						$('#editModal').modal('hide'); // tutup modal edit agar modal tidak bertumpuk
					}
					$('#createModal').modal('show');
					setTimeout(() => $('#addContent').focus(), 300);
				}
			} else {
				// Fallback: modal create tidak ada di halaman ini → perilaku lama
				insertWikiLink(query, null, true);
			}
		});
	}

	function insertWikiLink(title, id = null, createNew = false, token = null) {
		if (!currentTextarea) return;
		const textarea = currentTextarea[0];
		const { openPos } = isCursorInsideWiki(textarea);
		if (openPos === undefined) return;

		const value = textarea.value;
		const before = value.substring(0, openPos);
		const after = value.substring(textarea.selectionStart);

		let newLink;
		if (createNew || id === null) {
			newLink = `[[*${title}]]`;
		} else {
			// GUNAKAN token JIKA ADA, else id
			const useValue = token ? token : id;
			newLink = `[[${title}::${useValue}]]`;
		}

		const newValue = before + newLink + after.replace(/^[^\]]*?\]\]/, '');

		currentTextarea.val(newValue);
		const cursorPos = before.length + newLink.length;
		textarea.setSelectionRange(cursorPos, cursorPos);
		currentTextarea.focus();
		currentTextarea.trigger('input');

		restorePreview();
	}

	function switchToLinkPreview() {
		if ($preview?.length) {
			$preview.removeClass('d-md-block').addClass('d-none').hide();  // Hapus d-md-block agar bisa hide
		}
		if ($previewLink?.length) {
			$previewLink.removeClass('hidden-initial d-none').addClass('d-md-block').show();
		}
	}

	function restorePreview() {
		if ($preview?.length) {
			$preview.removeClass('d-none').addClass('d-md-block').show();  // Kembalikan d-md-block
		}
		if ($previewLink?.length) {
			$previewLink.removeClass('d-md-block').addClass('hidden-initial d-none').hide();
		}

		if (currentTextarea?.length && window.initMarkdownSplit) {
			const id = currentTextarea.attr('id');
			if (id) {
				setTimeout(() => window.initMarkdownSplit(`#${id}`, `#${PREVIEW_ID(id)}`), 100);
			}
		}
	}

	$(document).on('input keyup', TEXTAREA_IDS.join(', '), function () {
		const $textarea = $(this);
		currentTextarea = $textarea;
		const id = $textarea.attr('id');
		$preview = $(`#${PREVIEW_ID(id)}`);
		$previewLink = $(`#${PREVIEW_LINK_ID(id)}`);

		const result = isCursorInsideWiki(this);

		if (result.inside) {
			switchToLinkPreview();
			if (lastQuery !== result.query) {
				lastQuery = result.query;
				showSuggestionsInPanel(result.query);
			}
		} else {
			restorePreview();
		}
	});

	// Klik di luar panel → tetap aktif (karena sudah di dalam modal)
	$(document).on('click', function (e) {
		if (!$(e.target).closest('.wiki-suggest, .create-wiki-btn, textarea').length) {
			// Tidak restore otomatis → biarkan user lihat hasil
		}
	});

	$(document).on('keydown', TEXTAREA_IDS.join(', '), function (e) {
		if (e.key === 'Escape') {
			restorePreview();
		}
	});

	$(document).on('shown.bs.modal', '#editModal, #createModal', () => {
		setTimeout(() => TEXTAREA_IDS.forEach(id => $(id).trigger('input')), 200);
	});

	$(document).ready(() => {
		console.log('WIKI HELPER V8.0 LOADED — IN-PANEL SUGGESTION (NO OVERLAY!)');
		TEXTAREA_IDS.forEach(id => $(id).trigger('input'));

		// TAMBAHKAN DI AKHIR FILE (sebelum });)

		function renderRelatedArticles(content) {
			const pattern = /\[artikel-terkait:text:([^\]]+)\]/g;
			return content.replace(pattern, (match, query) => {
				query = query.trim();
				if (!query) return '';

				// CARI ARTIKEL RELEVAN
				let results = [];
				$.ajax({
				url: `${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=getAll&limit=10&search=${encodeURIComponent(query)}`,
					async: false,
					success: res => {
						if (res.data && res.data.length > 0) {
							results = res.data.map(art => ({
								id: art.id,
								title: art.title
							}));
						}
					}
				});

				if (results.length === 0) return '';

				let list = results.map(art => 
					`- [[${art.title}::${art.id}]]`
				).join('\n');

				return `**ARTIKEL TERKAIT**\n${list}`;
			});
		}

	});
})();