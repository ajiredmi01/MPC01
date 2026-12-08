// public/assets/js/markdown-editor.js
$(document).ready(function () {
	// PASTIKAN marked TIDAK PERNAH ESCAPE LAGI — SELAMANYA!
	marked.setOptions({
	    breaks: true,
	    gfm: true,
	    sanitize: false,
	    smartLists: true,
	    smartypants: true
	});

	// === CUSTOM RENDERER: Tambah span class="line" di setiap baris ===
	const renderer = new marked.Renderer();

	const wrapInLine = (text) => text ? `<span class="line">${text}</span>` : '';

	renderer.paragraph = (text) => `<p>${wrapInLine(text)}</p>\n`;
	renderer.heading = (text, level) => `<h${level}>${wrapInLine(text)}</h${level}>\n`;
	renderer.listitem = (text) => `<li>${wrapInLine(text)}</li>\n`;
	renderer.blockquote = (quote) => `<blockquote>${wrapInLine(quote)}</blockquote>\n`;
	renderer.code = (code, language) => `<pre><code class="language-${language || 'text'}">${code.split('\n').map(line => wrapInLine(line || '&nbsp;')).join('')}</code></pre>\n`;
	renderer.codespan = (text) => `<code>${text}</code>`;
	renderer.image = (href, title, text) => `<div class="line"><img src="${href}" alt="${text}" title="${title || ''}" style="max-width:100%;"></div>\n`;
	renderer.hr = () => '<hr class="line">\n';
	renderer.table = (header, body) => `<table class="table table-bordered"><thead>${header}</thead><tbody>${body}</tbody></table>\n`;
	renderer.tablerow = (content) => `<tr>${content}</tr>\n`;
	renderer.tablecell = (content) => `<td>${wrapInLine(content)}</td>`;

	// === RESIZE & COMPRESS GAMBAR ===
	function processImage(file, callback) {
		const MAX_WIDTH = 1000;
		const MAX_SIZE_MB = 1;
		const MAX_SIZE_BYTES = MAX_SIZE_MB * 1024 * 1024;
		const reader = new FileReader();
		reader.onload = function (e) {
			const img = new Image();
			img.onload = function () {
				let width = img.width, height = img.height;
				if (width > MAX_WIDTH) {
					const ratio = MAX_WIDTH / width;
					width = MAX_WIDTH; height = height * ratio;
				}
				const canvas = document.createElement('canvas');
				canvas.width = width; canvas.height = height;
				const ctx = canvas.getContext('2d');
				ctx.drawImage(img, 0, 0, width, height);
				let quality = 0.92;
				let dataUrl = canvas.toDataURL('image/jpeg', quality);
				while (dataUrl.length * 0.75 > MAX_SIZE_BYTES && quality > 0.5) {
					quality -= 0.05;
					dataUrl = canvas.toDataURL('image/jpeg', quality);
				}
				fetch(dataUrl).then(r => r.blob()).then(blob => {
					callback(new File([blob], file.name, { type: 'image/jpeg' }), dataUrl);
				});
			};
			img.src = e.target.result;
		};
		reader.readAsDataURL(file);
	}

	window.initMarkdownSplit = function (textareaId, previewId) {
		const $textarea = $(textareaId);
		const $preview = $(previewId);

		// GANTI BAGIAN renderFullPreview() JADI INI:
		function renderFullPreview() {
			const content = $textarea.val() || '';
			if (!content.trim()) {
				$preview.html('<em class="text-muted">Preview kosong</em>');
				return;
			}

			let html = '';
			if (typeof window.renderDetailMarkdown === 'function') {
				html = window.renderDetailMarkdown(content);
			} else {
				// PAKAI marked.parse LANGSUNG TANPA markedOptions!
				html = marked.parse(content, {
					renderer: renderer,
					breaks: true,
					gfm: true,
					sanitize: false,      // INI WAJIB!
					smartLists: true,
					smartypants: true
				});
				
			}

			$preview.html(html);

			// RENDER KATEX SETELAH PREVIEW TAMPIL
			setTimeout(() => {
				if (typeof window.renderKaTeX === 'function') {
					window.renderKaTeX($preview[0]);
				}
			}, 100);

			scrollPreviewToCaret();
		}

		// Normalisasi teks untuk pencocokan source vs preview
		function normalizeHeading(s) {
			return (s || '').toLowerCase().replace(/[^a-z0-9]+/g, '');
		}

		// Peta blok preview -> baris source (alignment berurutan).
		// Baris pertama teks tiap blok preview dicocokkan ke baris source;
		// aman utk paragraf multi-baris, list, tabel, dan wiki-link [[*...]].
		let lineMap = null;
		let lineMapHtml = null;

		function buildLineMap() {
			// Buang id wiki-link "[[Nama::ID]]" → "Nama" — id tidak ikut ter-render
			// di preview, kalau tidak dibuang baris ini tidak akan pernah cocok.
			const stripWikiId = l => l.replace(/\[\[([^\]]*?)(?:::[^\]]*)?\]\]/g, '$1');
			const normLines = ($textarea.val() || '').split('\n').map(l => normalizeHeading(stripWikiId(l)));
			const map = [];
			let cursor = 0;
			$preview.children().each(function () {
				const el = this;
				const first = normalizeHeading((el.textContent || '').trim().split('\n')[0].slice(0, 60));
				let start = -1;
				if (first) {
					for (let l = cursor; l < normLines.length; l++) {
						const nl = normLines[l];
						if (!nl) continue;
						// Arah kedua harus prefix (posisi 0) — substring di tengah
						// bikin blok "teks penutup." salah cocok ke baris "## PENUTUP"
						if (nl.indexOf(first) !== -1 || (nl.length > 2 && first.indexOf(nl) === 0)) {
							start = l;
							break;
						}
					}
				}
				if (start === -1) start = cursor;
				map.push({ start: start, el: el });
				cursor = start;
			});
			return map;
		}

		function getLineMap() {
			const html = $preview.html();
			if (!lineMap || lineMapHtml !== html) {
				lineMap = buildLineMap();
				lineMapHtml = html;
			}
			return lineMap;
		}

		// Geser preview sehingga atas elemen target = atas panel preview
		function scrollToBlock(el) {
			const pv = $preview[0];
			const delta = el.getBoundingClientRect().top - pv.getBoundingClientRect().top;
			scrolling = true;
			pv.scrollTop += delta;
			setTimeout(() => { scrolling = false; }, 50);
		}

		// Blok yang memuat baris `line` tampil di paling atas preview
		function scrollPreviewToLine(line) {
			const map = getLineMap();
			if (!map.length) return;
			let target = map[0];
			for (let i = 0; i < map.length; i++) {
				if (map[i].start <= line) target = map[i];
				else break;
			}
			scrollToBlock(target.el);
		}

		// Sinkron dari kursor ketik (klik/panah)
		function scrollPreviewToCaret() {
			const line = ($textarea.val().substring(0, $textarea[0].selectionStart)).split('\n').length - 1;
			scrollPreviewToLine(line);
		}

		// Sinkron dari POINTER mouse di atas editor: blok yang berada di bawah
		// pointer ditampilkan di paling atas preview
		let lastPointerSync = 0;
		function syncPreviewToPointer(e) {
			const now = Date.now();
			if (now - lastPointerSync < 100) return;
			lastPointerSync = now;

			const ta = $textarea[0];
			const cs = window.getComputedStyle(ta);
			let lh = parseFloat(cs.lineHeight);
			if (isNaN(lh)) lh = (parseFloat(cs.fontSize) || 16) * 1.5;
			const pad = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.borderTopWidth) || 0);
			const rect = ta.getBoundingClientRect();
			const y = e.clientY - rect.top + ta.scrollTop - pad;
			const line = Math.max(0, Math.floor(y / lh));
			scrollPreviewToLine(line);
		}

		let timer;
		function updatePreview() {
			clearTimeout(timer);
			timer = setTimeout(renderFullPreview, 100);
		}

		$textarea.off('.markdown').on('input.markdown keyup.markdown click.markdown focus.markdown', updatePreview);

		// Gerakan kursor (klik/panah) langsung sinkron tanpa render ulang
		$textarea.off('keyup.caret click.caret').on('keyup.caret click.caret', scrollPreviewToCaret);

		// POINTER mouse di atas editor → preview mengikuti
		$textarea.off('mousemove.pointer').on('mousemove.pointer', syncPreviewToPointer);

		// Scroll sync dua arah
		let scrolling = false;
		$textarea.off('scroll.sync').on('scroll.sync', function () {
			if (scrolling) return;
			scrolling = true;
			const ratio = this.scrollTop / (this.scrollHeight - this.clientHeight);
			$preview[0].scrollTop = ratio * ($preview[0].scrollHeight - $preview[0].clientHeight);
			setTimeout(() => scrolling = false, 10);
		});

		$preview.off('scroll.sync').on('scroll.sync', function () {
			if (scrolling) return;
			scrolling = true;
			const ratio = this.scrollTop / (this.scrollHeight - this.clientHeight);
			$textarea[0].scrollTop = ratio * ($textarea[0].scrollHeight - $textarea[0].clientHeight);
			setTimeout(() => scrolling = false, 10);
		});

		renderFullPreview();
	};

	// === PASTE GAMBAR ===
	$(document).on('paste', '#addContent, #editContent', function (e) {
		const textarea = this;
		const items = e.originalEvent.clipboardData?.items;
		if (!items) return;
		let file = null;
		for (let i = 0; i < items.length; i++) {
			if (items[i].type.indexOf('image') !== -1) {
				file = items[i].getAsFile();
				break;
			}
		}
		if (!file) return;

		const title = (textarea.id === 'addContent' ? $('#addTitle') : $('#editTitle')).val().trim() || 'gambar';
		processImage(file, function (processedFile, base64Data) {
			$.post(`${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=uploadImage`, {
				image: base64Data,
				title: title
			}).done(res => {
				if (res.error) return alert('Upload gagal: ' + res.error);
				const alt = prompt('Alt text:', 'gambar') || 'gambar';
				const md = `\n![${alt}](${res.url})\n`;
				const pos = textarea.selectionStart;
				textarea.value = textarea.value.substring(0, pos) + md + textarea.value.substring(pos);
				$(textarea).trigger('input.markdown');
			}).fail(() => alert('Gagal upload'));
		});
		e.preventDefault();
	});

	// Init modal
	$(document).on('shown.bs.modal', '#createModal, #editModal', function () {
		const textareaId = this.id === 'createModal' ? '#addContent' : '#editContent';
		const previewId = this.id === 'createModal' ? '#addContent-preview' : '#editContent-preview';
		setTimeout(() => window.initMarkdownSplit(textareaId, previewId), 150);
	});
});

