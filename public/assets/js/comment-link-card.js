/*
 * Upgrade URL /artikel/<slug> yang di-paste di komentar menjadi link card:
 *   OPSI 1 (tanpa thumbnail): teks ber-link     -> NAMAWEB - JUDUL ARTIKEL
 *   OPSI 2 (dengan thumbnail): gambar + teks    -> {IMAGE THUMB} NAMAWEB - JUDUL ARTIKEL
 * Thumbnail otomatis: gambar pertama di dalam konten artikel (bila ada).
 * Slug yang tidak dikenal (bukan artikel situs ini) dibiarkan sebagai teks biasa.
 */
(function () {
    'use strict';

    // URL yang mengarah ke halaman artikel: .../artikel/<slug>
    var URL_RE = /(https?:\/\/[^\s<"]+)\/artikel\/([a-z0-9\-]+)/gi;

    function escapeAttr(s) {
        return String(s).replace(/[<>&"]/g, function (c) {
            return { '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[c];
        });
    }

    function upgrade(scope, cfg) {
        cfg = cfg || {};
        var apiBase = cfg.apiBase || '/api/articles.php?action=';
        var token = cfg.token || '';
        var siteName = escapeAttr(cfg.siteName || 'MPC1');

        // 1. Kumpulkan slug unik dari teks komentar dalam scope
        var slugs = [];
        var nodes = (scope || document).querySelectorAll('.card-text');
        nodes.forEach(function (el) {
            var m, found = false;
            URL_RE.lastIndex = 0;
            while ((m = URL_RE.exec(el.textContent)) !== null) {
                found = true;
                if (slugs.indexOf(m[2]) === -1) slugs.push(m[2]);
            }
            if (found) el.setAttribute('data-artlink', '1');
        });
        if (!slugs.length) return;

        // 2. Resolusi slug -> judul + thumbnail (1 panggilan untuk semua slug)
        var url = apiBase + 'resolveArticleLinks&slugs=' + encodeURIComponent(slugs.join(',')) +
            '&token=' + encodeURIComponent(token);
        fetch(url)
            .then(function (r) { return r.json(); })
            .then(function (res) {
                var links = (res && res.links) || {};

                // 3. Ganti URL dengan link card
                (scope || document).querySelectorAll('.card-text[data-artlink]').forEach(function (el) {
                    var html = el.innerHTML;
                    URL_RE.lastIndex = 0;
                    html = html.replace(URL_RE, function (full, base, slug) {
                        var info = links[slug];
                        if (!info || !info.title) return full; // bukan artikel situs ini
                        var title = escapeAttr(info.title);
                        if (info.thumb) {
                            // OPSI 2: gambar + teks ber-link
                            return '<a href="' + escapeAttr(full) + '" target="_blank" rel="noopener" ' +
                                'class="comment-art-card d-flex align-items-center gap-2 my-1">' +
                                '<img src="' + escapeAttr(info.thumb) + '" class="comment-art-thumb" alt="" loading="lazy"> ' +
                                '<span class="fw-semibold">' + siteName + ' - ' + title + '</span></a>';
                        }
                        // OPSI 1: teks ber-link
                        return '<a href="' + escapeAttr(full) + '" target="_blank" rel="noopener" ' +
                            'class="comment-art-link fw-semibold">' + siteName + ' - ' + title + '</a>';
                    });
                    el.innerHTML = html;
                    el.removeAttribute('data-artlink');
                });
            })
            .catch(function () { /* gagal resolusi: URL tampil apa adanya */ });
    }

    window.upgradeCommentArticleLinks = upgrade;
})();
