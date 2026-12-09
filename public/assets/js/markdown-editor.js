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
						if (!normLines[l]) continue;
						// Gabungkan hingga 3 baris source dari l — paragraf bisa melipat
						// beberapa baris. Blok lanjutan ("Baris lanjutan...") tidak lagi
						// salah cocok ke baris awal paragraf sebelumnya.
						let cum = '';
						for (let k = l; k < Math.min(l + 3, normLines.length); k++) cum += normLines[k];
						if (cum.indexOf(first) === 0 || (first.length > cum.length && first.indexOf(cum) === 0)) {
							start = l;
							break;
						}
					}
				}
				if (start === -1) start = cursor;
				map.push({ start: start, end: start, el: el });
				cursor = start;
			});

			// Baris akhir tiap blok: sebelum blok berikutnya, buang baris kosong ekor
			for (let i = 0; i < map.length; i++) {
				let end = (i + 1 < map.length ? map[i + 1].start - 1 : normLines.length - 1);
				while (end > map[i].start && !normLines[end]) end--;
				map[i].end = Math.max(end, map[i].start);
			}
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

		// Cari teks (ternormalisasi) di dalam preview; kembalikan blok yang
		// memuat teks itu beserta fraksi posisi teks di dalam blok (0..1),
		// atau null bila tidak ketemu atau tidak ada layout.
		// Fraksi dipakai (bukan rect per karakter) karena preview bisa me-wrap
		// berbeda dari editor — fraksi teks tetap proporsional di kedua sisi.
		function locateTextInPreview(norm) {
			if (!norm) return null;
			const children = $preview.children();
			for (let b = 0; b < children.length; b++) {
				const el = children[b];
				const rawText = el.textContent || '';
				const blockNorm = normalizeHeading(rawText);
				if (!blockNorm) continue;
				const idx = blockNorm.indexOf(norm);
				if (idx === -1) continue;
				// posisi teks mentah (termasuk spasi/tanda baca) tempat kecocokan
				// ke-idx berada — posisi visual proporsional terhadap teks mentah
				let rawPos = -1, count = 0;
				for (let i = 0; i < rawText.length; i++) {
					const c = rawText[i].toLowerCase();
					if (/[a-z0-9]/.test(c)) {
						if (count === idx) { rawPos = i; break; }
						count++;
					}
				}
				if (rawPos === -1) continue;
				const rect = el.getBoundingClientRect();
				if (rect && (rect.height || rect.width)) return { rect: rect, frac: rawPos / rawText.length };
			}
			return null;
		}

		// Baris `line` (di dalam blok) tampil di paling atas preview.
		// UTAMA: peta blok (alignment teks berurutan) -> posisi proporsional
		// di dalam blok; CADANGAN: teks baris source dicari langsung di preview
		// (bila peta tidak tersedia) — pencarian teks buta-urutan bisa cocok
		// ke blok lain yang mengutip frasa yang sama.
		// fracInLine: posisi baris VISUAL di dalam baris source yang ter-wrap
		// (0 = awal baris, 0.5 = tengah, dst) untuk presisi soft-wrap.
		function scrollPreviewToLine(line, fracInLine) {
			const pv = $preview[0];
			const srcLines = ($textarea.val() || '').split('\n');
			const fracIn = Math.min(0.99, Math.max(0, fracInLine || 0));

			const map = getLineMap();
			if (map.length) {
				let target = map[0];
				for (let i = 0; i < map.length; i++) {
					if (map[i].start <= line) target = map[i];
					else break;
				}
				const rect = target.el.getBoundingClientRect();
				if (rect) {
					const span = target.end - target.start + 1;
					const frac = Math.min(0.99, Math.max(0, (line - target.start + fracIn) / span));
					const top = rect.top - pv.getBoundingClientRect().top + pv.scrollTop + frac * (rect.height || 0);
					window.__debugLastScroll = { path: 'map', line: line, start: target.start, end: target.end, frac: frac, top: top };
					scrolling = true;
					pv.scrollTop = Math.max(0, top);
					setTimeout(() => { scrolling = false; }, 50);
					return;
				}
			}

			if (line >= 0 && line < srcLines.length) {
				const raw = srcLines[line].replace(/\[\[([^\]]*?)(?:::[^\]]*)?\]\]/g, '$1');
				const normFull = normalizeHeading(raw);
				const candidates = [];
				const from = Math.floor(fracIn * raw.length);
				if (from > 0 && normFull) {
					const normPart = normalizeHeading(raw.slice(from));
					if (normPart.length >= 8) candidates.push(normPart);
				}
				if (normFull) candidates.push(normFull);
				for (let c = 0; c < candidates.length; c++) {
					const hit = locateTextInPreview(candidates[c]);
					if (hit) {
						const top = hit.rect.top - pv.getBoundingClientRect().top + pv.scrollTop + hit.frac * hit.rect.height;
						window.__debugLastScroll = { path: 'text', line: line, frac: hit.frac, top: top };
						scrolling = true;
						pv.scrollTop = Math.max(0, top);
						setTimeout(() => { scrolling = false; }, 50);
						return;
					}
				}
			}
		}

		// Sinkron dari kursor ketik (klik/panah)
		function scrollPreviewToCaret() {
			const line = ($textarea.val().substring(0, $textarea[0].selectionStart)).split('\n').length - 1;
			scrollPreviewToLine(line);
		}

		// TEKS TER-SELECT: baris PERTAMA seleksi tampil di paling atas preview.
		// Disebut pada select/mouseup/keyup — berlaku juga utk seleksi drag,
		// double-click kata, dan seleksi keyboard (Shift+panah).
		function scrollPreviewToSelection() {
			const ta = $textarea[0];
			if (ta.selectionStart === ta.selectionEnd) return;
			const line = ($textarea.val().substring(0, ta.selectionStart)).split('\n').length - 1;
			scrollPreviewToLine(line);
		}

		// Peta baris VISUAL textarea -> baris source.
		// Textarea soft-wrap: satu baris source panjang bisa menjadi beberapa
		// baris visual, jadi Y pointer tidak bisa dibagi line-height langsung
		// (meleset kumulatif). Ukur pakai mirror tersembunyi ber-style sama.
		let visualMap = null;
		let visualMapText = null;

		function getVisualMap() {
			const text = $textarea.val() || '';
			if (visualMap && visualMapText === text) return visualMap;

			const ta = $textarea[0];
			const cs = window.getComputedStyle(ta);
			const lh = parseFloat(cs.lineHeight);
			if (isNaN(lh) || lh <= 0) return null;
			const width = ta.clientWidth - (parseFloat(cs.paddingLeft) || 0) - (parseFloat(cs.paddingRight) || 0)
				- (parseFloat(cs.borderLeftWidth) || 0) - (parseFloat(cs.borderRightWidth) || 0);
			if (!isFinite(width) || width <= 0) return null;

			const mirror = document.createElement('div');
			mirror.style.cssText = 'position:absolute;top:-9999px;left:-9999px;visibility:hidden;white-space:pre-wrap;overflow-wrap:break-word;';
			mirror.style.font = cs.font;
			mirror.style.fontSize = cs.fontSize;
			mirror.style.fontFamily = cs.fontFamily;
			mirror.style.lineHeight = cs.lineHeight;
			mirror.style.letterSpacing = cs.letterSpacing;
			mirror.style.width = width + 'px';

			const srcLines = text.split('\n');
			const spans = [];
			for (let i = 0; i < srcLines.length; i++) {
				const s = document.createElement('span');
				s.textContent = srcLines[i] === '' ? ' ' : srcLines[i];
				mirror.appendChild(s);
				spans.push(s);
				if (i < srcLines.length - 1) mirror.appendChild(document.createTextNode('\n'));
			}
			document.body.appendChild(mirror);

			const starts = spans.map(s => Math.round(s.offsetTop / lh));
			document.body.removeChild(mirror);

			// Tanpa layout (mis. lingkungan uji) -> tidak ada peta, pakai fallback
			if (starts.length > 1 && starts.every(v => v === 0)) return null;

			const map = [];
			for (let i = 0; i < starts.length; i++) {
				const next = i + 1 < starts.length ? starts[i + 1] : starts[i] + 1;
				const rows = Math.max(next, starts[i] + 1) - starts[i];
				for (let r = starts[i]; r < Math.max(next, starts[i] + 1); r++) {
					map.push({ line: i, frac: rows > 1 ? (r - starts[i]) / rows : 0 });
				}
			}
			visualMap = map;
			visualMapText = text;
			return map;
		}

		// Sinkron dari POINTER mouse di atas editor: baris yang berada di bawah
		// pointer tampil di paling atas preview
		let lastPointerSync = 0;
		function syncPreviewToPointer(e) {
			// DIMATIKAN sementara (pengujian jalur keyboard/panah saja) —
			// aktifkan kembali kapan saja dari Console: window.__SYNC_POINTER = true
			if (window.__SYNC_POINTER !== true) return;
			const ta = $textarea[0];
			// Ada teks ter-select → preview mengikuti seleksi, bukan pointer
			if (ta.selectionStart !== ta.selectionEnd) return;

			const now = Date.now();
			if (now - lastPointerSync < 100) return;
			lastPointerSync = now;

			const cs = window.getComputedStyle(ta);
			let lh = parseFloat(cs.lineHeight);
			if (isNaN(lh)) lh = (parseFloat(cs.fontSize) || 16) * 1.5;
			const pad = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.borderTopWidth) || 0);
			const rect = ta.getBoundingClientRect();
			const y = e.clientY - rect.top + ta.scrollTop - pad;
			const visualRow = Math.max(0, Math.floor(y / lh));

			const vmap = getVisualMap();
			let line = visualRow, fracInLine = 0;
			if (vmap && vmap.length) {
				const m = vmap[Math.min(visualRow, vmap.length - 1)];
				line = m.line;
				fracInLine = m.frac;
			}
			window.__debugLastPointer = { visualRow: visualRow, lh: lh, y: y, vmapLen: vmap ? vmap.length : 0, line: line, fracInLine: fracInLine };
			scrollPreviewToLine(line, fracInLine);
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

		// Teks ter-select → baris pertama seleksi di paling atas preview
		$textarea.off('select.sel mouseup.sel').on('select.sel mouseup.sel', scrollPreviewToSelection);

		// Lebar berubah (resize/layar) → peta baris visual tidak valid lagi
		$(window).off('resize.vmap').on('resize.vmap', function () { visualMap = null; });

		// Hook diagnosa: inspeksi peta baris visual dari halaman diagnosa
		window.__debugVisualMap = function (row) {
			const m = getVisualMap();
			return m ? { len: m.length, at: m[Math.min(row, m.length - 1)] } : null;
		};

		// Hook diagnosa: peta blok (baris source awal-akhir per blok preview)
		window.__debugLineMap = function () {
			return getLineMap().map(m => m.start + '-' + m.end + ': ' + ((m.el.textContent || '').slice(0, 20)));
		};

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

