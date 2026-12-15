// public/assets/js/markdown-editor.js
$(document).ready(function () {
	// marked v15: opsi sanitize/smartypants sudah tidak ada (dihapus sejak
	// v5+); cukup breaks+gfm. CATATAN PENTING: jangan menambahkan custom
	// renderer bergaya LAMA (positional: renderer.image = (href, title,
	// text) => ...) — marked v13+ mengirim TOKEN OBJECT ke renderer, sehingga
	// renderer lama menghasilkan <img src="[object Object]"> dan
	// <hundefined>. Jalur fallback di bawah sengaja memakai marked.parse
	// polos agar output-nya identik dengan renderDetailMarkdown (detail-link.js):
	// gambar selalu <p><img src alt></p> — format yang juga dikenali buildLineMap.
	if (typeof marked !== 'undefined' && marked.setOptions) {
		marked.setOptions({
			breaks: true,
			gfm: true
		});
	}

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

	// PREFERENSI (halaman Preferensi): terapkan ukuran font editor dari
	// localStorage ('mdFontSize', kosong = bawaan). Dipanggil saat init
	// dan saat preferensi disimpan/di-reset lewat window.applyMdEditorPrefs.
	// Layer pewarnaan sintaks ikut disamakan agar overlay tetap presisi.
	function applyEditorFontSize(ta) {
		if (!ta) return;
		let fs = null;
		try { fs = parseInt(localStorage.getItem('mdFontSize'), 10); } catch (e) {}
		ta.style.fontSize = (fs && fs >= 12 && fs <= 20) ? fs + 'px' : '';
		const layer = ta.previousElementSibling;
		if (layer && layer.classList && layer.classList.contains('md-hl-layer')) {
			layer.style.fontSize = ta.style.fontSize;
		}
	}

	// ====== PEWARNAAN SINTAKS MARKDOWN (overlay, bahasa tetap markdown) ======
	// Panel editor tetap textarea markdown ASLI (isi tidak pernah berubah).
	// Teks textarea dibuat transparan; di belakangnya ada layer <pre> yang
	// merender teks YANG SAMA dengan pewarnaan sintaks. Sinkron scroll & font
	// menjaga overlay presisi. Toggle "Warna" (localStorage mdSyntaxColor).
	function escapeHtml(s) {
		// \u0000 dipakai sebagai placeholder internal kode inline — buang
		// karakter NUL asli dari konten agar tidak bentrok.
		return s.replace(/\u0000/g, '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
	}
	function highlightMarkdown(src) {
		const lines = escapeHtml(src).split('\n');
		let inFence = false;
		const out = lines.map(function (raw) {
			const line = raw;
			// Code fence ``` ... ```
			if (/^\s*```/.test(line)) {
				inFence = !inFence;
				return '<span class="md-hl-fence">' + line + '</span>';
			}
			if (inFence) return '<span class="md-hl-fencebody">' + line + '</span>';
			// Heading # .. ######
			let m = line.match(/^(#{1,6})(\s+)(.*)$/);
			if (m) {
				return '<span class="md-hl-hmark">' + m[1] + '</span>' + m[2] + '<span class="md-hl-htext">' + m[3] + '</span>';
			}
			// Blockquote >
			if (/^\s*&gt;/.test(line)) return '<span class="md-hl-quote">' + line + '</span>';
			let s = line;
			// Marker list - * + / 1.
			s = s.replace(/^([ \t]*)([-*+])(\s+)/, '$1<span class="md-hl-list">$2</span>$3');
			s = s.replace(/^([ \t]*)(\d{1,3}\.)(\s+)/, '$1<span class="md-hl-list">$2</span>$3');
			// Inline code `code` (lindungi dulu agar tidak tersentuh rule lain)
			const codes = [];
			s = s.replace(/`[^`]*`/g, function (mm) {
				codes.push(mm);
				return '\u0000' + (codes.length - 1) + '\u0000';
			});
			// Gambar ![alt](src)
			s = s.replace(/!\[([^\]]*)\]\(([^)]*)\)/g, '<span class="md-hl-img">![$1]($2)</span>');
			// Link [teks](url)
			s = s.replace(/\[([^\]]*)\]\(([^)]*)\)/g, '<span class="md-hl-lt">[$1]</span><span class="md-hl-lu">($2)</span>');
			// Wiki-link [[...]] / [[Nama::id]]
			s = s.replace(/\[\[([^\]]+)\]\]/g, '<span class="md-hl-wiki">[[$1]]</span>');
			// KaTeX $$..$$ dan $..$
			s = s.replace(/\$\$[^$]+\$\$/g, '<span class="md-hl-katex">$&</span>');
			s = s.replace(/(^|\s)\$[^$\s][^$]*\$(?=\s|$)/g, '<span class="md-hl-katex">$&</span>');
			// Bold **x** / __x__ (marker merah, isi tebal)
			s = s.replace(/(\*\*|__)([^*_]+)\1/g, '<span class="md-hl-bm">$1</span><b>$2</b><span class="md-hl-bm">$1</span>');
			// Italic *x* / _x_ (marker hijau, isi miring)
			s = s.replace(/(^|[^*])(\*)([^*\s][^*]*)\*(?![*])/g, '$1<span class="md-hl-im">$2</span><i>$3</i><span class="md-hl-im">*</span>');
			// Kembalikan inline code
			s = s.replace(/\u0000(\d+)\u0000/g, function (mm, i) {
				return '<span class="md-hl-code">' + codes[+i] + '</span>';
			});
			return s;
		}).join('\n');
		// pre-wrap memakan satu \n di akhir — tambah satu baris kosong agar
		// tinggi layer = tinggi teks textarea persis.
		return out + '\n';
	}
	function syncHlLayer($ta) {
		const ta = $ta[0];
		const layer = ta.previousElementSibling;
		if (!layer || !layer.classList || !layer.classList.contains('md-hl-layer')) return;
		const wrap = layer.parentElement; // .md-hl-wrap
		let html;
		try {
			html = highlightMarkdown($ta.val() || '');
		} catch (e) {
			// JANGAN pernah meninggalkan layer kosong/gagal — teks textarea
			// yang transparan akan jadi putih (tak terlihat) di latar putih.
			html = escapeHtml($ta.val() || '');
		}
		layer.innerHTML = html;
		// PENGAMAN: teks textarea hanya boleh transparan (md-hl-on) bila
		// layer TERBUKTI berisi. Tanpa ini, kegagalan layer = teks putih.
		if (wrap) {
			if (layer.textContent && layer.textContent.length) wrap.classList.add('md-hl-on');
			else wrap.classList.remove('md-hl-on');
		}
		layer.scrollTop = ta.scrollTop;
		layer.scrollLeft = ta.scrollLeft;
	}
	function initSyntaxLayer($ta) {
		const ta = $ta[0];
		if ($ta.data('mdHlInit')) return;
		$ta.data('mdHlInit', true);
		// Bungkus textarea: wrap relative berisi layer + textarea
		const wrap = document.createElement('div');
		wrap.className = 'md-hl-wrap';
		const layer = document.createElement('pre');
		layer.className = 'md-hl-layer';
		layer.setAttribute('aria-hidden', 'true');
		ta.parentNode.insertBefore(wrap, ta);
		wrap.appendChild(layer);
		wrap.appendChild(ta);
		syncHlLayer($ta);
		// Sinkron ukuran font dari Preferensi (applyEditorFontSize dipanggil
		// SEBELUM layer dibuat, jadi terapkan ulang di sini).
		applyEditorFontSize(ta);
		// Sinkron scroll: layer mengikuti gulungan textarea
		$ta.on('scroll.hlsync', function () {
			layer.scrollTop = ta.scrollTop;
			layer.scrollLeft = ta.scrollLeft;
		});
		// Sinkron isi saat mengetik — LANGSUNG (tanpa debounce): dengan
		// debounce, karakter yang baru diketik tak terlihat sampai sync jalan
		// (teks textarea transparan, layer belum ter-update).
		$ta.on('input.hl', function () { syncHlLayer($ta); });
	}
	// Toggle "Warna" — dipanggil articles.js saat modal dibuka / tombol diklik.
	window.applyMdSyntaxColor = function () {
		let on = true;
		try { on = localStorage.getItem('mdSyntaxColor') !== '0'; } catch (e) {}
		$('body').toggleClass('md-syntax-off', !on);
		$('.md-color-toggle').toggleClass('active', on);
		$('.markdown-textarea').each(function () { syncHlLayer($(this)); });
	};
	window.applyMdEditorPrefs = function () {
		$('textarea.markdown-textarea').each(function () {
			applyEditorFontSize(this);
		});
		// Peta baris visual ter-cache per teks — paksa rebuild karena
		// lebar/tinggi baris visual berubah dengan ukuran font
		// (handler resize.vmap terpasang di window).
		$(window).trigger('resize.vmap');
	};

	window.initMarkdownSplit = function (textareaId, previewId) {
		const $textarea = $(textareaId);
		const $preview = $(previewId);
		if (!$textarea.length || !$preview.length) return;
		// IDEMPOTEN: initMarkdownSplit dipanggil dua kali per modal (oleh
		// markdown-editor.js DAN articles.js via shown.bs.modal). Tanpa guard
		// ini, semua handler (hover/caret/seleksi) terpasang ganda — logika
		// sinkron dijalankan dua kali per event.
		if ($preview.data('mdSplitInit')) return;
		$preview.data('mdSplitInit', true);

		// PREFERENSI (halaman Preferensi): ukuran font editor. Kunci cache
		// vmap menyalin font computed dari textarea, jadi perubahan ukuran
		// font otomatis ikut mempengaruhi peta baris visual (sinkron tetap
		// akurat pada ukuran font apa pun).
		applyEditorFontSize($textarea[0]);

		// PEWARNAAN SINTAKS: layer overlay di belakang textarea (bahasa tetap
		// markdown, isi textarea tidak pernah diubah).
		initSyntaxLayer($textarea);

		// GANTI BAGIAN renderFullPreview() JADI INI:
		function renderFullPreview() {
			const content = $textarea.val() || '';
			if (!content.trim()) {
				$preview.html('<em class="text-muted">Preview kosong</em>');
				previewVersion++;
				return;
			}

			let html = '';
			if (typeof window.renderDetailMarkdown === 'function') {
				html = window.renderDetailMarkdown(content);
			} else {
				// Fallback: marked.parse polos (tanpa custom renderer) agar
				// output identik dengan jalur normal renderDetailMarkdown —
				// custom renderer positional lama RUSAK dengan marked v15.
				// Link gambar [alt](src) → ![alt](src), konsisten dgn detail-link.js.
				const withImgLinks = content.replace(
					/(?<!!)\[([^\]\n]+)\]\(([^)\s]+?\.(?:png|jpe?g|gif|webp|svg|bmp|avif|ico)(?:\?[^)\s]*)?)\)/gi,
					'![$1]($2)'
				);
				html = marked.parse(withImgLinks, {
					breaks: true,
					gfm: true
				});
			}
			// Blok ```erm -> diagram relasi entitas (bila helper tersedia)
			if (typeof window.enhanceErmBlocks === 'function') {
				html = window.enhanceErmBlocks(html);
			}

			$preview.html(html);
			previewVersion++;

			// Upgrade link gambar tanpa ekstensi (mis. images.openai.com, unsplash)
			// menjadi <img> — cek runtime via preload Image.
			if (typeof window.upgradeImageLinks === 'function') {
				window.upgradeImageLinks($preview[0]);
			}

			// RENDER KATEX SETELAH PREVIEW TAMPIL
			setTimeout(() => {
				if (typeof window.renderKaTeX === 'function') {
					window.renderKaTeX($preview[0]);
				}
			}, 100);

			// Sinkronisasi pasca-render HANYA saat Sync ON — dengan Sync OFF,
			// render (mengetik/buka modal) tidak boleh meng-highlight atau
			// menggulung preview sama sekali.
			if (scrollSyncEnabled()) scrollPreviewToCaret();
		}

		// Normalisasi teks untuk pencocokan source vs preview
		function normalizeHeading(s) {
			return (s || '').toLowerCase().replace(/[^a-z0-9]+/g, '');
		}

		// Peta blok preview -> baris source (alignment berurutan).
		// Baris pertama teks tiap blok preview dicocokkan ke baris source;
		// aman utk paragraf multi-baris, list, tabel, dan wiki-link [[*...]].
		let lineMap = null;
		let lineMapVersion = -1;
		let previewVersion = 0;

		function buildLineMap() {
			// Buang id wiki-link "[[Nama::ID]]" → "Nama" — id tidak ikut ter-render
			// di preview, kalau tidak dibuang baris ini tidak akan pernah cocok.
			const stripWikiId = l => l.replace(/\[\[([^\]]*?)(?:::[^\]]*)?\]\]/g, '$1');
			// Buang penanda list berurutan "1. " / "a) " — angka/huruf itu TIDAK
			// ikut ter-render di textContent <li> (jadi counter CSS), sehingga
			// "1. Transistor" (source, norm: "1transistor") tidak pernah cocok
			// dengan "Transistor" (preview, norm: "transistor") dan blok <ol>
			// mewarisi start blok sebelumnya → highlight jatuh ke blok salah.
			const stripListMarker = l => l.replace(/^\s*(?:\d{1,3}|[a-zA-Z])[.)]\s+/, '');
			const rawLines = ($textarea.val() || '').split('\n');
			const normLines = rawLines.map(l => normalizeHeading(stripWikiId(l)));
			const normListLines = rawLines.map(l => normalizeHeading(stripListMarker(stripWikiId(l))));
			const map = [];
			let cursor = 0;
			$preview.children().each(function () {
				const el = this;
				let first = normalizeHeading((el.textContent || '').trim().split('\n')[0].slice(0, 60));
				// Blok gambar murni (<p><img></p>) tidak punya textContent — kalau
				// dibiarkan kosong, start mewarisi blok sebelumnya sehingga target
				// loop memilih blok gambar yang salah (test UJI GAMBAR gagal).
				// Petakan lewat alt gambar, atau nama file src sebagai cadangan.
				if (!first && el.querySelector) {
					const img = el.querySelector('img');
					if (img) {
						const alt = (img.getAttribute('alt') || '').trim();
						if (alt) {
							first = normalizeHeading(alt.slice(0, 60));
						} else {
							const src = img.getAttribute('src') || '';
							// Fallback nama file hanya utk src biasa — data-URI punya
							// payload (bukan path file) yang tidak bermakna.
							const tail = src.indexOf('data:') === 0 ? '' : src.split('/').pop().split('?')[0];
							if (tail.length > 3) first = normalizeHeading(tail.slice(0, 60));
						}
					}
				}
				let start = -1;
				if (first) {
					for (let l = cursor; l < normLines.length; l++) {
						if (!normLines[l]) continue;
						// Gabungkan hingga 3 baris source dari l — paragraf bisa melipat
						// beberapa baris. Blok lanjutan ("Baris lanjutan...") tidak lagi
						// salah cocok ke baris awal paragraf sebelumnya.
						let cum = '';
						let cumList = '';
						for (let k = l; k < Math.min(l + 3, rawLines.length); k++) {
							cum += normLines[k];
							cumList += normListLines[k];
						}
						// Coba versi utuh DAN versi tanpa penanda list — paragraf biasa
						// cocok lewat versi utuh, item list cocok lewat versi strip.
						const cumOk = c => c.indexOf(first) === 0 || (first.length > c.length && first.indexOf(c) === 0);
						if (cumOk(cum) || cumOk(cumList)) {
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
			// Kunci cache ke versi render, BUKAN string html — highlight blok
			// aktif (.active) mengubah atribut class sehingga html string berubah
			// padahal struktur blok tidak berubah; cache berbasis html akan
			// rebuild palsu tiap hover (dan di test jsdom elemen hasil rebuild
			// kehilangan stub rect -> sinkron mati).
			if (!lineMap || lineMapVersion !== previewVersion) {
				lineMap = buildLineMap();
				lineMapVersion = previewVersion;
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
				if (rect && (rect.height || rect.width)) return { rect: rect, el: el, frac: rawPos / rawText.length };
			}
			return null;
		}

		// Baris `line` -> blok preview yang memuatnya -> PUNCAK blok = puncak
		// preview (pola demo sederhana: blok yang di-hover/kursor langsung
		// di-scroll utuh ke paling atas). Tidak ada fraksi dalam blok agar
		// perilaku mudah diprediksi. CADANGAN: teks baris source dicari
		// langsung di preview bila peta tidak tersedia.
		// Persempit blok kontainer (list/tabel/definition list) ke sub-elemen
		// yang baris source-nya cocok. Seluruh <ul> = satu blok di peta; tanpa
		// penyempitan ini, memilih item ke-3 list akan men-scroll puncak LIST
		// (item pertama) ke puncak preview, bukan item yang dipilih.
		function refineTarget(el, line) {
			const srcLines = ($textarea.val() || '').split('\n');
			const raw = (srcLines[line] || '').replace(/\[\[([^\]]*?)(?:::[^\]]*)?\]\]/g, '$1');
			// Sumber bisa "2. Integrated Circuit (IC)" — teks <li> ter-render
			// TIDAK memuat "2. " (counter CSS). Coba versi utuh DAN versi tanpa
			// penanda list berurutan.
			const wants = [
				normalizeHeading(raw),
				normalizeHeading(raw.replace(/^\s*(?:\d{1,3}|[a-zA-Z])[.)]\s+/, ''))
			].filter(Boolean);
			if (!wants.length) return el;
			let best = null;
			try {
				const subs = el.querySelectorAll('li, tr, dd, dt');
				for (const s of subs) {
					const t = normalizeHeading((s.textContent || '').trim().split('\n')[0].slice(0, 60));
					if (!t) continue;
					if (wants.some(w => w.indexOf(t) === 0 || (t.length > w.length && t.indexOf(w) === 0))) { best = s; break; }
				}
			} catch (e) { /* querySelectorAll tidak tersedia — pakai blok penuh */ }
			return best || el;
		}

		function scrollPreviewToLine(line) {
			const pv = $preview[0];
			const srcLines = ($textarea.val() || '').split('\n');

			const map = getLineMap();
			if (map.length) {
				let target = map[0];
				for (let i = 0; i < map.length; i++) {
					if (map[i].start <= line) target = map[i];
					else break;
				}
				const el2 = refineTarget(target.el, line);
				const rect = el2.getBoundingClientRect();
				if (rect && (rect.height || rect.width)) {
					const top = rect.top - pv.getBoundingClientRect().top + pv.scrollTop;
					window.__debugLastScroll = { path: 'map', line: line, start: target.start, end: target.end, top: top };
					// tandai blok aktif di preview (pola demo test2)
					$preview.children().removeClass('active');
					$preview.find('.active').removeClass('active');
					el2.classList.add('active');
					smoothScrollPreviewTo(el2, top);
					return;
				}
			}

			if (line >= 0 && line < srcLines.length) {
				const raw = srcLines[line].replace(/\[\[([^\]]*?)(?:::[^\]]*)?\]\]/g, '$1');
				const normFull = normalizeHeading(raw);
				if (normFull) {
					const hit = locateTextInPreview(normFull);
					if (hit) {
						const top = hit.rect.top - pv.getBoundingClientRect().top + pv.scrollTop;
						window.__debugLastScroll = { path: 'text', line: line, top: top };
						smoothScrollPreviewTo(hit.el, top);
						return;
					}
				}
			}
		}

		// Toggle "Sync" (localStorage mdScrollSync, bawaan ON): on/off
		// sinkronisasi gulung caret & seleksi editor → preview. Toggle "Hover"
		// tetap terpisah khusus pointer. Baca live agar toggle langsung berlaku.
		function scrollSyncEnabled() {
			try { return localStorage.getItem('mdScrollSync') !== '0'; } catch (err) { return true; }
		}

		// Sinkron dari kursor ketik (klik/panah)
		function scrollPreviewToCaret() {
			if (!scrollSyncEnabled()) return;
			const line = ($textarea.val().substring(0, $textarea[0].selectionStart)).split('\n').length - 1;
			scrollPreviewToLine(line);
		}

		// HANYA highlight (tanpa menggulung preview) — dipakai saat editor
		// di-scroll mouse: preview tidak boleh ikut bergulir.
		function highlightOnlyLine(line) {
			const map = getLineMap();
			if (!map.length) return;
			let target = map[0];
			for (let i = 0; i < map.length; i++) {
				if (map[i].start <= line) target = map[i];
				else break;
			}
			const el2 = refineTarget(target.el, line);
			$preview.children().removeClass('active');
			$preview.find('.active').removeClass('active');
			el2.classList.add('active');
			window.__debugLastHighlight = { line: line };
		}

		// EDITOR DI-SCROLL (roda mouse / drag scrollbar) → preview HANYA
		// mengganti highlight, TIDAK menggulung. Target highlight:
		//  - blok caret, bila caret masih terlihat di viewport editor;
		//  - blok baris TERATAS yang terlihat, bila caret sudah tergulung keluar.
		$textarea.off('scroll.hl').on('scroll.hl', function () {
			if (!scrollSyncEnabled()) return;
			const ta = $textarea[0];
			const cs = window.getComputedStyle(ta);
			let lh = parseFloat(cs.lineHeight);
			if (isNaN(lh)) lh = (parseFloat(cs.fontSize) || 16) * 1.5;
			const pad = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.borderTopWidth) || 0);
			const topRow = Math.max(0, Math.floor((ta.scrollTop + pad) / lh));
			const bottomRow = Math.max(0, Math.floor((ta.scrollTop + (ta.clientHeight || 0) - pad) / lh));
			// Baris sumber caret → baris visual (soft-wrap bisa memecah baris)
			const caretLine = ($textarea.val().substring(0, ta.selectionStart)).split('\n').length - 1;
			const vmap = getVisualMap();
			let caretRow = caretLine;
			if (vmap && vmap.length) {
				for (let r = 0; r < vmap.length; r++) {
					if (vmap[r].line === caretLine) { caretRow = r; break; }
				}
			}
			let line;
			if (caretRow >= topRow && caretRow <= bottomRow) {
				line = caretLine; // caret terlihat → highlight tetap di caret
			} else {
				line = topRow;
				if (vmap && vmap.length) line = vmap[Math.min(topRow, vmap.length - 1)].line;
			}
			highlightOnlyLine(line);
		});

		// TEKS TER-SELECT: baris PERTAMA seleksi tampil di paling atas preview.
		// Disebut pada select/mouseup/keyup — berlaku juga utk seleksi drag,
		// double-click kata, dan seleksi keyboard (Shift+panah).
		function scrollPreviewToSelection() {
			if (!scrollSyncEnabled()) return;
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
			// clientWidth SUDAH tidak termasuk border — kurangi padding saja.
			// Mengurangi border membuat mirror lebih sempit dari area teks asli
			// (textarea aplikasi ber-border via .form-control) sehingga baris
			// panjang tanpa spasi (mis. data-URI gambar) melipat beda dari
			// textarea asli dan peta baris visual bergeser.
			const width = ta.clientWidth - (parseFloat(cs.paddingLeft) || 0) - (parseFloat(cs.paddingRight) || 0);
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
		let pendingPointerEvent = null;
		let pendingPointerTimer = null;
		function hoverSyncEnabled() {
			// Toggle "Hover" di baris judul modal (localStorage mdHoverSync,
			// bawaan OFF: preview hanya mengikuti caret/seleksi — scroll mouse
			// (roda/drag scrollbar) tidak boleh menggulung preview). Baca live
			// agar perubahan toggle langsung berlaku tanpa init ulang editor.
			try { return localStorage.getItem('mdHoverSync') === '1'; } catch (err) { return false; }
		}
		function processPointer(e) {
			// Sync adalah MASTER switch: OFF = SEMUA sinkronisasi otomatis mati,
			// termasuk pointer (Hover). Hover hanya relevan saat Sync ON.
			if (!scrollSyncEnabled() || !hoverSyncEnabled()) return;
			const ta = $textarea[0];
			// Ada teks ter-select → preview mengikuti seleksi, bukan pointer
			if (ta.selectionStart !== ta.selectionEnd) return;

			const cs = window.getComputedStyle(ta);
			let lh = parseFloat(cs.lineHeight);
			if (isNaN(lh)) lh = (parseFloat(cs.fontSize) || 16) * 1.5;
			const pad = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.borderTopWidth) || 0);
			const rect = ta.getBoundingClientRect();
			const y = e.clientY - rect.top + ta.scrollTop - pad;
			const visualRow = Math.max(0, Math.floor(y / lh));

			const vmap = getVisualMap();
			let line = visualRow;
			if (vmap && vmap.length) {
				line = vmap[Math.min(visualRow, vmap.length - 1)].line;
			}
			window.__debugLastPointer = { visualRow: visualRow, lh: lh, y: y, vmapLen: vmap ? vmap.length : 0, line: line };
			scrollPreviewToLine(line);
		}
		function syncPreviewToPointer(e) {
			const now = Date.now();
			if (now - lastPointerSync < 100) {
				// Trailing edge: event terakhir JANGAN dibuang — simpan dan
				// proses maksimal 100ms kemudian. Tanpa ini, hover tunggal
				// (atau gerakan terakhir yang berhenti mendadak) bisa hilang
				// bila ada event lain < 100ms sebelumnya.
				pendingPointerEvent = e;
				if (!pendingPointerTimer) {
					pendingPointerTimer = setTimeout(function () {
						pendingPointerTimer = null;
						const ev = pendingPointerEvent;
						pendingPointerEvent = null;
						if (ev) {
							lastPointerSync = Date.now();
							processPointer(ev);
						}
					}, 100 - (now - lastPointerSync));
				}
				return;
			}
			lastPointerSync = now;
			processPointer(e);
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

		// LOMPAT LANGSUNG ke posisi target (tanpa animasi).
		function smoothScrollPreviewTo(el, top) {
			const pv = $preview[0];
			top = Math.max(0, top);
			// HANYA panel preview yang boleh menggulung — DILARANG menggulung
			// kontainer lain (modal-body/dokumen). Fallback lama yang mendaki
			// ke leluhur membuat seluruh modal ikut bergeser (editor "scroll
			// tanpa diminta") dan highlight tidak terlihat. Bila panel tidak
			// bisa menggulung internal (isi muat / tinggi tak terkonstrain),
			// assignment ini no-op — highlight tetap dipasang pemanggil.
			pv.scrollTop = top;
		}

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

