#!/usr/bin/env python3
"""Membangun diagnosa-sinkron-preview.html yang MANDIRI:
semua JS (jquery, marked, detail-link, markdown-editor) di-inline,
sehingga halaman jalan dari lokasi mana pun (file:// tanpa path relatif).
Jalankan ulang bila JS aplikasi berubah:  python tools/buat-diagnosa.py
"""
import os

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'diagnosa-sinkron-preview.html')

FILES = [
    'public/assets/offline/jquery.min.js',
    'public/assets/offline/marked.min.js',
    'public/assets/js/detail-link.js',
    'public/assets/js/markdown-editor.js',
]

TEMPLATE = """<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Diagnosa Sinkron Preview — MPC01</title>
<style>
body { font-family: Arial, sans-serif; margin: 0; background: #eee; }
.wrap { display: flex; height: 100vh; gap: 10px; padding: 10px; box-sizing: border-box; }
.panel { width: 50%; display: flex; flex-direction: column; background: #fff; border: 1px solid #ccc; overflow: hidden; }
.header { background: #343a40; color: #fff; padding: 10px 12px; font-weight: bold; }
#editContent { flex: 1; resize: none; border: 0; padding: 12px; font-family: monospace; font-size: 16px; line-height: 1.5; outline: none; }
#editContent-preview { flex: 1; overflow: auto; padding: 12px; background: #f8f9fa; line-height: 1.5; }
.markdown-preview-panel .active { background: #dceaff; border-left: 3px solid #2684ff; }
#editContent-preview img { max-width: 100%; display: block; margin: 8px 0; }
.diag { position: fixed; right: 10px; bottom: 10px; width: 420px; max-height: 45vh; overflow: auto; background: #111; color: #0f0; font: 12px/1.5 monospace; padding: 10px; border-radius: 6px; z-index: 9; }
.diag b { color: #ff0; }
.ok { color: #0f0; } .fail { color: #f55; } .info { color: #8cf; }
</style>
</head>
<body>
<div class="wrap">
  <div class="panel">
    <div class="header">Editor (textarea + JS asli aplikasi) — hover di sini</div>
    <textarea id="editContent"></textarea>
  </div>
  <div class="panel">
    <div class="header">Preview</div>
    <div id="editContent-preview" class="markdown-preview-panel"><em>Preview akan muncul di sini...</em></div>
  </div>
</div>
<div class="diag" id="diag"><b>DIAGNOSA v11</b> — jadwal test bebas tabrakan. <button id="copyLog" style="float:right;background:#333;color:#0f0;border:1px solid #0f0;border-radius:4px;font:11px monospace;padding:2px 8px;cursor:pointer;">SALIN LOG</button></div>

<!--__SCRIPTS__-->

<script>
window.__JS_ERRORS = [];
window.addEventListener('error', function (e) {
  var msg = e.message + (e.filename ? ' @ ' + e.filename.split('/').pop() + ':' + e.lineno : '');
  window.__JS_ERRORS.push(msg);
  try { log('JS ERROR: ' + msg, 'fail'); } catch (err) {}
});

// Tombol SALIN LOG — seluruh isi kotak diagnosa ke clipboard (mudah
// ditempel ke chat sebagai TEKS, jauh lebih akurat dari screenshot).
document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('copyLog');
  if (!btn) return;
  btn.addEventListener('click', function () {
    var txt = document.getElementById('diag').innerText;
    var done = function () { btn.textContent = 'TERCOPI!'; setTimeout(function () { btn.textContent = 'SALIN LOG'; }, 1500); };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(txt).then(done, function () { fallbackCopy(txt, done); });
    } else fallbackCopy(txt, done);
  });
  function fallbackCopy(txt, done) {
    var ta = document.createElement('textarea');
    ta.value = txt;
    ta.style.cssText = 'position:fixed;left:-9999px;top:0;';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); done(); } catch (e) {}
    document.body.removeChild(ta);
  }
});

const longPara = 'Pada bagian ini kita membahas duplex dan komunikasi dua arah sekaligus dengan kalimat yang sangat panjang agar melipat menjadi beberapa baris visual di dalam textarea editor dengan lebar kolom yang terbatas sehingga sinkronisasi per baris bisa diuji dengan sangat akurat.';
// Gambar uji: SVG data-URI (mandiri, tanpa internet), tinggi bervariasi
// agar perubahan layout oleh gambar ikut teruji terhadap sinkron.
function svgImg(h, label) {
  const svg = '<svg xmlns="http://www.w3.org/2000/svg" width="640" height="' + h + '"><rect width="100%" height="100%" fill="#4a7dbe"/><text x="20" y="' + (h / 2) + '" font-size="30" fill="#fff" font-family="Arial">' + label + '</text></svg>';
  return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
}
const CONTENT = [
  '# JUDUL UTAMA', '',
  'paragraf pembuka singkat.', '',
  '## WEBSOCKET DASAR', '',
  'Penjelasan websocket di sini.', '',
  longPara, '',
  '[[WebSocket (RFC 6455)::webouaeiou-abb89]] memungkinkan pertukaran data dua arah secara simultan.', '',
  '## UJI GAMBAR', '',
  '![Gambar uji 1 tinggi 160px](' + svgImg(160, 'Gambar uji 1 - 160px') + ')', '',
  'Paragraf setelah gambar pertama, untuk uji sinkron di bawah gambar.', '',
  '![Gambar uji 2 tinggi 320px](' + svgImg(320, 'Gambar uji 2 - 320px') + ')', '',
  '![Gambar uji 3 tinggi 480px](' + svgImg(480, 'Gambar uji 3 - 480px') + ')', ''
].concat((function () {
  const f = [];
  for (let i = 1; i <= 12; i++) {
    f.push('## SEKSI PENGISI ' + i, '',
      'Paragraf pengisi nomor ' + i + '. ' + 'Konten pengisi sengaja dibuat panjang agar tinggi preview jauh melebihi jendela sehingga pengujian scroll menjadi bermakna dan scrollTop bisa bernilai besar. '.repeat(2), '');
  }
  return f;
})()).concat([
  '## PENUTUP', '',
  'teks penutup.'
]).concat((function () {
  const g = [];
  for (let j = 13; j <= 16; j++) {
    g.push('## SEKSI PENGISI ' + j, '',
      'Paragraf pengisi nomor ' + j + '. ' + 'Konten pengisi sengaja dibuat panjang agar tinggi preview jauh melebihi jendela sehingga pengujian scroll menjadi bermakna dan scrollTop bisa bernilai besar. '.repeat(2), '');
  }
  return g;
})()).join('\\n');
const LINES = CONTENT.split('\\n');

function log(msg, cls) {
  const d = document.getElementById('diag');
  const div = document.createElement('div');
  div.className = cls || 'info';
  div.textContent = msg;
  d.appendChild(div);
}

function runDiag() {
  const ta = document.getElementById('editContent');
  const preview = document.getElementById('editContent-preview');

  log('VERSI DIAGNOSA: v11 (jadwal test 700ms + trailing throttle — log tidak tercampur, event terakhir selalu diproses). Kalau baris ini tidak muncul, Anda menjalankan file diagnosa LAMA — git pull lalu buka ulang.', 'info');

  // Halaman ini menguji jalur hover — paksa aktif walau di aplikasi dimatikan
  // (di aplikasi: window.__SYNC_POINTER = true dari Console untuk mengaktifkan).
  window.__SYNC_POINTER = true;

  ta.value = CONTENT;
  // WAJIB: init dipanggil eksplisit (di aplikasi asli dipanggil saat modal dibuka)
  try {
    window.initMarkdownSplit('#editContent', '#editContent-preview');
  } catch (e) {
    log('initMarkdownSplit THROW: ' + e.message, 'fail');
    return;
  }

  setTimeout(function () {
    log('--- LANGKAH OTOMATIS ---', 'info');
    log('sinkron pointer (hover): ' + (window.__SYNC_POINTER === true ? 'AKTIF' : 'MATI') + ' di halaman ini.', 'info');

    // Langkah 1: render
    const blocks = preview.children.length;
    log('1. Render preview: ' + blocks + ' blok. ' + (blocks >= 8 ? 'OK' : 'GAGAL (harus >= 8)'), blocks >= 8 ? 'ok' : 'fail');

    // Langkah 2: dasar pengukuran
    const cs = getComputedStyle(ta);
    const lh = parseFloat(cs.lineHeight);
    log('2. lineHeight textarea = ' + cs.lineHeight + ' (' + (lh > 0 ? 'OK' : 'GAGAL') + '), clientWidth = ' + ta.clientWidth, lh > 0 ? 'ok' : 'fail');

    // Langkah 2b: preview benar-benar bisa di-scroll?
    log('2b. preview scrollHeight = ' + preview.scrollHeight + ', clientHeight = ' + preview.clientHeight +
        ' → ' + (preview.scrollHeight > preview.clientHeight ? 'bisa discroll' : 'TIDAK BISA DISCROLL!'),
        preview.scrollHeight > preview.clientHeight ? 'ok' : 'fail');
    preview.scrollTop = 300;
    const stick = preview.scrollTop;
    preview.scrollTop = 0;
    log('2c. set scrollTop = 300 → terbaca ' + stick + ' ' + (stick > 0 ? '(OK, scroll berfungsi)' : '(GAGAL — scrollTop tidak menempel!)'), stick > 0 ? 'ok' : 'fail');

    // Baris VISUAL presisi utk baris source ke-i — ukur pakai mirror
    // (teknik sama dengan getVisualMap di aplikasi), bukan perkiraan.
    const rows = (function () {
      const mirror = document.createElement('div');
      mirror.style.cssText = 'position:absolute;top:-9999px;left:-9999px;visibility:hidden;white-space:pre-wrap;overflow-wrap:break-word;';
      mirror.style.font = cs.font;
      mirror.style.fontSize = cs.fontSize;
      mirror.style.fontFamily = cs.fontFamily;
      mirror.style.lineHeight = cs.lineHeight;
      mirror.style.width = (ta.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight)) + 'px';
      const src = CONTENT.split('\\n');
      const spans = [];
      for (let i = 0; i < src.length; i++) {
        const s = document.createElement('span');
        s.textContent = src[i] === '' ? ' ' : src[i];
        mirror.appendChild(s); spans.push(s);
        if (i < src.length - 1) mirror.appendChild(document.createTextNode('\\n'));
      }
      document.body.appendChild(mirror);
      const starts = spans.map(s => Math.round(s.offsetTop / lh));
      document.body.removeChild(mirror);
      const out = [];
      for (let i = 0; i < starts.length; i++) {
        const next = i + 1 < starts.length ? starts[i + 1] : starts[i] + 1;
        for (let r = starts[i]; r < Math.max(next, starts[i] + 1); r++) out.push(i);
      }
      return out; // out[barisVisual] = indexBarisSource
    })();
    const visualRowOfSource = idx => rows.indexOf(idx);
    log('   peta baris visual: ' + rows.length + ' baris visual utk ' + LINES.length + ' baris source.', 'info');

    function hoverRow(r) {
      const rect = ta.getBoundingClientRect();
      // realistis: scroll textarea agar baris terlihat, lalu hover posisinya
      // di dalam area terlihat (user nyata tidak bisa meng-hover baris yang
      // berada di luar jendela textarea)
      const padT = parseFloat(cs.paddingTop) || 0;
      const visH = ta.clientHeight - padT - (parseFloat(cs.paddingBottom) || 0);
      ta.scrollTop = Math.max(0, r * lh - visH / 2);
      const yIn = r * lh - ta.scrollTop;
      // Seleksi aktif membuat sinkron pointer di-skip — collapse dulu.
      ta.setSelectionRange(ta.selectionStart, ta.selectionStart);
      // Kirim 3x (0/110/220ms): event tunggal bisa ter-drop oleh throttle
      // 100ms bila mouse fisik pengguna bergerak saat test berjalan.
      const dispatch = function () {
        ta.dispatchEvent(new MouseEvent('mousemove', {
          bubbles: true, clientX: rect.left + 40,
          clientY: rect.top + padT + yIn + lh / 2
        }));
      };
      dispatch(); setTimeout(dispatch, 110); setTimeout(dispatch, 220);
    }
    function firstVisibleText() {
      const pvTop = preview.getBoundingClientRect().top;
      for (const el of preview.children) {
        const r = el.getBoundingClientRect();
        // toleransi padding preview (12px) — blok pertama mulai di pvTop+12
        if (r.bottom > pvTop + 5 && r.top < pvTop + 25) return (el.textContent || '').trim().slice(0, 45);
      }
      return '(tidak ada blok terlihat)';
    }
    function test(name, srcIdx, expectPrefix, minFrac, rowOffset) {
      preview.scrollTop = 0;
      const r = visualRowOfSource(srcIdx) + (rowOffset || 0);
      hoverRow(r);
      // Dispatch penutup sesaat sebelum penilaian, supaya event sintetis
      // selalu jadi yang TERAKHIR diproses (mouse fisik pengguna yang
      // bergerak saat test tidak lagi mengganti hasil).
      setTimeout(hoverRow, 340, r);
      setTimeout(function () {
        const vis = firstVisibleText();
        const dbg = (typeof window.__debugVisualMap === 'function') ? window.__debugVisualMap(r) : null;
        const dbgStr = dbg ? ', vmap[len=' + dbg.len + '][' + r + ']=' + JSON.stringify(dbg.at) : '';
        const dsc = window.__debugLastScroll;
        const dscStr = dsc ? ', sc=' + JSON.stringify(dsc) : '';
        const dpt = window.__debugLastPointer;
        const dptStr = dpt ? ', pt=' + JSON.stringify(dpt) : '';
        let pass = vis.toLowerCase().replace(/[^a-z0-9]/g, '').indexOf(expectPrefix.toLowerCase().replace(/[^a-z0-9]/g, '')) === 0;
        let extra = '';
        if (pass && minFrac) {
          const pvTop = preview.getBoundingClientRect().top;
          for (const el of preview.children) {
            const r = el.getBoundingClientRect();
            if (r.top <= pvTop + 5 && r.bottom > pvTop + 5) {
              const frac = r.height > 0 ? (pvTop - r.top) / r.height : 0;
              pass = frac >= minFrac;
              extra = ' (masuk blok ' + Math.round(frac * 100) + '%)';
              break;
            }
          }
        }
        log('3. ' + name + ': barisVisual=' + r + ', scrollTop=' + Math.round(preview.scrollTop) + ', teks terlihat = "' + vis.slice(0, 28) + '"' + extra + dbgStr + dscStr + dptStr + ' → ' + (pass ? 'OK' : 'GAGAL'), pass ? 'ok' : 'fail');
      }, 500);
    }
    // JEDA ANTAR TEST 700ms (> durasi test 500ms) — dulu 300ms sehingga log
    // test ke-N terbaca SETELAH hover test ke-N+1 dieksekusi (pt/sc saling
    // menimpa → nilai test tercampur → GAGAL palsu).
    const idxOf = pre => LINES.findIndex(l => l.startsWith(pre) || l.includes(pre));
    test('hover "Pada bagian..." (awal baris)', idxOf('Pada bagian'), 'Pada bagian ini');
    setTimeout(() => test('hover "## PENUTUP"', idxOf('## PENUTUP'), 'PENUTUP'), 700);
    setTimeout(() => test('hover baris wiki-link', idxOf('[[WebSocket'), 'WebSocket (RFC 6455)'), 1400);
    // pola blok-utuh: hover baris mana pun dalam paragraf -> paragraf utuh di paling atas
    setTimeout(() => test('hover baris visual ke-2 paragraf panjang', idxOf('Pada bagian'), 'Pada bagian ini', null, 1), 2100);
    setTimeout(() => test('hover "## SEKSI PENGISI 7"', idxOf('## SEKSI PENGISI 7'), 'SEKSI PENGISI 7'), 2800);
    // gambar di preview mengubah tinggi blok — sinkron harus tetap tepat
    setTimeout(() => test('hover "## UJI GAMBAR"', idxOf('## UJI GAMBAR'), 'UJI GAMBAR'), 3500);
    setTimeout(() => test('hover paragraf setelah gambar 1', idxOf('Paragraf setelah gambar pertama'), 'Paragraf setelah gambar'), 4200);
    // 3b: jalur CARET (klik) — mem-bypass peta pointer; memisahkan masalah handler mouse vs scroll
    setTimeout(function () {
      preview.scrollTop = 0;
      const idxPenutup = idxOf('## PENUTUP');
      const pos = LINES.slice(0, idxPenutup).join('\\n').length + 1;
      ta.setSelectionRange(pos, pos);
      ta.dispatchEvent(new Event('click', { bubbles: true }));
      setTimeout(function () {
        const st = Math.round(preview.scrollTop);
        log('3b. klik caret di "## PENUTUP": scrollTop = ' + st + ' → ' + (st > 100 ? 'OK (jalur caret jalan)' : 'GAGAL (jalur caret juga mati)'), st > 100 ? 'ok' : 'fail');
      }, 350);
    }, 4900);
    setTimeout(() => {
      log('--- PETA BLOK (lineMap) 12 entri pertama ---', 'info');
      const lm = (typeof window.__debugLineMap === 'function') ? window.__debugLineMap() : [];
      if (!lm.length) log('lineMap KOSONG \u2014 peta blok gagal dibangun!', 'fail');
      lm.slice(0, 20).forEach((s, i) => log('4. blok[' + i + '] ' + s, 'info'));
      log('--- SELESAI. Kalau ada yang GAGAL, screenshot kotak ini. ---', 'info');
      log('Sekarang coba hover manual di editor — preview harus mengikuti.', 'info');
    }, 5600);
  }, 400);
}

// $(document).ready di markdown-editor.js bisa ter-eksekusi SETELAH event
// load (jQuery 3 menunda ready) — jadi tunggu dengan polling, jangan cek sekali.
window.addEventListener('load', function () {
  log('Semua skrip ter-inline di halaman ini (mandiri, jalan dari lokasi mana pun).', 'info');
  if (window.__JS_ERRORS.length) {
    log(window.__JS_ERRORS.length + ' JS error terdeteksi — lihat baris merah di atas.', 'fail');
  }
  let n = 0;
  (function tunggu() {
    if (typeof window.initMarkdownSplit === 'function') { runDiag(); return; }
    if (++n > 60) { log('initMarkdownSplit tidak muncul dalam 3 dtk — markdown-editor.js gagal dieksekusi (lihat JS ERROR merah).', 'fail'); return; }
    setTimeout(tunggu, 50);
  })();
});
</script>
</body>
</html>
"""

parts = []
for rel in FILES:
    path = os.path.join(ROOT, rel)
    with open(path, encoding='utf-8') as f:
        code = f.read()
    code = code.replace('</script>', '<\\/script>')  # jaga-jaga
    parts.append('<!-- %s -->\n<script>\n%s\n</script>' % (rel, code))

html = TEMPLATE.replace('<!--__SCRIPTS__-->', '\n\n'.join(parts))
with open(OUT, 'w', encoding='utf-8', newline='\n') as f:
    f.write(html)
print('ditulis:', OUT, '(%.1f KB)' % (len(html.encode()) / 1024))
