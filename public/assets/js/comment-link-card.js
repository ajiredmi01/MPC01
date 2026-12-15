/*
 * Link card artikel di komentar (URL /artikel/<slug>).
 *
 * RENDER (publik + admin modal):
 *   OPSI 1 (tanpa thumbnail): teks ber-link  -> NAMAWEB - JUDUL ARTIKEL
 *   OPSI 2 (dengan thumbnail): gambar + teks -> {IMAGE THUMB} NAMAWEB - JUDUL ARTIKEL
 * Sumber pilihan:
 *   - Token editor : [[artikel:URL]]          -> selalu Opsi 1
 *                    [[artikel-card:URL]]     -> selalu Opsi 2
 *   - URL polos    -> otomatis (thumb ? Opsi 2 : Opsi 1)  [backward compat PR #99]
 * Slug tidak dikenal (bukan artikel situs ini) tampil sebagai URL biasa.
 *
 * EDITOR (popup ala Quora, hanya sisi publik):
 *   CommentLinkEditor.init(textarea, cfg) — saat paste URL /artikel/<slug> muncul
 *   menu floating berisi 2 opsi render + "Biarkan URL apa adanya". Pilihan langsung
 *   diterapkan di textarea sebagai token, dengan preview live di bawahnya.
 */
(function () {
    'use strict';

    // URL yang mengarah ke halaman artikel: .../artikel/<slug>
    var URL_RE = /(https?:\/\/[^\s<"]+)\/artikel\/([a-z0-9\-]+)/gi;
    // Token editor: [[artikel:URL]] / [[artikel-card:URL]]
    var TOKEN_RE = /\[\[(artikel|artikel-card):((?:https?:\/\/|\/)[^\]\s]+?)\]\]/gi;
    var SLUG_RE = /\/artikel\/([a-z0-9\-]+)/i;
    var PLACE_PREFIX = '@@LINKCARD';

    function escapeAttr(s) {
        return String(s).replace(/[<>&"]/g, function (c) {
            return { '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[c];
        });
    }

    function slugOf(url) {
        var m = SLUG_RE.exec(String(url));
        return m ? m[1] : null;
    }

    // Kumpulkan slug unik dari teks apa pun (URL polos + token)
    function collectSlugs(text) {
        var slugs = [], m;
        URL_RE.lastIndex = 0;
        while ((m = URL_RE.exec(text)) !== null) {
            if (slugs.indexOf(m[2]) === -1) slugs.push(m[2]);
        }
        TOKEN_RE.lastIndex = 0;
        while ((m = TOKEN_RE.exec(text)) !== null) {
            var s = slugOf(m[2]);
            if (s && slugs.indexOf(s) === -1) slugs.push(s);
        }
        return slugs;
    }

    function buildCard(url, info, siteName, kind) {
        var title = escapeAttr(info && info.title ? info.title : '');
        var href = escapeAttr(url);
        var label = siteName + ' - ' + title;
        if ((kind === 'artikel-card' || (kind !== 'artikel' && info && info.thumb)) && info && info.thumb) {
            // OPSI 2: gambar + teks ber-link
            return '<a href="' + href + '" target="_blank" rel="noopener" ' +
                'class="comment-art-card d-flex align-items-center gap-2 my-1">' +
                '<img src="' + escapeAttr(info.thumb) + '" class="comment-art-thumb" alt="" loading="lazy"> ' +
                '<span class="fw-semibold">' + label + '</span></a>';
        }
        // OPSI 1: teks ber-link
        return '<a href="' + href + '" target="_blank" rel="noopener" ' +
            'class="comment-art-link fw-semibold">' + label + '</a>';
    }

    /*
     * applyLinkCards(html, links, siteName)
     * html  : HTML hasil escape (innerHTML .card-text ATAU preview editor)
     * links : map slug -> {title, thumb}
     * Urutan: token di-stash dulu ke placeholder agar URL di dalamnya tidak
     * tertelan URL_RE, lalu URL polos di-upgrade otomatis, lalu token dipulihkan.
     */
    function applyLinkCards(html, links, siteName) {
        links = links || {};
        siteName = escapeAttr(siteName || 'MPC1');
        var stashed = [];

        // 1. Stash token -> placeholder
        html = String(html).replace(TOKEN_RE, function (full, kind, url) {
            stashed.push({ kind: kind, url: url });
            return PLACE_PREFIX + (stashed.length - 1) + '@@';
        });

        // 2. URL polos -> otomatis (thumb ? card : link)
        html = html.replace(URL_RE, function (full, base, slug) {
            var info = links[slug];
            if (!info || !info.title) return full;
            return buildCard(full, info, siteName, 'auto');
        });

        // 3. Pulihkan token sesuai varian pilihan
        html = html.replace(new RegExp(PLACE_PREFIX + '(\\d+)@@', 'g'), function (ph, i) {
            var t = stashed[Number(i)];
            if (!t) return ph;
            var slug = slugOf(t.url);
            var info = slug ? links[slug] : null;
            if (!info || !info.title) return escapeAttr(t.url); // slug tak dikenal -> URL polos
            return buildCard(t.url, info, siteName, t.kind);
        });

        return html;
    }

    // Render komentar (publik + admin modal): kumpulkan slug -> 1 fetch -> apply
    function upgrade(scope, cfg) {
        cfg = cfg || {};
        var apiBase = cfg.apiBase || '/api/articles.php?action=';
        var token = cfg.token || '';
        var siteName = cfg.siteName || 'MPC1';

        var slugs = [];
        var nodes = (scope || document).querySelectorAll('.card-text');
        nodes.forEach(function (el) {
            var found = collectSlugs(el.textContent);
            if (found.length) {
                found.forEach(function (s) { if (slugs.indexOf(s) === -1) slugs.push(s); });
                el.setAttribute('data-artlink', '1');
            }
        });
        if (!slugs.length) return;

        var url = apiBase + 'resolveArticleLinks&slugs=' + encodeURIComponent(slugs.join(',')) +
            '&token=' + encodeURIComponent(token);
        fetch(url)
            .then(function (r) { return r.json(); })
            .then(function (res) {
                var links = (res && res.links) || {};
                (scope || document).querySelectorAll('.card-text[data-artlink]').forEach(function (el) {
                    el.innerHTML = applyLinkCards(el.innerHTML, links, siteName);
                    el.removeAttribute('data-artlink');
                });
            })
            .catch(function () { /* gagal resolusi: URL tampil apa adanya */ });
    }

    /* ============================================================
     * EDITOR KOMENTAR (ala Quora): popup floating + preview live
     * ============================================================ */

    function buildMenu() {
        var menu = document.createElement('div');
        menu.className = 'comment-link-menu';
        menu.style.display = 'none';
        menu.innerHTML =
            '<div class="comment-link-menu-title">URL artikel terdeteksi &mdash; pilih tampilan:</div>' +
            '<button type="button" class="comment-link-opt" data-opt="artikel">' +
            '<span class="opt-badge">1</span> Teks ber-link <small>MPC1 - Judul Artikel</small></button>' +
            '<button type="button" class="comment-link-opt" data-opt="artikel-card">' +
            '<span class="opt-badge">2</span> Gambar + Teks <small>thumbnail + MPC1 - Judul</small></button>' +
            '<button type="button" class="comment-link-opt comment-link-opt-plain" data-opt="plain">Biarkan URL apa adanya</button>';
        return menu;
    }

    function initCommentEditor(textarea, cfg) {
        if (!textarea || textarea.getAttribute('data-artlink-init')) return;
        textarea.setAttribute('data-artlink-init', '1');
        cfg = cfg || {};
        var apiBase = cfg.apiBase || '/api/articles.php?action=';
        var token = cfg.token || '';
        var siteName = cfg.siteName || 'MPC1';

        var menu = buildMenu();
        document.body.appendChild(menu);
        var currentUrl = null;
        var currentLinks = {};
        var previewTimer = null;

        // Preview live di bawah textarea
        var preview = document.createElement('div');
        preview.className = 'comment-link-preview';
        preview.style.display = 'none';
        textarea.parentNode.insertBefore(preview, textarea.nextSibling);

        function showMenu() {
            var r = textarea.getBoundingClientRect();
            menu.style.left = Math.round(r.left + window.scrollX) + 'px';
            menu.style.top = Math.round(r.bottom + window.scrollY + 4) + 'px';
            menu.style.display = 'block';
        }
        function hideMenu() { menu.style.display = 'none'; }

        // Cari URL /artikel/<slug> polos (belum ber-token) terakhir di textarea
        function findPlainUrl() {
            var text = textarea.value;
            var stashed = [];
            text = text.replace(TOKEN_RE, function (full) {
                stashed.push(full);
                return PLACE_PREFIX + (stashed.length - 1) + '@@';
            });
            var m, last = null;
            URL_RE.lastIndex = 0;
            while ((m = URL_RE.exec(text)) !== null) last = m[0];
            return last;
        }

        function applyToken(kind) {
            if (!currentUrl) { hideMenu(); return; }
            var tokenStr = '[[' + kind + ':' + currentUrl + ']]';
            textarea.value = textarea.value.split(currentUrl).join(tokenStr);
            hideMenu();
            refreshPreview();
            textarea.focus();
        }

        menu.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('.comment-link-opt') : null;
            if (!btn) return;
            var opt = btn.getAttribute('data-opt');
            if (opt === 'artikel') applyToken('artikel');
            else if (opt === 'artikel-card') applyToken('artikel-card');
            else hideMenu(); // plain: URL tetap (auto-render seperti sebelumnya)
        });

        document.addEventListener('click', function (e) {
            if (menu.style.display === 'none') return;
            if (menu.contains(e.target) || e.target === textarea) return;
            hideMenu();
        });
        textarea.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') hideMenu();
        });

        // Paste -> cek URL artikel -> tampilkan popup (ala Quora)
        textarea.addEventListener('paste', function () {
            setTimeout(function () {
                var url = findPlainUrl();
                if (!url) { hideMenu(); return; }
                currentUrl = url;
                showMenu();
            }, 60);
        });

        function resolveLinks(slugs) {
            var url = apiBase + 'resolveArticleLinks&slugs=' + encodeURIComponent(slugs.join(',')) +
                '&token=' + encodeURIComponent(token);
            return fetch(url)
                .then(function (r) { return r.json(); })
                .then(function (res) { return (res && res.links) || {}; })
                .catch(function () { return {}; });
        }

        function refreshPreview() {
            var text = textarea.value;
            var slugs = collectSlugs(text);
            var proceed = function () {
                var esc = String(text).replace(/[<>&"]/g, function (c) {
                    return { '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[c];
                }).replace(/\n/g, '<br>');
                var html = applyLinkCards(esc, currentLinks, siteName);
                if (!text.trim()) {
                    preview.style.display = 'none';
                    preview.innerHTML = '';
                    return;
                }
                preview.innerHTML = html;
                preview.style.display = 'block';
            };
            if (!slugs.length) {
                currentLinks = {};
                proceed();
                return;
            }
            resolveLinks(slugs).then(function (links) {
                currentLinks = links;
                proceed();
            });
        }

        // Input -> preview live (debounce 400ms)
        textarea.addEventListener('input', function () {
            hideMenu();
            if (previewTimer) clearTimeout(previewTimer);
            previewTimer = setTimeout(refreshPreview, 400);
        });

        // Preview awal
        refreshPreview();
    }

    window.upgradeCommentArticleLinks = upgrade;
    window.CommentLinkEditor = {
        init: initCommentEditor,
        _applyLinkCards: applyLinkCards
    };
})();
