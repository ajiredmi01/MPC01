// public/assets/js/md-image-link.js
// Upgrade otomatis: <a href="URL-GAMBAR">alt</a> → <img src="URL-GAMBAR" alt="alt">
// untuk URL gambar TANPA ekstensi (mis. https://images.openai.com/...?purpose=inline,
// images.unsplash.com/photo-..., dsb.). URL ber-ekstensi gambar sudah ditangani
// transformasi markdown di detail-link.js / markdown-editor.js — fungsi ini
// memeriksa anchor yang tersisa dengan preload via new Image(): bila URL benar-
// benar bisa dimuat sebagai gambar, anchor diganti <img>.
(function () {
	'use strict';

	function isProbablePageLink(href) {
		if (!href) return true;
		const h = href.trim();
		if (!h || h === '#') return true;
		if (/^(javascript:|mailto:|tel:|data:text)/i.test(h)) return true;
		// Anchor internal halaman
		if (h.charAt(0) === '#') return true;
		return false;
	}

	function upgradeOne(a) {
		const href = a.getAttribute('href') || '';
		if (isProbablePageLink(href)) return;
		// Jangan sentuh wiki-link / smart-link (href-nya endpoint API, bukan gambar)
		if (a.classList.contains('wiki-link') || a.classList.contains('wiki-special-link') ||
			a.classList.contains('wiki-title-link') || a.classList.contains('smart-link')) return;
		if (a.dataset.imgChecked) return;
		a.dataset.imgChecked = '1';

		const img = new Image();
		img.onload = function () {
			// Pastikan benar-benar gambar valid (naturalWidth > 0)
			if (!img.naturalWidth && !img.naturalHeight) return;
			const replacement = document.createElement('img');
			replacement.src = href;
			replacement.alt = (a.textContent || '').trim();
			replacement.className = 'img-fluid md-img-link';
			a.replaceWith(replacement);
		};
		img.src = href;
	}

	window.upgradeImageLinks = function (root) {
		let el = root;
		if (typeof root === 'string') el = document.querySelector(root);
		else if (root && root.jquery) el = root[0];
		if (!el || !el.querySelectorAll) return;
		const anchors = el.querySelectorAll('a[href]');
		for (let i = 0; i < anchors.length; i++) upgradeOne(anchors[i]);
	};
})();
