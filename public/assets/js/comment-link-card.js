/*
 * Link card artikel di komentar (URL /artikel/<slug>) + RICH EDITOR komentar.
 *
 * RENDER (publik + admin modal) — upgrade(scope, cfg):
 *   OPSI 1 (tanpa thumbnail): teks ber-link  -> NAMAWEB - JUDUL ARTIKEL
 *   OPSI 2 (dengan thumbnail): gambar + teks -> {IMAGE THUMB} NAMAWEB - JUDUL ARTIKEL
 * Sumber pilihan:
 *   - HTML dari editor kaya (card/link sudah jadi elemen) -> dibiarkan apa adanya
 *   - URL polos -> otomatis (thumb ? Opsi 2 : Opsi 1)  [backward compat]
 *   - Token lama [[artikel:URL]] / [[artikel-card:URL]] tetap didukung
 * Slug tidak dikenal (bukan artikel situs ini) tampil sebagai URL biasa.
 *
 * RICH EDITOR (ala test3.html, hanya sisi publik):
 *   CommentLinkEditor.init({editor, textarea, form, apiBase, token, siteName})
 *   - contenteditable dengan toolbar B / I / U / Link
 *   - highlight blok aktif (gaya test3.html)
 *   - paste URL /artikel/<slug> -> popup floating ala Quora; pilihan LANGSUNG
 *     diterapkan di editor sebagai link/card sungguhan
 *   - sinkron editor.innerHTML -> textarea tersembunyi (#commentContent) agar
 *     FormData submit tetap berjalan; konten disanitasi whitelist di server.
 */
(function () {
    'use strict';

    // URL yang mengarah ke halaman artikel: .../artikel/<slug>
    var URL_RE = /(https?:\/\/[^\s<"]+)\/artikel\/([a-z0-9\-]+)/gi;
    // Link apa pun (internal / eksternal) di teks yang di-paste
    var ANY_URL_RE = /(https?:\/\/[^\s<"]+|www\.[^\s<"]+)/i;
    // Token lama: [[artikel:URL]] / [[artikel-card:URL]]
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
     * html  : HTML hasil escape (innerHTML .card-text)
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
     * RICH EDITOR KOMENTAR (contenteditable + toolbar + popup Quora)
     * ============================================================ */

    function buildMenu() {
        var menu = document.createElement('div');
        menu.className = 'comment-link-menu';
        menu.style.display = 'none';
        menu.innerHTML =
            '<div class="comment-link-menu-title">Link terdeteksi &mdash; pilih tampilan:</div>' +
            '<button type="button" class="comment-link-opt" data-opt="artikel">' +
            '<span class="opt-badge">1</span> Teks ber-link <small class="opt1-sub">MPC1 - Judul Artikel</small></button>' +
            '<button type="button" class="comment-link-opt comment-opt-card" data-opt="artikel-card">' +
            '<span class="opt-badge">2</span> Gambar + Teks <small>thumbnail + MPC1 - Judul</small></button>' +
            '<button type="button" class="comment-link-opt comment-link-opt-plain" data-opt="plain">Biarkan URL apa adanya</button>';
        return menu;
    }

    // Sesuaikan opsi popup dengan jenis URL yang di-paste:
    //  - URL artikel (/artikel/<slug>) : Opsi 1 teks ber-link judul + Opsi 2 gambar+teks
    //  - link lain (internal/eksternal): Opsi 1 teks ber-link (URL sbg teks), tanpa Opsi 2
    function configureMenu(menu, url) {
        var isArticle = !!slugOf(url);
        var cardBtn = menu.querySelector('.comment-opt-card');
        var sub = menu.querySelector('.opt1-sub');
        if (cardBtn) cardBtn.style.display = isArticle ? '' : 'none';
        if (sub) sub.textContent = isArticle ? 'MPC1 - Judul Artikel' : 'URL sebagai teks link';
    }

    function execCmd(cmd, val) {
        try { document.execCommand(cmd, false, val || null); } catch (e) { /* jsdom / tidak didukung */ }
    }

    // Ganti kemunculan pertama `text` di dalam editor dengan elemen HTML
    function replaceTextWithHtml(root, text, html) {
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null, false);
        var nodes = [], n;
        while ((n = walker.nextNode())) nodes.push(n);
        for (var i = 0; i < nodes.length; i++) {
            var node = nodes[i];
            var idx = node.nodeValue.indexOf(text);
            if (idx === -1) continue;
            var range = document.createRange();
            range.setStart(node, idx);
            range.setEnd(node, idx + text.length);
            range.deleteContents();
            var frag = range.createContextualFragment(html);
            range.insertNode(frag);
            return true;
        }
        return false;
    }

    // Highlight blok aktif (gaya test3.html)
    function getActiveBlock(editor) {
        var sel = window.getSelection ? window.getSelection() : null;
        if (!sel || !sel.rangeCount) return null;
        var node = sel.anchorNode;
        if (!node) return null;
        if (node.nodeType === Node.TEXT_NODE) node = node.parentElement;
        while (node && node.parentElement !== editor) node = node.parentElement;
        return (node && node.parentElement === editor) ? node : null;
    }

    function syncActiveBlock(editor) {
        editor.querySelectorAll(':scope > *.comment-active-block').forEach(function (el) {
            el.classList.remove('comment-active-block');
        });
        var target = getActiveBlock(editor);
        if (target && target !== editor) target.classList.add('comment-active-block');
    }

    var activeEditor = null; // instance editor terakhir (untuk API getHtml/setHtml/...)

    function initRichEditor(opts) {
        opts = opts || {};
        var editor = opts.editor;
        var textarea = opts.textarea;
        var form = opts.form || (editor && editor.closest ? editor.closest('form') : null);
        if (!editor || editor.getAttribute('data-rich-init')) return;
        editor.setAttribute('data-rich-init', '1');

        var apiBase = opts.apiBase || '/api/articles.php?action=';
        var token = opts.token || '';
        var siteName = opts.siteName || 'MPC1';
        var lastInstance = { editor: editor, textarea: textarea };

        // ---- Toolbar B / I / U / Link ----
        var toolbar = document.createElement('div');
        toolbar.className = 'comment-rich-toolbar';
        toolbar.innerHTML =
            '<button type="button" class="comment-rich-btn" data-cmd="bold" title="Tebal (Ctrl+B)"><b>B</b></button>' +
            '<button type="button" class="comment-rich-btn" data-cmd="italic" title="Miring (Ctrl+I)"><i>I</i></button>' +
            '<button type="button" class="comment-rich-btn" data-cmd="underline" title="Garis bawah (Ctrl+U)"><u>U</u></button>' +
            '<button type="button" class="comment-rich-btn comment-rich-btn-link" data-cmd="link" title="Sisipkan link"><i class="bi bi-link-45deg"></i> Link</button>';
        editor.parentNode.insertBefore(toolbar, editor);

        function makeLink() {
            var url = null;
            try { url = window.prompt('URL link:', 'https://'); } catch (e) { url = null; }
            if (!url) return;
            url = String(url).trim();
            if (!url || url === 'https://') return;
            if (!/^(https?:\/\/|mailto:|\/)/i.test(url)) url = 'https://' + url;
            editor.focus();
            var sel = window.getSelection ? window.getSelection() : null;
            if (!sel || sel.rangeCount === 0 || sel.isCollapsed) {
                // Tidak ada seleksi: sisipkan teks link = URL
                execCmd('insertHTML', '<a href="' + escapeAttr(url) + '" target="_blank" rel="noopener">' + escapeAttr(url) + '</a>&nbsp;');
            } else {
                execCmd('createLink', url);
            }
            syncTextarea();
        }

        toolbar.addEventListener('mousedown', function (e) {
            // Cegah editor kehilangan fokus/caret saat klik tombol
            if (e.target.closest && e.target.closest('button')) e.preventDefault();
        });
        toolbar.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('.comment-rich-btn') : null;
            if (!btn) return;
            var cmd = btn.getAttribute('data-cmd');
            if (cmd === 'link') makeLink();
            else if (cmd) { editor.focus(); execCmd(cmd); syncTextarea(); }
        });

        // ---- Highlight blok aktif ----
        var NAV_KEYS = ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'Home', 'End', 'Enter'];
        editor.addEventListener('keyup', function (e) {
            if (NAV_KEYS.indexOf(e.key) !== -1) syncActiveBlock(editor);
        });
        editor.addEventListener('click', function () { syncActiveBlock(editor); });
        editor.addEventListener('focus', function () { syncActiveBlock(editor); });
        editor.addEventListener('blur', function () {
            editor.querySelectorAll(':scope > *.comment-active-block').forEach(function (el) {
                el.classList.remove('comment-active-block');
            });
        });

        // ---- Sinkronisasi ke textarea tersembunyi (FormData submit) ----
        function syncTextarea() {
            if (textarea) textarea.value = editor.innerHTML;
        }

        editor.addEventListener('input', syncTextarea);

        // form.reset() (setelah komentar terkirim) -> kosongkan editor juga
        if (form) {
            form.addEventListener('reset', function () {
                setTimeout(function () {
                    editor.innerHTML = '';
                    syncTextarea();
                }, 0);
            });
        }

        // ---- Paste: selalu teks polos (deterministik, siap dideteksi popup) ----
        var menu = buildMenu();
        document.body.appendChild(menu);
        var pendingUrl = null;

        function showMenu() {
            var r = editor.getBoundingClientRect();
            menu.style.left = Math.round(r.left + window.scrollX) + 'px';
            menu.style.top = Math.round(r.bottom + window.scrollY + 4) + 'px';
            menu.style.display = 'block';
        }
        function hideMenu() { menu.style.display = 'none'; }

        function insertPlainAtCaret(text) {
            editor.focus();
            var sel = window.getSelection ? window.getSelection() : null;
            var hasCaret = !!(sel && sel.rangeCount > 0);
            var done = false;
            if (hasCaret) {
                try { done = document.execCommand('insertText', false, text); } catch (e) { done = false; }
            }
            if (!done) {
                // Fallback: sisipkan text node di posisi caret / di akhir editor
                if (hasCaret) {
                    var range = sel.getRangeAt(0);
                    range.deleteContents();
                    range.insertNode(document.createTextNode(text));
                } else {
                    editor.appendChild(document.createTextNode(text));
                }
            }
        }

        function resolveLinks(slugs) {
            var url = apiBase + 'resolveArticleLinks&slugs=' + encodeURIComponent(slugs.join(',')) +
                '&token=' + encodeURIComponent(token);
            return fetch(url)
                .then(function (r) { return r.json(); })
                .then(function (res) { return (res && res.links) || {}; })
                .catch(function () { return {}; });
        }

        function applyOption(opt) {
            hideMenu();
            var url = pendingUrl;
            pendingUrl = null;
            if (!url || opt === 'plain') { syncTextarea(); return; }
            var slug = slugOf(url);
            // Link non-artikel (halaman internal lain / eksternal):
            // Opsi 1 = jadikan teks ber-link biasa (URL sebagai teks anchor)
            if (!slug) {
                if (opt === 'artikel-card') { syncTextarea(); return; }
                var href = /^https?:\/\//i.test(url) ? url : 'https://' + url;
                var html = '<a href="' + escapeAttr(href) + '" target="_blank" rel="noopener">' +
                    escapeAttr(url) + '</a>';
                replaceTextWithHtml(editor, url, html);
                syncTextarea();
                return;
            }
            resolveLinks([slug]).then(function (links) {
                var info = links[slug];
                if (!info || !info.title) { syncTextarea(); return; } // slug tak dikenal: biarkan URL polos
                var html = buildCard(url, info, siteName, opt);
                replaceTextWithHtml(editor, url, html);
                syncTextarea();
            });
        }

        menu.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('.comment-link-opt') : null;
            if (!btn) return;
            applyOption(btn.getAttribute('data-opt'));
        });
        document.addEventListener('click', function (e) {
            if (menu.style.display === 'none') return;
            if (menu.contains(e.target) || editor.contains(e.target)) return;
            hideMenu();
        });
        editor.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') hideMenu();
        });

        editor.addEventListener('paste', function (e) {
            var clip = e.clipboardData || (window.clipboardData || null);
            var text = clip && clip.getData ? clip.getData('text/plain') : null;
            if (text == null) return; // biarkan default (mis. paste gambar)
            e.preventDefault();
            insertPlainAtCaret(text);
            syncTextarea();

            // Deteksi link apa pun (artikel / internal lain / eksternal) -> popup ala Quora
            var m = URL_RE.exec(text) || ANY_URL_RE.exec(text);
            URL_RE.lastIndex = 0;
            if (m) {
                pendingUrl = m[0];
                configureMenu(menu, pendingUrl);
                showMenu();
            } else {
                hideMenu();
            }
        });

        // ---- State awal ----
        syncTextarea();
        activeEditor = lastInstance;
        return lastInstance;
    }

    // ---- API publik (dipakai view, generator komentar & submit) ----
    window.CommentLinkEditor = {
        init: initRichEditor,
        _applyLinkCards: applyLinkCards,
        getHtml: function () { return activeEditor ? activeEditor.editor.innerHTML : ''; },
        setHtml: function (html) {
            if (!activeEditor) return;
            activeEditor.editor.innerHTML = String(html == null ? '' : html);
            if (activeEditor.textarea) activeEditor.textarea.value = activeEditor.editor.innerHTML;
        },
        isEmpty: function () {
            if (!activeEditor) return true;
            var ed = activeEditor.editor;
            return ed.textContent.replace(/\u00a0/g, ' ').trim() === '' && !ed.querySelector('img, a');
        },
        focus: function () { if (activeEditor) activeEditor.editor.focus(); }
    };
    window.CommentRichEditor = window.CommentLinkEditor;

    /* ============================================================
     * KONTEN KOMENTAR AMAN UNTUK DITAMPILKAN (publik + admin modal)
     * - Konten baru: HTML tersanitasi whitelist di server (ArticleService::sanitizeCommentHtml)
     * - Konten lama : tersimpan ter-escape (htmlspecialchars era textarea) sehingga tampil
     *                 sebagai tag mentah. Deteksi: tanpa tag mentah tapi berisi entitas HTML
     *                 -> decode dulu, lalu sanitasi klien (jaga-jaga tag berbahaya tersembunyi).
     * ============================================================ */

    function decodeEntities(s) {
        var t = document.createElement('textarea');
        t.innerHTML = s;
        return t.value;
    }

    // Sanitasi klien: whitelist tag + atribut (paralel dengan server-side)
    function sanitizeClientHtml(html) {
        var container = document.createElement('div');
        container.innerHTML = html;
        var ALLOWED = { B: 1, STRONG: 1, I: 1, EM: 1, U: 1, A: 1, BR: 1, P: 1, DIV: 1, SPAN: 1, IMG: 1 };
        var ATTRS = {
            A: ['href', 'target', 'rel', 'class'],
            IMG: ['src', 'alt', 'class', 'loading', 'width', 'height'],
            common: ['class']
        };

        (function walk(node) {
            Array.prototype.slice.call(node.children || []).forEach(function (el) {
                walk(el);
                var tag = el.tagName;
                if (!ALLOWED[tag]) {
                    // unwrap: pertahankan isi, buang tag-nya
                    while (el.firstChild) el.parentNode.insertBefore(el.firstChild, el);
                    el.parentNode.removeChild(el);
                    return;
                }
                var allow = ATTRS[tag] ? ATTRS[tag].concat(ATTRS.common) : ATTRS.common;
                Array.prototype.slice.call(el.attributes).forEach(function (attr) {
                    var n = attr.name.toLowerCase();
                    var drop = allow.indexOf(n) === -1 || n.indexOf('on') === 0;
                    if (!drop && (n === 'href' || n === 'src')) {
                        var v = String(attr.value).trim();
                        var ok = /^(https?:\/\/|\/|#|mailto:)/i.test(v) ||
                            (n === 'src' && /^data:image\//i.test(v));
                        if (!ok) drop = true;
                    }
                    if (drop) el.removeAttribute(attr.name);
                });
                if (tag === 'A' && el.getAttribute('target')) el.setAttribute('rel', 'noopener');
            });
        })(container);

        return container.innerHTML;
    }

    function safeCommentHtml(content) {
        var html = String(content == null ? '' : content);
        // Konten lama (tersimpan ter-escape): tidak ada tag mentah, tapi ada entitas HTML
        if (!/[<>]/.test(html) && /&(lt|gt|quot|#0?39|amp);/i.test(html)) {
            html = decodeEntities(html);
        }
        return sanitizeClientHtml(html);
    }
    window.safeCommentHtml = safeCommentHtml;

    window.upgradeCommentArticleLinks = upgrade;
})();
