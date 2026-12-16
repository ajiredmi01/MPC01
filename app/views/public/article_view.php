<?php
// app/views/public/article_view.php
$controller = $this;
$article = $this->article;
$slug = $this->slug;
$breadcrumb = $this->breadcrumb ?? []; // dari controller
$is_search = $this->is_search ?? false;
$query = $this->query ?? '';

// Get API token - untuk halaman publik, selalu gunakan PUBLIC_API_TOKEN (didefinisikan di config/config.php)
$apiToken = PUBLIC_API_TOKEN;

// ------------------------------------------------------------------
// GENERATOR KOMENTAR: KHUSUS DEVELOPMENT (server-side gate)
// Tombol "acak semua input" hanya dirender bila ada SESI LOGIN dari
// akun yang dipilih admin web (allowlist, termasuk admin).
// Daftar akun: config/comment_generator_allowlist.php
// ------------------------------------------------------------------
$commentGenAllowlist = @include APP_PATH . '/config/comment_generator_allowlist.php';
if (!is_array($commentGenAllowlist) || !$commentGenAllowlist) {
    // Fallback aman bila file allowlist hilang/tidak valid: hanya admin web
    $commentGenAllowlist = ['admin@mpc1.local'];
}
$commentGenAllowlist = array_map(function ($e) { return strtolower(trim((string)$e)); }, $commentGenAllowlist);
$commentGenEmail = isset($_SESSION['_user']['user_email']) ? strtolower(trim((string)$_SESSION['_user']['user_email'])) : '';
$canUseCommentGenerator = !empty($_SESSION['_user']['logged_in'])
    && $commentGenEmail !== ''
    && in_array($commentGenEmail, $commentGenAllowlist, true);

// RENDER MARKDOWN PAKAI PHP (Parsedown)
require_once APP_PATH . '/app/lib/Parsedown.php'; // v1.7.4
$parsedown = new Parsedown();
$parsedown->setSafeMode(true);

// SUDAH DIPARSE WIKI LINK DI CONTROLLER → LANGSUNG MARKDOWN
// Ambil konten artikel DULU (fix: $htmlContent sebelumnya dipakai sebelum didefinisikan
// -> Warning "Undefined variable" + Deprecated preg_replace(null) di PHP 8).
$htmlContent = remove_hidden_content($article['content']);

// Link menuju file gambar [alt](src) → gambar ![alt](src), konsisten dengan
// renderDetailMarkdown (detail-link.js) di preview editor & modal detail admin.
$htmlContent = preg_replace(
    '/(?<!!)\[([^\]\n]+)\]\(([^)\s]+?\.(?:png|jpe?g|gif|webp|svg|bmp|avif|ico)(?:\?[^)\s]*)?)\)/i',
    '![$1]($2)',
    $htmlContent
);

$htmlContent = $parsedown->text($htmlContent);

// ==== BLOK ```erm: diagram relasi entitas (sama seperti preview editor JS) ====
if (!function_exists('erm_build_html')) {
	function erm_esc_html($t) {
		return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8');
	}
	function erm_build_html($d) {
		if (empty($d['main']) && empty($d['related'])) return '';
		$h = '<div class="erm">';
		if ($d['title'] !== '') $h .= '<div class="erm-title">' . erm_esc_html($d['title']) . '</div>';
		if (!empty($d['main'])) {
			$h .= '<div class="erm-main"><div class="erm-card erm-card-main"><div class="erm-name">' . erm_esc_html($d['main']) . '</div>';
			if (!empty($d['fields'])) {
				$h .= '<ul class="erm-fields">';
				foreach ($d['fields'] as $f) $h .= '<li>' . erm_esc_html($f) . '</li>';
				$h .= '</ul>';
			}
			$h .= '</div></div>';
		}
		if ($d['note'] !== '') {
			$h .= '<div class="erm-connector"><span class="erm-stem"></span><span class="erm-note">' . erm_esc_html($d['note']) . '</span></div>';
		}
		if (!empty($d['related'])) {
			$h .= '<div class="erm-bus"></div><div class="erm-grid">';
			foreach ($d['related'] as $r) {
				$h .= '<div class="erm-card erm-card-rel"><div class="erm-name">' . erm_esc_html($r['name']) . '</div>';
				if ($r['desc'] !== '') $h .= '<div class="erm-desc">' . erm_esc_html($r['desc']) . '</div>';
				$h .= '</div>';
			}
			$h .= '</div>';
		}
		$h .= '</div>';
		return $h;
	}
	function erm_parse($src) {
		$d = array('title' => '', 'note' => '', 'main' => null, 'fields' => array(), 'related' => array());
		foreach (preg_split('/\r?\n/', (string)$src) as $raw) {
			$line = trim($raw);
			if ($line === '') continue;
			if (preg_match('/^title\s*:\s*(.+)$/i', $line, $m)) { $d['title'] = trim($m[1]); continue; }
			if (preg_match('/^note\s*:\s*(.+)$/i', $line, $m)) { $d['note'] = trim($m[1]); continue; }
			if (preg_match('/^[-*]\s+(.+)$/', $line, $m)) { $d['fields'][] = trim(str_replace('**', '', $m[1])); continue; }
			if ($d['main'] === null) { $d['main'] = trim(str_replace('**', '', ltrim($line, '# '))); continue; }
			$parts = explode('|', $line, 2);
			$d['related'][] = array(
				'name' => trim(str_replace('**', '', $parts[0])),
				'desc' => isset($parts[1]) ? trim(str_replace('**', '', $parts[1])) : ''
			);
		}
		return $d;
	}
}
$htmlContent = preg_replace_callback(
	'/<pre><code class="(?:language-)?erm[^"]*">([\s\S]*?)<\/code><\/pre>/',
	function ($m) {
		$raw = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$built = erm_build_html(erm_parse($raw));
		return $built !== '' ? $built : $m[0];
	},
	$htmlContent
);
// $htmlContent = $article['content'];

// TAMBAH KELAS LINK
$htmlContent = str_replace('<a ', '<a class="text-primary fw-medium" ', $htmlContent);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($article['title']) ?> - MPC1</title>
    <meta name="description" content="<?= substr(strip_tags($htmlContent), 0, 160) ?>">
    <link rel="canonical" href="<?= BASE_URL ?>artikel/<?= $slug ?>">
    <!-- Contoh URL artikel detail: http://192.168.0.100:8897/artikel/linux-security-modules-lsm -->
    <link href="<?= ASSETS_URL ?>css/articles.css" rel="stylesheet">
    <link href="<?= ASSETS_URL ?>css/related-articles.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- KaTeX + Auto Render: formula matematika pada konten artikel -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.10/dist/katex.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.10/dist/katex.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.10/dist/contrib/auto-render.min.js"></script>
    <!-- Upgrade link gambar tanpa ekstensi (mis. images.openai.com, unsplash) menjadi <img> -->
    <script defer src="<?= ASSETS_URL ?>js/md-image-link.js?v=<?= time() ?>"></script>
    <?php if (!empty($canUseCommentGenerator)): // generator komentar: hanya akun allowlist (development) ?>
    <script defer src="<?= ASSETS_URL ?>js/comment-generator.js?v=<?= time() ?>"></script>
    <script defer src="<?= ASSETS_URL ?>js/comment-link-card.js?v=<?= time() ?>"></script>
    <?php endif; ?>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            var target = document.querySelector(".article-content");
            if (typeof renderMathInElement === "function" && target) {
                renderMathInElement(target, {
                    delimiters: [
                        {left: "$$", right: "$$", display: true},
                        {left: "\\[", right: "\\]", display: true},
                        {left: "\\(", right: "\\)", display: false}
                    ],
                    throwOnError: false,
                    errorColor: "#cc0000",
                    strict: false
                });
            }
        });
    </script>
</head>
<body class="bg-light">

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>">MPC1</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>artikel">Kembali</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- BREADCRUMB & SEARCH (dibawah navbar) -->
    <div class="bg-white border-bottom">
        <div class="container py-3">
            <!-- BREADCRUMB -->
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb mb-0">
                    <?php foreach ($breadcrumb as $i => $crumb): ?>
                        <li class="breadcrumb-item <?= $crumb['url'] ? '' : 'active' ?>">
                            <?php if ($crumb['url']): ?>
                                <a href="<?= $crumb['url'] ?>"><?= htmlspecialchars($crumb['text']) ?></a>
                            <?php else: ?>
                                <?= htmlspecialchars($crumb['text']) ?>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </nav>

            <!-- SEARCH -->
            <form method="GET" action="<?= BASE_URL ?>artikel">
                <div class="input-group input-group-sm">
                    <input type="text" 
                           name="search" 
                           class="form-control" 
                           placeholder="<?= $is_search ? 'Cari lagi...' : 'Cari artikel...' ?>" 
                           value="<?= $is_search ? htmlspecialchars($query) : '' ?>" 
                           required>
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-search"></i> Cari
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <article class="bg-white p-5 rounded shadow">
                    <h1 class="display-5 fw-bold mb-4"><?= htmlspecialchars($article['title']) ?></h1>
                    <p class="text-muted mb-4">
                        <small>
                            <i class="bi bi-calendar"></i> <?= date('d F Y, H:i', strtotime($article['date_add'])) ?>
                            &nbsp; | &nbsp;
                            <i class="bi bi-eye"></i> <?= $article['views'] ?> views
                        </small>
                    </p>
                    <hr>
                    <div class="article-content lh-lg">
                        <?= $htmlContent ?>
                    </div>

                    <?php
                    // TOOLBAR COPY/UNDUH + VOTING PEMBACA (statistik perkembangan artikel)
                    $isLoggedIn = !empty($_SESSION['_user']['logged_in']);
                    $currentUserId = $isLoggedIn ? (int)($_SESSION['_user']['user_id'] ?? 0) : 0;
                    ?>
                    <hr class="mt-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="btn-group btn-group-sm" role="group" aria-label="Bagikan konten">
                            <button type="button" id="btnCopyMd" class="btn btn-outline-secondary" title="Salin seluruh konten sebagai markdown">
                                <i class="bi bi-clipboard"></i> Copy Markdown
                            </button>
                            <button type="button" id="btnDownloadMd" class="btn btn-outline-secondary" title="Unduh konten sebagai file .md">
                                <i class="bi bi-filetype-md"></i> Unduh Markdown
                            </button>
                            <button type="button" id="btnDownloadPdf" class="btn btn-outline-secondary" title="Simpan sebagai PDF (via dialog cetak)">
                                <i class="bi bi-file-earmark-pdf"></i> Unduh PDF
                            </button>
                        </div>
                        <div id="voteBox" class="d-flex flex-wrap align-items-center gap-2" data-logged-in="<?= $isLoggedIn ? '1' : '0' ?>">
                            <span class="small text-muted">Nilai artikel ini:</span>
                            <button type="button" class="btn btn-sm vote-btn<?= $isLoggedIn ? '' : ' disabled' ?>" data-vote="benar" title="Konten akurat dan membantu">✅ Benar <span class="badge bg-success" id="voteBenar">0</span></button>
                            <button type="button" class="btn btn-sm vote-btn<?= $isLoggedIn ? '' : ' disabled' ?>" data-vote="meragukan" title="Perlu verifikasi lebih lanjut">🤔 Meragukan <span class="badge bg-warning text-dark" id="voteMeragukan">0</span></button>
                            <button type="button" class="btn btn-sm vote-btn<?= $isLoggedIn ? '' : ' disabled' ?>" data-vote="salah_total" title="Konten tidak akurat">❌ Salah Total <span class="badge bg-danger" id="voteSalah">0</span></button>
                        </div>
                    </div>
                    <?php if (!$isLoggedIn): ?>
                        <p class="small text-muted mt-2 mb-0"><i class="bi bi-info-circle"></i> <a href="<?= BASE_URL ?>login">Login</a> diperlukan untuk memberi penilaian. (1 penilaian per pengguna per artikel — dapat diubah)</p>
                    <?php endif; ?>
                    <div id="voteMessage" class="small mt-2" style="display:none;"></div>
                </article>

                <!-- RELATED ARTICLES SECTION -->
                <?php if (!empty($article['related'])): ?>
                <div class="bg-white p-5 rounded shadow mt-5">
                    <h3 class="fw-bold mb-4">
                        <i class="bi bi-link-45deg"></i> Artikel Terkait
                    </h3>
                    
                    <div id="relatedArticlesContainer" class="row g-3">
                        <p class="text-muted">Memuat artikel terkait...</p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- COMMENTS SECTION -->
                <div class="bg-white p-5 rounded shadow mt-5">
                    <h3 class="fw-bold mb-4"><i class="bi bi-chat-dots"></i> Komentar</h3>

                    <!-- DISPLAY APPROVED COMMENTS -->
                    <div id="commentsList" class="mb-5">
                        <p class="text-muted">Memuat komentar...</p>
                    </div>

                    <!-- COMMENT FORM -->
                    <?php if ($article['allow_comments'] == 1): ?>
                        <form id="commentForm" class="mt-5" data-cgen="<?= !empty($canUseCommentGenerator) ? '1' : '0' ?>">
                            <input type="hidden" id="commentParentId" name="parent_id" value="">
                            <h5 class="fw-bold mb-3" id="commentFormTitle">Tulis Komentar</h5>
                            <div id="replyingTo" class="alert alert-info mb-3" style="display:none;">
                                <i class="bi bi-reply"></i> Membalas komentar dari <strong id="replyingToName"></strong>
                                <button type="button" class="btn-close float-end" onclick="cancelReply()"></button>
                            </div>
                            <div class="mb-3">
                                <label for="commentName" class="form-label">Nama <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="commentName" name="name" required placeholder="Nama Anda">
                            </div>
                            <div class="mb-3">
                                <label for="commentEmail" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="commentEmail" name="email" required placeholder="email@example.com">
                            </div>
                            <div class="mb-3">
                                <label for="commentEditor" class="form-label">Komentar <span class="text-danger">*</span></label>
                                <!-- Textarea tersembunyi: penyimpan data editor kaya untuk FormData (name=content) -->
                                <textarea class="form-control d-none" id="commentContent" name="content" rows="4" placeholder="Tulis komentar Anda..."></textarea>
                                <!-- Editor kaya ala test3.html: toolbar B/I/U/Link + blok aktif + popup URL artikel -->
                                <div id="commentEditor" class="comment-rich-editor" contenteditable="true" data-placeholder="Tulis komentar Anda..."></div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send"></i> <span id="submitBtnText">Kirim Komentar</span>
                            </button>
                            <?php if (!empty($canUseCommentGenerator)): // DEV ONLY: sesi login akun allowlist ?>
                            <button type="button" id="btnGenComment" class="btn btn-outline-success ms-2" title="DEV ONLY — Mengisi nama, email, dan komentar secara acak dan relevan dengan artikel">
                                <i class="bi bi-dice-5"></i> Klik tombol untuk mengacak semua input
                            </button>
                            <?php endif; ?>
                            <div id="commentMessage" class="alert mt-3" style="display:none;"></div>
                        </form>
                    <?php else: ?>
                        <p class="alert alert-info"><i class="bi bi-info-circle"></i> Komentar tidak diizinkan untuk artikel ini.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        const articleId = <?= (int)$article['id'] ?>;
        const allowComments = <?= (int)$article['allow_comments'] ?>;
        const API_TOKEN = '<?= htmlspecialchars($apiToken) ?>';
        const BASE_URL = '<?= BASE_URL ?>';

        // Load comments when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadComments();
            loadRelatedArticles();
            
            // Attach form submit handler if comments are allowed
            if (allowComments === 1) {
                document.getElementById('commentForm').addEventListener('submit', submitComment);
                // Editor komentar kaya (ala test3.html): toolbar B/I/U/Link + paste URL artikel -> popup (ala Quora)
                if (window.CommentLinkEditor) {
                    window.CommentLinkEditor.init({
                        editor: document.getElementById('commentEditor'),
                        textarea: document.getElementById('commentContent'),
                        form: document.getElementById('commentForm'),
                        apiBase: `${BASE_URL}articletoken/?action=`,
                        token: API_TOKEN,
                        siteName: 'MPC1'
                    });
                }
            }
        });

        function loadComments() {
            fetch(`${BASE_URL}articletoken/?action=getComments&article_id=${articleId}&token=${API_TOKEN}`)
                .then(res => res.json())
                .then(data => {
                    const container = document.getElementById('commentsList');
                    if (!data.data || data.data.length === 0) {
                        container.innerHTML = '<p class="text-muted">Belum ada komentar. Jadilah yang pertama!</p>';
                        return;
                    }
                    
                    // Build comment tree
                    const tree = buildCommentTree(data.data);
                    container.innerHTML = renderCommentTree(tree, 0);
                    // URL /artikel/<slug> yang di-paste -> link card (teks / gambar+teks)
                    if (typeof window.upgradeCommentArticleLinks === 'function') {
                        window.upgradeCommentArticleLinks(container, {
                            apiBase: `${BASE_URL}articletoken/?action=`,
                            token: API_TOKEN,
                            siteName: 'MPC1'
                        });
                    }
                })
                .catch(err => {
                    document.getElementById('commentsList').innerHTML = '<p class="text-danger">Gagal memuat komentar</p>';
                });
        }

        // Build hierarchical tree from flat comments array
        function buildCommentTree(comments) {
            const map = {};
            const tree = [];
            
            // Create map
            comments.forEach(c => {
                c.children = [];
                map[c.id] = c;
            });
            
            // Build tree
            comments.forEach(c => {
                if (c.parent_id && map[c.parent_id]) {
                    map[c.parent_id].children.push(c);
                } else {
                    tree.push(c);
                }
            });
            
            return tree;
        }

        // Render comment tree with indentation
        function renderCommentTree(comments, level) {
            if (!comments || comments.length === 0) return '';
            
            let html = '';
            const maxIndent = 4;
            const actualLevel = Math.min(level, maxIndent);
            const marginLeft = actualLevel * 30;
            const isReply = level > 0;
            
            comments.forEach(comment => {
                const replyBtn = allowComments === 1 
                    ? `<button class="btn btn-sm btn-outline-primary reply-btn" onclick="replyTo(${comment.id}, '${escapeHtml(comment.name).replace(/'/g, "\\'")}')">
                        <i class="bi bi-reply"></i> Balas
                       </button>` 
                    : '';
                
                html += `
                    <div class="card mb-3 ${isReply ? 'border-start border-primary border-3' : ''}" style="margin-left: ${marginLeft}px;" data-comment-id="${comment.id}">
                        <div class="card-body py-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="card-subtitle mb-2">
                                        <strong class="text-primary">${escapeHtml(comment.name)}</strong>
                                        ${isReply ? '<span class="badge bg-info ms-2"><i class="bi bi-reply"></i> Balasan</span>' : ''}
                                    </h6>
                                    <small class="text-muted">
                                        <i class="bi bi-calendar3"></i> ${new Date(comment.date_add).toLocaleDateString('id-ID', {day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'})}
                                    </small>
                                </div>
                                ${replyBtn}
                            </div>
                            <p class="card-text mt-2 mb-0">${window.safeCommentHtml ? safeCommentHtml(comment.content) : escapeHtml(comment.content)}</p>
                        </div>
                    </div>
                `;
                
                // Render children
                if (comment.children && comment.children.length > 0) {
                    html += renderCommentTree(comment.children, level + 1);
                }
            });
            
            return html;
        }

        // Reply to a comment
        function replyTo(commentId, commentName) {
            document.getElementById('commentParentId').value = commentId;
            document.getElementById('commentFormTitle').innerHTML = '<i class="bi bi-reply"></i> Balas Komentar';
            document.getElementById('replyingTo').style.display = 'block';
            document.getElementById('replyingToName').textContent = commentName;
            document.getElementById('submitBtnText').textContent = 'Kirim Balasan';
            
            // Scroll to form
            document.getElementById('commentForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
            document.getElementById('commentContent').focus();
        }

        // Cancel reply mode
        function cancelReply() {
            document.getElementById('commentParentId').value = '';
            document.getElementById('commentFormTitle').innerHTML = 'Tulis Komentar';
            document.getElementById('replyingTo').style.display = 'none';
            document.getElementById('replyingToName').textContent = '';
            document.getElementById('submitBtnText').textContent = 'Kirim Komentar';
        }

        function submitComment(e) {
            e.preventDefault();
            
            const formData = new FormData(document.getElementById('commentForm'));
            const parentId = formData.get('parent_id') || null;
            const richContent = (formData.get('content') || '').replace(/<br\s*\/?>(\s|&nbsp;)*$/i, '').trim();
            if (!richContent) {
                const msgDiv0 = document.getElementById('commentMessage');
                msgDiv0.className = 'alert alert-danger';
                msgDiv0.innerHTML = '<i class="bi bi-exclamation-circle"></i> Komentar tidak boleh kosong';
                msgDiv0.style.display = 'block';
                setTimeout(() => { msgDiv0.style.display = 'none'; }, 5000);
                return;
            }
            const data = {
                article_id: articleId,
                parent_id: parentId ? parseInt(parentId) : null,
                name: formData.get('name'),
                email: formData.get('email'),
                content: richContent
            };

            fetch(`${BASE_URL}articletoken/?action=addComment&token=${API_TOKEN}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(result => {
                const msgDiv = document.getElementById('commentMessage');
                if (result.success) {
                    msgDiv.className = 'alert alert-success';
                    msgDiv.innerHTML = '<i class="bi bi-check-circle"></i> ' + (data.parent_id ? 'Balasan' : 'Komentar') + ' berhasil dikirim! Tunggu persetujuan admin.';
                    document.getElementById('commentForm').reset();
                    cancelReply(); // Reset reply mode
                    loadComments();
                } else {
                    msgDiv.className = 'alert alert-danger';
                    msgDiv.innerHTML = `<i class="bi bi-exclamation-circle"></i> ${result.error || 'Gagal mengirim'}`;
                }
                msgDiv.style.display = 'block';
                setTimeout(() => { msgDiv.style.display = 'none'; }, 5000);
            })
            .catch(err => {
                const msgDiv = document.getElementById('commentMessage');
                msgDiv.className = 'alert alert-danger';
                msgDiv.innerHTML = '<i class="bi bi-exclamation-circle"></i> Terjadi kesalahan';
                msgDiv.style.display = 'block';
            });
        }

        function loadRelatedArticles() {
            const relatedIds = '<?= htmlspecialchars($article['related'] ?? '') ?>';
            if (!relatedIds || relatedIds.trim() === '') {
                return; // No related articles
            }

            fetch(`${BASE_URL}articletoken/?action=getByIds&ids=${encodeURIComponent(relatedIds)}&token=${API_TOKEN}`)
                .then(res => res.json())
                .then(data => {
                    const container = document.getElementById('relatedArticlesContainer');
                    if (!data.articles || data.articles.length === 0) {
                        container.innerHTML = '<p class="text-muted">Tidak ada artikel terkait</p>';
                        return;
                    }

                    // Build related articles grid
                    let html = '';
                    data.articles.forEach(article => {
                        const title = escapeHtml(article.title);
                        const slug = article.slug || '';
                        const views = article.views || 0;
                        const date = new Date(article.date_add).toLocaleDateString('id-ID');
                        
                        html += `
                            <div class="col-md-6 col-lg-4">
                                <a href="${BASE_URL}artikel/${slug}" class="card h-100 text-decoration-none text-dark card-hover">
                                    <div class="card-body">
                                        <h6 class="card-title fw-bold mb-2">${title}</h6>
                                        <small class="text-muted d-block">
                                            <i class="bi bi-calendar"></i> ${date}
                                        </small>
                                        <small class="text-muted d-block">
                                            <i class="bi bi-eye"></i> ${views} views
                                        </small>
                                    </div>
                                    <div class="card-footer bg-light border-top-0">
                                        <small class="text-primary fw-medium">
                                            Baca selengkapnya <i class="bi bi-arrow-right"></i>
                                        </small>
                                    </div>
                                </a>
                            </div>
                        `;
                    });

                    container.innerHTML = html;
                })
                .catch(err => {
                    console.error('Error loading related articles:', err);
                    document.getElementById('relatedArticlesContainer').innerHTML = 
                        '<p class="text-danger">Gagal memuat artikel terkait</p>';
                });
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>

    <!-- Jalankan upgrade link-gambar di konten artikel publik -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.upgradeImageLinks === 'function') {
                window.upgradeImageLinks(document.querySelector('.article-content'));
            }
        });
    </script>

    <!-- Copy/Unduh konten + Voting pembaca (tercatat di statistik /articles) -->
    <script>
        (function () {
            const articleId = <?= (int)$article['id'] ?>;
            const rawMarkdown = <?= json_encode($article['content'] ?? '') ?>;
            const apiBase = (typeof BASE_URL !== 'undefined' ? BASE_URL : '/') + 'api/articles.php?action=';
            const pubToken = '<?= htmlspecialchars($apiToken) ?>';
            const isLoggedIn = document.getElementById('voteBox') &&
                document.getElementById('voteBox').dataset.loggedIn === '1';

            function logAction(action) {
                // 1 insert per aksi — jangan biarkan gagal mengganggu pengguna
                fetch(apiBase + 'logArticleAction&article_id=' + articleId + '&action_log=' + action + '&token=' + pubToken)
                    .catch(function () {});
            }

            // === COPY MARKDOWN ===
            const btnCopy = document.getElementById('btnCopyMd');
            if (btnCopy) btnCopy.addEventListener('click', function () {
                const done = function () {
                    logAction('copy_md');
                    btnCopy.innerHTML = '<i class="bi bi-check2"></i> Tersalin!';
                    setTimeout(function () { btnCopy.innerHTML = '<i class="bi bi-clipboard"></i> Copy Markdown'; }, 1500);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(rawMarkdown).then(done).catch(function () { fallbackCopy(); });
                } else { fallbackCopy(); }
                function fallbackCopy() {
                    const ta = document.createElement('textarea');
                    ta.value = rawMarkdown;
                    document.body.appendChild(ta);
                    ta.select();
                    try { document.execCommand('copy'); done(); } catch (e) {}
                    document.body.removeChild(ta);
                }
            });

            // === UNDUH MARKDOWN ===
            const btnMd = document.getElementById('btnDownloadMd');
            if (btnMd) btnMd.addEventListener('click', function () {
                const blob = new Blob([rawMarkdown], { type: 'text/markdown;charset=utf-8' });
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = (document.querySelector('h1') ? document.querySelector('h1').textContent.trim().replace(/[^a-z0-9]+/gi, '-').toLowerCase() : 'artikel') + '.md';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(a.href);
                logAction('download_md');
            });

            // === UNDUH PDF (via dialog cetak browser) ===
            const btnPdf = document.getElementById('btnDownloadPdf');
            if (btnPdf) btnPdf.addEventListener('click', function () {
                logAction('download_pdf');
                window.print();
            });

            // === VOTING (wajib login — divalidasi juga di server) ===
            const msg = document.getElementById('voteMessage');
            function showMsg(text, cls) {
                if (!msg) return;
                msg.className = 'small mt-2 ' + (cls || 'text-muted');
                msg.textContent = text;
                msg.style.display = 'block';
            }
            function applyVotes(data) {
                if (!data) return;
                document.getElementById('voteBenar').textContent = data.benar || 0;
                document.getElementById('voteMeragukan').textContent = data.meragukan || 0;
                document.getElementById('voteSalah').textContent = data.salah_total || 0;
                document.querySelectorAll('.vote-btn').forEach(function (b) {
                    b.classList.toggle('active', b.dataset.vote === data.my_vote);
                });
            }
            // Muat rekap vote saat halaman dibuka
            fetch(apiBase + 'getArticleVotes&article_id=' + articleId + '&token=' + pubToken)
                .then(function (r) { return r.json(); })
                .then(function (res) { if (res && res.success) applyVotes(res.data); })
                .catch(function () {});
            document.querySelectorAll('.vote-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!isLoggedIn) {
                        showMsg('Login diperlukan untuk memberi penilaian.', 'text-danger');
                        return;
                    }
                    btn.disabled = true;
                    fetch(apiBase + 'voteArticle&article_id=' + articleId + '&vote=' + encodeURIComponent(btn.dataset.vote) + '&token=' + pubToken)
                        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
                        .then(function (res) {
                            btn.disabled = false;
                            if (res.ok && res.j && res.j.success) {
                                applyVotes(res.j.data);
                                showMsg('Penilaian tersimpan. Terima kasih!', 'text-success');
                            } else if (res.j && res.j.need_login) {
                                showMsg('Sesi berakhir — login ulang untuk memberi penilaian.', 'text-danger');
                            } else {
                                showMsg((res.j && res.j.error) || 'Gagal menyimpan penilaian.', 'text-danger');
                            }
                        })
                        .catch(function () { btn.disabled = false; showMsg('Gagal terhubung ke server.', 'text-danger'); });
                });
            });
        })();
    </script>