// public/assets/js/detail-link.js
(function () {
	let markedReady = false;

	function stripMarkdown(text) {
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
	    // Hapus #, -, >, dll (opsional, jika ingin lebih bersih)
	    .replace(/^[#\-*>]+\s*/gm, '')
	    // Bersihkan spasi berlebih
	    .replace(/\s+/g, ' ')
	    .trim();
	}

	// ==== ERM BLOCK (```erm): diagram relasi entitas -> kartu + garis penghubung ====
	function ermEsc(t) {
		return String(t == null ? '' : t)
			.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
	}

	function ermParse(src) {
		const out = { title: '', note: '', main: null, fields: [], related: [] };
		String(src || '').split(/\r?\n/).forEach(raw => {
			const line = raw.trim();
			if (!line) return;
			let m;
			if ((m = line.match(/^title\s*:\s*(.+)$/i))) { out.title = m[1].trim(); return; }
			if ((m = line.match(/^note\s*:\s*(.+)$/i))) { out.note = m[1].trim(); return; }
			if ((m = line.match(/^[-*]\s+(.+)$/))) { out.fields.push(m[1].replace(/\*\*/g, '').trim()); return; }
			if (out.main === null) { out.main = line.replace(/\*\*/g, '').replace(/^#\s*/, '').trim(); return; }
			const parts = line.split('|');
			out.related.push({
				name: parts[0].replace(/\*\*/g, '').trim(),
				desc: (parts[1] || '').replace(/\*\*/g, '').trim()
			});
		});
		return out;
	}

	function ermBuild(d) {
		if (!d.main && !d.related.length) return '';
		let h = '<div class="erm">';
		if (d.title) h += '<div class="erm-title">' + ermEsc(d.title) + '</div>';
		if (d.main) {
			h += '<div class="erm-main"><div class="erm-card erm-card-main"><div class="erm-name">' + ermEsc(d.main) + '</div>';
			if (d.fields.length) {
				h += '<ul class="erm-fields">' + d.fields.map(f => '<li>' + ermEsc(f) + '</li>').join('') + '</ul>';
			}
			h += '</div></div>';
		}
		if (d.note) {
			h += '<div class="erm-connector"><span class="erm-stem"></span><span class="erm-note">' + ermEsc(d.note) + '</span></div>';
		}
		if (d.related.length) {
			h += '<div class="erm-bus"></div><div class="erm-grid">';
			d.related.forEach(r => {
				h += '<div class="erm-card erm-card-rel"><div class="erm-name">' + ermEsc(r.name) + '</div>';
				if (r.desc) h += '<div class="erm-desc">' + ermEsc(r.desc) + '</div>';
				h += '</div>';
			});
			h += '</div>';
		}
		h += '</div>';
		return h;
	}

	function enhanceErmBlocks(html) {
		// Blok fence ```erm yang dirender marked/Parsedown jadi <pre><code class="language-erm">
		return String(html).replace(
			/<pre><code class="(?:language-)?erm[^"]*">([\s\S]*?)<\/code><\/pre>/g,
			function (m, code) {
				const raw = code
					.replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"')
					.replace(/&#0?39;/g, "'").replace(/&amp;/g, '&');
				try {
					const built = ermBuild(ermParse(raw));
					return built || m;
				} catch (e) { return m; }
			}
		);
	}
	window.enhanceErmBlocks = enhanceErmBlocks;

	function renderWithWikiLinks(md) {
	    if (!md) return '-';
	    let processed = md;

	    // === 0. Link menuju file gambar [alt](src) → gambar ![alt](src) ===
	    // Pola markdown "[alt gambar](src)" tanpa tanda seru tetap dirender
	    // sebagai gambar bila src berakhiran ekstensi gambar, sehingga konsisten
	    // dengan pola "![alt gambar](src)" yang sudah standar.
	    processed = processed.replace(
	        /(?<!!)\[([^\]\n]+)\]\(([^)\s]+?\.(?:png|jpe?g|gif|webp|svg|bmp|avif|ico)(?:\?[^)\s]*)?)\)/gi,
	        '![$1]($2)'
	    );

	    // === 1. [[Nama::ID]] → PRIORITAS PERTAMA (sebelum [[Judul]]) ===
	    //processed = processed.replace(/\[\[([^\]:]+)::(\d+)\]\]/g, (match, name, id) => {
    	processed = processed.replace(/\[\[([^\]:]+)::([0-9a-z\-]+)\]\]/gi, (match, name, id) => {
	        const url = `${window.API_URL_ARTICLES}articles.php?token=${window.API_TOKEN}&action=detail&id=${id}`;
	        return `<a href="${url}" class="wiki-special-link text-success" data-id="${id}" data-name="${name.trim()}">${name.trim()}</a>`;
	    });

	    // === 2. [[*Judul]] atau [[Judul]] → SETELAH [[Nama::ID]] ===
		processed = processed.replace(/\[\[([*]?)([^\]]+)\]\]/g, (match, star, word) => {
		    const rawTitle = word.trim();
		    const cleanTitle = stripMarkdown(rawTitle); // HAPUS MARKDOWN
		    const encoded2 = encodeURIComponent(cleanTitle); // ENCODE BERSIH
		    const encoded = encoded2.replace(/^\*+/, '').trim();

		    const url = star === '*'
		        ? `${window.API_URL_ARTICLES}articles.php?token=${window.API_TOKEN}&action=searchByTitle&title=${encoded}`
		        : `${window.API_URL_ARTICLES}articles.php?token=${window.API_TOKEN}&action=getAll&search=${encoded}`;

		    return `<a href="${url}" class="wiki-link${star === '*' ? ' wiki-title-link' : ''} text-primary">${rawTitle}</a>`;
		});

		// === 3. Hapus {:target="_blank"} ===
		processed = processed.replace(/\)\s*\{:target=["']?_blank["']?\}/gi, ')');

		let html = marked.parse(processed, { breaks: true, gfm: true });

		// === 4. Tambah target="_blank" untuk Grok ===
		html = html.replace(
			/<a\s+href="([^"]*grok\.(com|x\.ai)[^"]*)"/gi,
			'<a href="$1" target="_blank" rel="noopener noreferrer"'
		);

		// === 5. Blok ```erm -> diagram relasi entitas ===
		html = enhanceErmBlocks(html);

		return html;
	}

	// BACA data-is-off DARI HTML
	const IS_OFF = document.documentElement.dataset.isOff === '1' ? 1 : 0;

	if (typeof marked === 'undefined') {
		const script = document.createElement('script');
		script.src = IS_OFF === 0
			? 'https://cdn.jsdelivr.net/npm/marked/marked.min.js'
			: 'http://localhost:8897/assets/offline/marked.min.js';
		script.onload = () => {
			markedReady = true;
			window.renderDetailMarkdown = renderWithWikiLinks;
			$(document).trigger('detailMarkedReady');
		};
		document.head.appendChild(script);
	} else {
		markedReady = true;
		window.renderDetailMarkdown = renderWithWikiLinks;
		$(document).trigger('detailMarkedReady');
	}

	$(document).on('click', '.detail-link', function(e) {
	    e.preventDefault();
	    const id = $(this).data('id');
	    
	    // CEK: Apakah link ini diklik dari DALAM modal detail?
	    const isInsideModal = $(this).closest('#detailModal').length > 0;
	    
	    if (isInsideModal) {
	        // Diklik dari dalam modal → langsung buka tanpa tutup modal
	        if (typeof openDetailModal === 'function') {
	            openDetailModal(id);
	        }
	    } else {
	        // Diklik dari luar modal (tabel artikel) → tutup dulu baru buka
	        $('#detailModal').modal('hide');
	        setTimeout(() => openDetailModal(id), 300);
	    }
	});

	// Handler untuk link [[*Title]] yang menggunakan searchByTitle
	$(document).on('click', '.wiki-title-link', function(e) {
	    e.preventDefault();
	    const url = $(this).attr('href');
	    
	    // Extract title dari URL
	    const urlParams = new URLSearchParams(url.split('?')[1]);
	    const title = urlParams.get('title');
	    
	    if (!title) {
	        console.error('Title tidak ditemukan di URL');
	        return;
	    }
	    
	    // Decode title untuk ditampilkan
	    const decodedTitle = decodeURIComponent(title);
	    
	    // Tampilkan loading
	    if (typeof showToast === 'function') {
	        showToast('Mencari artikel: ' + decodedTitle, 'info');
	    }
	    
	    // Fetch artikel by title
	    $.get(url, function(data) {
	        if (data && data.id) {
	            // Artikel ditemukan, buka detail modal
	            if (typeof openDetailModal === 'function') {
	                openDetailModal(data.id);
	            } else {
	                console.error('openDetailModal function tidak ditemukan');
	                if (typeof showToast === 'function') {
	                    showToast('Fungsi openDetailModal tidak tersedia', 'danger');
	                }
	            }
	        } else if (data && data.error) {
	            if (typeof showToast === 'function') {
	                showToast(data.error, 'warning');
	            } else {
	                alert(data.error);
	            }
	        } else {
	            if (typeof showToast === 'function') {
	                showToast('Artikel "' + decodedTitle + '" tidak ditemukan', 'warning');
	            } else {
	                alert('Artikel "' + decodedTitle + '" tidak ditemukan');
	            }
	        }
	    }).fail(function(xhr, status, error) {
	        console.error('Gagal mencari artikel:', error);
	        if (typeof showToast === 'function') {
	            showToast('Gagal mencari artikel: ' + error, 'danger');
	        } else {
	            alert('Gagal mencari artikel: ' + error);
	        }
	    });
	});

	// Handler untuk link [[Nama::ID]] yang menggunakan detail
	$(document).on('click', '.wiki-special-link', function(e) {
	    e.preventDefault();
	    const id = $(this).data('id');
	    
	    if (!id) {
	        console.error('ID tidak ditemukan');
	        return;
	    }
	    
	    // Langsung buka modal detail dengan ID
	    if (typeof openDetailModal === 'function') {
	        openDetailModal(id);
	    } else {
	        console.error('openDetailModal function tidak ditemukan');
	        if (typeof showToast === 'function') {
	            showToast('Fungsi openDetailModal tidak tersedia', 'danger');
	        }
	    }
	});

})();