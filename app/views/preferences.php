<?php
// app/views/preferences.php — Halaman Preferensi
// - Versi editor        : Versi 1 (standar) / Versi 2 (gaya diagnosa) / Versi 3 (gaya diagnosa penuh)
// - Ukuran font editor  : slider 12-20px (bawaan bila tidak diatur)
// - Simpan lanjut edit  : setelah simpan artikel, modal tetap terbuka untuk lanjut mengedit
// Disimpan di localStorage (mdV2, mdV3, mdFontSize, mdSaveContinue) dan dibaca ulang oleh
// markdown-editor.js / articles.js saat modal editor dibuka.

// === GENERATOR KOMENTAR (DEV ONLY): seksi pengaturan hanya untuk akun allowlist ===
$prefGenAllowlist = @include APP_PATH . '/config/comment_generator_allowlist.php';
if (!is_array($prefGenAllowlist) || !$prefGenAllowlist) {
    $prefGenAllowlist = ['admin@mpc1.local']; // fallback sama dengan article_view.php
}
$prefGenAllowlist = array_map(function ($e) { return strtolower(trim((string)$e)); }, $prefGenAllowlist);
$prefGenEmail = strtolower(trim((string)($_SESSION['_user']['user_email'] ?? '')));
$canManageGenerator = $prefGenEmail !== '' && in_array($prefGenEmail, $prefGenAllowlist, true);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preferensi - <?= htmlspecialchars($_SESSION['_user']['user_name'] ?? '') ?></title>
    <?php if (IS_OFF === 0): ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php else: ?>
        <link rel="stylesheet" href="<?= ASSETS_URL ?>/offline/bootstrap.min.css?v=<?= time() ?>">
        <link rel="stylesheet" href="<?= ASSETS_URL ?>/offline/bootstrap-icons.min.css?v=<?= time() ?>">
        <script src="<?= ASSETS_URL ?>/offline/jquery.min.js"></script>
        <script src="<?= ASSETS_URL ?>/offline/bootstrap.bundle.min.js"></script>
    <?php endif; ?>
    <style>
        .pref-sample {
            font-family: monospace;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 10px 12px;
            background: #f8f9fa;
            white-space: pre-wrap;
            overflow-wrap: break-word;
        }
    </style>
</head>
<body>
    <?php require_once APP_PATH . '/app/views/navbar.php'; ?>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-gear"></i> Preferensi</h5>
                    </div>
                    <div class="card-body">

                        <!-- === VERSI EDITOR === -->
                        <h6 class="mt-1 mb-2"><i class="bi bi-columns-gap"></i> Versi Editor</h6>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="prefEditorVersion" id="prefVersion1" value="1">
                            <label class="form-check-label" for="prefVersion1">
                                Versi 1 <span class="text-muted small">&mdash; standar: modal-body yang menggulung preview</span>
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="prefEditorVersion" id="prefVersion2" value="2">
                            <label class="form-check-label" for="prefVersion2">
                                Versi 2 <span class="text-muted small">&mdash; gaya diagnosa: panel preview menggulung dirinya sendiri</span>
                            </label>
                        </div>
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="radio" name="prefEditorVersion" id="prefVersion3" value="3">
                            <label class="form-check-label" for="prefVersion3">
                                Versi 3 <span class="text-muted small">&mdash; gaya diagnosa penuh: split 50/50, tipografi diagnosa, tanpa distraksi</span>
                            </label>
                        </div>
                        <div class="text-muted small mb-3">Berlaku untuk modal EDIT dan CREATE artikel. Tombol "Versi 2" / "Versi 3" di header modal tetap bisa mengganti sementara.</div>

                        <hr>

                        <!-- === UKURAN FONT EDITOR === -->
                        <h6 class="mb-2"><i class="bi bi-type"></i> Ukuran Font Editor</h6>
                        <div class="d-flex align-items-center gap-3">
                            <input type="range" class="form-range flex-grow-1" id="prefFontSize" min="12" max="20" step="1" value="14">
                            <span class="badge bg-secondary" id="prefFontSizeLabel" style="min-width:52px;">14 px</span>
                        </div>
                        <div class="pref-sample mt-2" id="prefFontSample">## Contoh tampilan editor

Paragraf contoh untuk menilai kenyamanan ukuran huruf pada kolom editor markdown. Baris ini sengaja dibuat cukup panjang agar terlihat bagaimana teks melipat pada ukuran font yang dipilih.</div>
                        <div class="text-muted small mt-2">Berlaku untuk kolom editor di modal EDIT dan CREATE artikel.</div>

                        <hr>

                        <!-- === SIMPAN LANJUT EDIT === -->
                        <h6 class="mb-2"><i class="bi bi-pencil-square"></i> Setelah Simpan Artikel</h6>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="prefSaveContinue">
                            <label class="form-check-label" for="prefSaveContinue">
                                Simpan artikel lalu lanjut edit
                            </label>
                        </div>
                        <div class="text-muted small mt-1">
                            Bila dicentang: setelah klik Simpan, modal tetap terbuka untuk melanjutkan
                            mengedit (artikel baru langsung terbuka di mode Edit). Bila tidak: perilaku
                            lama (modal ditutup setelah simpan).
                        </div>

<?php if (!empty($canManageGenerator)): ?>
                        <hr>

                        <!-- === GENERATOR KOMENTAR (DEV ONLY): ALLOWLIST AKUN === -->
                        <h6 class="mb-1"><i class="bi bi-dice-5 text-success"></i> Generator Komentar <span class="badge bg-warning text-dark">DEV ONLY</span></h6>
                        <div class="text-muted small mb-2">
                            Tombol <em>“Klik tombol untuk mengacak semua input”</em> di form komentar halaman publik hanya
                            tampil untuk akun yang terdaftar di daftar berikut. Akun tanpa login tidak pernah mendapat tombol generator.
                            Sumber: <code>config/comment_generator_allowlist.php</code>.
                        </div>
                        <div id="genAllowlistList" class="d-flex flex-wrap gap-1 mb-2"></div>
                        <div class="input-group input-group-sm">
                            <input type="email" class="form-control" id="genAllowlistInput" placeholder="email@contoh.com" autocomplete="off">
                            <button type="button" class="btn btn-outline-secondary" id="btnGenAllowlistAdd"><i class="bi bi-plus-lg"></i> Tambah</button>
                        </div>
                        <div class="text-muted small mt-1">Email Anda sendiri harus tetap ada di daftar (agar tidak terkunci dari generator). Maksimal 50 akun.</div>
                        <button type="button" class="btn btn-success btn-sm mt-2" id="btnGenAllowlistSave"><i class="bi bi-save"></i> Simpan Daftar Generator</button>
                        <div id="genAllowlistMsg" class="alert mt-2 py-2" style="display:none;"></div>
<?php endif; ?>

                    </div>
                    <div class="card-footer d-flex gap-2">
                        <button type="button" class="btn btn-primary" id="btnSavePrefs"><i class="bi bi-save"></i> Simpan</button>
                        <button type="button" class="btn btn-outline-secondary" id="btnResetPrefs"><i class="bi bi-arrow-counterclockwise"></i> Kembalikan Bawaan</button>
                        <a href="<?= BASE_URL ?>dashboard" class="btn btn-link ms-auto">Kembali ke Dashboard</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var DEFAULT_FS = 14;
        var $v1 = $('#prefVersion1'), $v2 = $('#prefVersion2'), $v3 = $('#prefVersion3');
        var $range = $('#prefFontSize'), $label = $('#prefFontSizeLabel'), $sample = $('#prefFontSample');
        var $saveContinue = $('#prefSaveContinue');

        function readLS(key) { try { return localStorage.getItem(key); } catch (e) { return null; } }
        function writeLS(key, val) { try { val === null ? localStorage.removeItem(key) : localStorage.setItem(key, val); } catch (e) {} }

        function renderFont() {
            var px = parseInt($range.val(), 10) || DEFAULT_FS;
            $label.text(px + ' px');
            $sample.css('font-size', px + 'px');
        }

        // Muat preferensi tersimpan (mdV3 lebih spesifik daripada mdV2)
        if (readLS('mdV3') === '1') $v3.prop('checked', true);
        else if (readLS('mdV2') === '1') $v2.prop('checked', true);
        else $v1.prop('checked', true);
        var savedFs = parseInt(readLS('mdFontSize'), 10);
        if (!isNaN(savedFs) && savedFs >= 12 && savedFs <= 20) $range.val(savedFs);
        renderFont();
        $saveContinue.prop('checked', readLS('mdSaveContinue') === '1');

        $range.on('input', renderFont);

        $('#btnSavePrefs').on('click', function () {
            var v3on = $v3.is(':checked');
            writeLS('mdV3', v3on ? '1' : '0');
            writeLS('mdV2', (!v3on && $v2.is(':checked')) ? '1' : '0');
            var px = parseInt($range.val(), 10);
            writeLS('mdFontSize', (px === DEFAULT_FS) ? null : String(px));
            writeLS('mdSaveContinue', $saveContinue.is(':checked') ? '1' : '0');
            // Modal yang sedang terbuka (bila ada) langsung mengikuti
            if (window.applyMdEditorPrefs) window.applyMdEditorPrefs();
            var $ok = $('<div class="alert alert-success py-2 mt-3 mb-0"><i class="bi bi-check-circle"></i> Preferensi tersimpan.</div>');
            $(this).closest('.card-body').append($ok);
            setTimeout(function () { $ok.alert('close'); }, 2000);
        });

        $('#btnResetPrefs').on('click', function () {
            writeLS('mdV2', '0');
            writeLS('mdV3', '0');
            writeLS('mdFontSize', null);
            writeLS('mdSaveContinue', '0');
            $v1.prop('checked', true);
            $range.val(DEFAULT_FS);
            $saveContinue.prop('checked', false);
            renderFont();
            if (window.applyMdEditorPrefs) window.applyMdEditorPrefs();
        });
    })();
    </script>

<?php if (!empty($canManageGenerator)): ?>
    <script>
    /* GEN-ALLOWLIST-JS-START */
    (function () {
        var $list = $('#genAllowlistList');
        if (!$list.length) return;
        var apiUrl = '<?= API_URL ?>';
        var apiToken = '<?= htmlspecialchars($_SESSION['_user']['token_api'] ?? '', ENT_QUOTES) ?>';
        var selfEmail = '<?= htmlspecialchars(strtolower(trim((string)($_SESSION['_user']['user_email'] ?? ''))), ENT_QUOTES) ?>';
        var emails = [];

        function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

        function showMsg(text, ok) {
            var $m = $('#genAllowlistMsg').removeClass('alert-success alert-danger').show();
            $m.addClass(ok ? 'alert-success' : 'alert-danger').html((ok ? '<i class="bi bi-check-circle"></i> ' : '<i class="bi bi-exclamation-triangle"></i> ') + esc(text));
        }

        function render() {
            $list.empty();
            if (!emails.length) {
                $list.html('<span class="text-muted small">Daftar kosong.</span>');
                return;
            }
            emails.forEach(function (em, i) {
                var isSelf = em === selfEmail;
                var chip = '<span class="badge rounded-pill text-bg-light border d-inline-flex align-items-center gap-1 py-2 ps-2">' + esc(em) +
                    (isSelf ? ' <span class="badge bg-success">Anda</span>' : '') +
                    (isSelf ? '' : ' <button type="button" class="btn-close btn-close-sm gen-allowlist-remove" data-i="' + i + '" title="Hapus dari daftar"></button>') +
                    '</span>';
                $list.append(chip);
            });
        }

        function load() {
            $.get(apiUrl + 'users.php?token=' + apiToken + '&action=generatorAllowlistGet', function (res) {
                if (res && res.error) { showMsg(res.error, false); return; }
                emails = (res && res.emails) || [];
                render();
            }).fail(function () { showMsg('Gagal memuat daftar generator.', false); });
        }

        $('#btnGenAllowlistAdd').on('click', function () {
            var val = $('#genAllowlistInput').val().trim().toLowerCase();
            if (!val) return;
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) { showMsg('Format email tidak valid: ' + val, false); return; }
            if (emails.indexOf(val) !== -1) { showMsg('Email sudah ada di daftar.', false); return; }
            emails.push(val);
            $('#genAllowlistInput').val('');
            render();
        });
        $('#genAllowlistInput').on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('#btnGenAllowlistAdd').click(); } });

        $(document).on('click', '.gen-allowlist-remove', function () {
            var i = parseInt($(this).data('i'), 10);
            if (isNaN(i)) return;
            emails.splice(i, 1);
            render();
        });

        $('#btnGenAllowlistSave').on('click', function () {
            if (!emails.length) { showMsg('Minimal satu email (agar tidak terkunci dari generator).', false); return; }
            if (emails.indexOf(selfEmail) === -1) { showMsg('Email Anda sendiri (' + selfEmail + ') harus tetap ada di daftar.', false); return; }
            $.post(apiUrl + 'users.php?token=' + apiToken + '&action=generatorAllowlistSave', { emails: emails }, function (res) {
                if (res && res.error) { showMsg(res.error, false); return; }
                emails = (res && res.emails) || emails;
                render();
                showMsg('Daftar generator tersimpan. Akun di daftar kini bisa memakai tombol generator di halaman publik.', true);
            }, 'json').fail(function () { showMsg('Gagal menyimpan daftar generator.', false); });
        });

        load();
    })();
    /* GEN-ALLOWLIST-JS-END */
    </script>
<?php endif; ?>
</body>
</html>
