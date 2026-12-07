/**
 * public/assets/js/markdown-toolbar.js
 * FIX: No more → arrow that breaks JS regex!
 */

function initMarkdownToolbar(textareaId, previewId, scopeId) {
	const $textarea = $(textareaId);
	if (!$textarea.length) return;

	// Scope klik toolbar: hanya toolbar di container ini yang mengubah textarea ini
	const $scope = scopeId ? $(scopeId) : $(document);

	const toolbarHtml = `
	<div class="markdown-toolbar btn-toolbar mb-2" role="toolbar">
		<div class="btn-group me-2">
			<button type="button" class="btn btn-sm btn-outline-secondary" data-format="bold" title="Bold (Ctrl+B)"><strong>B</strong></button>
			<button type="button" class="btn btn-sm btn-outline-secondary" data-format="italic" title="Italic (Ctrl+I)"><em>I</em></button>
			<button type="button" class="btn btn-sm btn-outline-secondary" data-format="underline" title="Underline (Ctrl+U)"><u>U</u></button>
		</div>

		<div class="btn-group me-2">
			<button type="button" class="btn btn-sm btn-outline-secondary" data-format="code" title="Inline Code (Ctrl+E)">Code</button>
			<button type="button" class="btn btn-sm btn-outline-secondary" data-format="image" title="Insert Image (Ctrl+Shift+I)">Image</button>
		</div>

		<div class="btn-group me-2">
			<button type="button" class="btn btn-sm btn-outline-info" data-format="wiki-title" title="Wiki Link Judul (Ctrl+K)">Wiki</button>
			<button type="button" class="btn btn-sm btn-outline-info" data-format="related" title="Artikel Terkait (Ctrl+Shift+R)">Terkait</button>
		</div>

		<!-- TOMBOL INDENT - AMAN TANPA → -->
		<div class="btn-group">
			<button type="button" class="btn btn-sm btn-outline-dark" data-indent="outdent" title="Kurangi Indent (Shift+Tab)">Indent Left</button>
			<button type="button" class="btn btn-sm btn-outline-dark" data-indent="indent" title="Tambah Indent (Tab)">Indent Right</button>
		</div>
	</div>`;

	const $toolbar = $(toolbarHtml);

	// Render toolbar via JS: taruh di .markdown-toolbar-container dalam scope
	// (mis. header modal) supaya tetap muncul meski require PHP tidak tereksekusi.
	// Kalau container tidak ada, taruh di atas textarea.
	const $container = $scope.find('.markdown-toolbar-container').first();
	if ($container.length) {
		$container.empty().append($toolbar);
	} else {
		$textarea.before($toolbar);
	}

	function insertAtCursor(text) {
		const el = $textarea[0];
		const start = el.selectionStart;
		const end = el.selectionEnd;
		el.value = el.value.substring(0, start) + text + el.value.substring(end);
		el.setSelectionRange(start + text.length, start + text.length);
		el.focus();
		$textarea.trigger('input');
	}

	function modifyIndent(direction) {
		const el = $textarea[0];
		const start = el.selectionStart;
		const end = el.selectionEnd;
		let text = el.value.substring(start, end) || '';
		if (!text) {
			const lineStart = el.value.lastIndexOf('\n', start - 1) + 1;
			const lineEnd = el.value.indexOf('\n', end);
			const fullEnd = lineEnd === -1 ? el.value.length : lineEnd;
			text = el.value.substring(lineStart, fullEnd);
			el.setSelectionRange(lineStart, fullEnd);
		}

		const lines = text.split('\n');
		const newLines = lines.map(line => {
			if (direction === 'indent') return '  ' + line;
			if (direction === 'outdent') {
				return line.startsWith('  ') ? line.slice(4) : line.startsWith('\t') ? line.slice(1) : line;
			}
			return line;
		});

		const newText = newLines.join('\n');
		const diff = newText.length - text.length;

		el.value = el.value.substring(0, start) + newText + el.value.substring(end);
		el.setSelectionRange(start, start + newText.length);
		el.focus();
		$textarea.trigger('input');
	}

	function applyFormat(format) {
		const selected = $textarea[0].value.substring($textarea[0].selectionStart, $textarea[0].selectionEnd);
		switch (format) {
			case 'bold':      insertAtCursor(`**${selected || 'teks tebal'}**`); break;
			case 'italic':    insertAtCursor(`*${selected || 'teks miring'}*`); break;
			case 'underline': insertAtCursor(`<u>${selected || 'garis bawah'}</u>`); break;
			case 'code':      insertAtCursor(`\`${selected || 'kode'}\``); break;
			case 'image':
				const url = prompt('URL gambar:', 'https://');
				if (url) insertAtCursor(`![alt](${url})`);
				break;
			case 'wiki-title':
				const title = selected || prompt('Judul artikel:', '') || 'Judul';
				insertAtCursor(`[[*${title}]]`);
				break;
			case 'related':
				const kw = selected || 'GantiKataKuci';
				insertAtCursor(`[artikel-terkait:text:${kw}]`);
				break;
		}
	}

	// Klik terikat langsung pada toolbar milik instance ini
	// (bukan delegasi document) supaya tidak dobel antar modal.
	$toolbar.on('click', 'button', function () {
		const format = $(this).data('format');
		const indent = $(this).data('indent');
		if (format) applyFormat(format);
		if (indent) modifyIndent(indent);
	});

	$textarea.on('keydown', function (e) {
		// === SHORTCUT UTAMA: Ctrl + Huruf ===
		if (e.ctrlKey || e.metaKey) {
			switch (e.key.toLowerCase()) {
				case 'b': e.preventDefault(); applyFormat('bold');      return;
				case 'i': e.preventDefault(); applyFormat('italic');    return;
				case 'u': e.preventDefault(); applyFormat('underline'); return;
				case 'e': e.preventDefault(); applyFormat('code');       return;
				case 'k': e.preventDefault(); applyFormat('wiki-title'); return;
			}

			// === BARU: Ctrl + Alt + I → Insert Image ===
			if (e.altKey && e.key.toUpperCase() === 'I') {
				e.preventDefault();
				applyFormat('image');
				return;
			}

			// === BARU: Ctrl + Alt + M → Artikel Terkait ===
			if (e.altKey && e.key.toUpperCase() === 'M') {
				e.preventDefault();
				applyFormat('related');
				return;
			}
		}

		// === TAB & SHIFT+TAB UNTUK INDENT ===
		if (e.key === 'Tab') {
			e.preventDefault();
			modifyIndent(e.shiftKey ? 'outdent' : 'indent');
		}
	});

}

$(document).ready(function () {
	initMarkdownToolbar('#addContent', '#addContent-preview', '#createModal');
	initMarkdownToolbar('#editContent', '#editContent-preview', '#editModal');
});