// public/assets/js/simple-link.js
(function () {
	// Tunggu marked siap
	function initSimpleLinks() {
		// Ganti [[...]] → <a href="...search=...">...</a>
		console.log('initSimpleLinks() running...');
		const originalParse = marked.parse;
		marked.parse = function (src, options) {
			const withLinks = src.replace(/\[\[([^\]]+)\]\]/g, (match, word) => {
				const encoded = encodeURIComponent(word.trim());
			const url = `${window.API_URL_ARTICLES}articles.php?token=${window.API_TOKEN}&action=getAll&search=${encoded}`;
				return `<a href="${url}" class="wiki-link">${word}</a>`;
			});
			return originalParse.call(marked, withLinks, options);
		};

		// Simpan fungsi render global
		window.renderMarkdown = (md) => marked.parse(md || '', { breaks: true, gfm: true });
		console.log('Simple [[Wiki]] → <a> aktif!');
	}

	// Load marked jika belum ada
	if (typeof marked === 'undefined') {
		const script = document.createElement('script');
		script.src = 'https://cdn.jsdelivr.net/npm/marked/marked.min.js';
		script.onload = () => {
			window.markedReady = true;
			initSimpleLinks();
			$(document).trigger('markedReady');
		};
		document.head.appendChild(script);
	} else {
		window.markedReady = true;
		initSimpleLinks();
		$(document).trigger('markedReady');
	}
})();