/*
 * Generator komentar halaman publik (article_view.php) — KHUSUS DEVELOPMENT.
 * Tombol "Acak semua input" (#btnGenComment) mengisi:
 *   - #commentName   : nama manusia dialek Indonesia, 2-4 kata, pria/wanita jelas (100 variasi)
 *   - #commentEmail  : email valid yang relevan dengan nama
 *   - #commentContent: komentar relevan dengan konten artikel (100 template + placeholder
 *                      {subjudul} / {istilah} / {topik} yang diekstrak dari .article-content)
 *
 * GERBANG AKSES (dua lapis):
 *   1. Server-side: script ini HANYA di-include & tombol HANYA dirender oleh
 *      article_view.php bila ada SESI LOGIN dari akun yang dipilih admin web
 *      (allowlist di config/comment_generator_allowlist.php, termasuk admin).
 *   2. Client-side: init() hanya aktif bila form komentar membawa
 *      data-cgen="1" (ditandai server) — script yang dimuat manual tanpa
 *      tanda server TIDAK melakukan apa pun.
 */
(function () {
    'use strict';

    // ====== POOL NAMA PRIA (50) ======
    var NAMA_PRIA = [
        'Budi Santoso', 'Agus Prasetyo', 'Andi Wijaya', 'Bambang Sutrisno',
        'Cahyo Nugroho', 'Dedi Kurniawan', 'Eko Purnomo', 'Fajar Ramadhan',
        'Gunawan Saputra', 'Hendra Gunawan', 'Iwan Setiawan', 'Joko Pramono',
        'Kurnia Sandi', 'Lukman Hakim', 'Muhammad Rizki Pratama', 'Rangga Dwi Prasetyo Wibowo',
        'Oky Firmansyah', 'Putra Wibowo', 'Reza Fahlevi', 'Rian Hidayatullah',
        'Sandi Permana', 'Taufik Hidayat', 'Umar Abdillah', 'Wahyu Kurnia',
        'Yanto Suryana', 'Zainal Arifin', 'Aditya Nugraha Putra', 'Bayu Firmanto',
        'Dimas Prakoso Aji', 'Erik Saputra', 'Fauzi Rahman', 'Galih Perkasa',
        'Hadi Susanto', 'Indra Kusuma Wardana', 'Jefri Alfarizi', 'Krisna Adiwangsa',
        'Leo Guntur', 'Mahfud Ridwan', 'Nur Hidayatullah', 'Oka Mahendra',
        'Panji Nugraha', 'Rizky Fadhilah', 'Seno Aji', 'Teguh Waluyo',
        'Ucok Sitorus Simanjuntak', 'Vino Mahardika', 'Wawan Setiadi', 'Yusuf Maulana',
        'Zaki Ramadhan', 'Ahmad Fauzi Rahman'
    ];

    // ====== POOL NAMA WANITA (50) ======
    var NAMA_WANITA = [
        'Siti Aminah', 'Dewi Lestari Puspita', 'Sri Wahyuni', 'Rina Marlina',
        'Fitri Handayani', 'Nurul Hidayati', 'Ayu Kartika', 'Ratna Sari',
        'Wulan Ramadhani', 'Yuni Astuti Wulandari', 'Anisa Rahma', 'Bella Safitri',
        'Citra Ayu', 'Dian Puspitasari', 'Elisa Novita', 'Farida Hanum',
        'Gita Savitri', 'Hesti Purwanti', 'Indah Permatasari', 'Jihan Aulia',
        'Kartika Paramita Ayu', 'Laila Ramadhan', 'Maya Anggraini', 'Nia Kurniasih',
        'Dwi Oktaviani Putri', 'Putri Ayunda', 'Qonita Sari', 'Rani Kumala Sari Wardani',
        'Sari Utami', 'Tia Amelia', 'Umi Kulsum', 'Vina Andriani',
        'Winda Oktavia', 'Yanti Suryani', 'Zahra Amelia', 'Aisyah Putri Ramadhani',
        'Bunga Permata', 'Cinta Amelia', 'Dinda Ayu', 'Endah Pratiwi',
        'Feni Wulandari', 'Gadis Maharani', 'Hana Salsabila', 'Ika Damayanti',
        'Juwita Nirmala', 'Kartini Hasanah', 'Lestari Handayani', 'Mira Susanti',
        'Nining Kurnia', 'Zahwa Nur Aini'
    ];

    // ====== TEMPLATE KOMENTAR (100) ======
    var TEMPLATES = [
        // {subjudul} (25)
        'Saya suka bagian {subjudul}, penjelasannya mudah dipahami.',
        'Bagian {subjudul} paling membantu saya, terima kasih!',
        'Penjelasan di {subjudul} sangat jelas dan terstruktur.',
        'Izin bookmark, terutama bagian {subjudul}.',
        'Makasih, bagian {subjudul} jadi paham setelah baca di sini.',
        'Bagian {subjudul} ini solusi dari masalah saya.',
        'Setuju banget soal {subjudul}, sesuai pengalaman saya.',
        'Bagian {subjudul} bisa ditambah contoh lagi nggak?',
        'Keren, saya baca ulang bagian {subjudul} dua kali.',
        'Awalnya bingung, setelah baca {subjudul} jadi paham.',
        '{subjudul} dijelaskan dengan bahasa yang sederhana, mantap.',
        'Artikel ini lengkap, apalagi bagian {subjudul}.',
        'Saya share ke teman khususnya bagian {subjudul}.',
        'Bagian {subjudul} perlu dibaca pelan-pelan biar nyantol.',
        'Penulisan di {subjudul} rapi banget, enak dibaca.',
        'Terima kasih, {subjudul} akhirnya masuk akal.',
        'Bagian {subjudul} cocok buat pemula seperti saya.',
        'Simpel tapi dalem, terutama {subjudul}.',
        'Saya praktekkan langsung bagian {subjudul}, berhasil.',
        'Bagian {subjudul} bikin saya sadar ada yang salah di cara kerja saya selama ini.',
        'Mohon bahas lebih detail soal {subjudul} di artikel berikutnya.',
        'Skema di {subjudul} mudah diikuti.',
        'Ini yang saya cari, terutama bagian {subjudul}.',
        'Bagian {subjudul} langsung saya catat.',
        'Alurnya jelas banget di {subjudul}.',
        // {istilah} (25)
        'Keren, bahas juga {istilah} dong di artikel berikutnya.',
        'Saya masih kurang paham soal {istilah}, boleh dijelaskan lebih detail?',
        '{istilah} di artikel ini dijelaskan dengan sangat jelas.',
        'Ada referensi tambahan untuk {istilah}?',
        'Contoh penerapan {istilah} seperti apa ya?',
        'Setelah baca ini, {istilah} jadi lebih masuk akal.',
        'Bagus, pembahasan {istilah} tidak bertele-tele.',
        'Saya coba praktekkan {istilah}, hasilnya sesuai harapan.',
        '{istilah} ini sering saya temui tapi baru sekarang paham fungsinya.',
        'Tulisannya enak dibaca, apalagi penjelasan tentang {istilah}.',
        'Apakah {istilah} bisa diterapkan untuk proyek kecil?',
        'Makasih infonya soal {istilah}, sangat membantu.',
        '{istilah} bagian favorit saya di artikel ini.',
        'Boleh dibahas perbandingan {istilah} dengan pendekatan lain?',
        'Penjelasan {istilah} singkat tapi padat, mantap.',
        'Saya sedang belajar {istilah}, artikel ini sangat relevan.',
        'Kebetulan kerjaan saya terkait {istilah}, pas sekali.',
        'Ilustrasi tentang {istilah} membantu banget.',
        'Akhirnya ketemu artikel yang bahas {istilah} secara utuh.',
        '{istilah} memang perlu dipahami dasar-dasarnya dulu, seperti di sini.',
        'Mantap, {istilah} dijelaskan tanpa istilah teknis yang membingungkan.',
        'Mohon saran, mulai belajar {istilah} dari mana ya?',
        'Bagian {istilah} langsung saya coba dan work.',
        'Penjelasan soal {istilah} membuat saya makin tertarik mempelajari.',
        '{istilah} dijelaskan dari nol, cocok untuk pemula.',
        // {topik} (25)
        'Artikelnya bagus, lanjutkan tulis tentang {topik}.',
        'Sangat membantu pemahaman saya tentang {topik}.',
        'Makasih banyak, {topik} akhirnya kebayang alurnya.',
        'Salut, jarang ada yang bahas {topik} sejelas ini.',
        'Semoga kedepannya ada artikel lanjutan tentang {topik}.',
        'Saya bookmark dulu, {topik} menarik banget.',
        'Penjelasan {topik} sistematis, gampang diikuti.',
        'Artikel tentang {topik} ini layak dibaca berulang.',
        'Baru kali ini baca pembahasan {topik} serapi ini.',
        'Terima kasih sudah berbagi ilmu tentang {topik}.',
        '{topik} memang menarik, apalagi dijelaskan sejelas ini.',
        'Sedot ilmunya tentang {topik}!',
        'Artikel {topik} ini sangat inspiratif.',
        'Sukses terus, ditunggu artikel {topik} lainnya.',
        'Sebarkan, pembahasan {topik} seperti ini sangat dibutuhkan.',
        'Saya jadi paham dasar {topik} dari artikel ini.',
        'Keren, {topik} dijelaskan dari sudut pandang yang berbeda.',
        'Pembahasan {topik} menyeluruh dan mudah dicerna.',
        'Akhirnya ketemu artikel {topik} yang lengkap.',
        'Semangat terus, pembahasan {topik} seperti ini bermanfaat besar.',
        'Wajib share artikel {topik} satu ini.',
        'Saya ikuti langkah-langkah {topik} di sini dan berhasil.',
        'Bagus banget bahasannya soal {topik}.',
        'Bahasa yang dipakai menjelaskan {topik} enak sekali.',
        'Ditunggu update artikel {topik} berikutnya.',
        // Umum (25)
        'Keren banget artikelnya!',
        'Makasih infonya, sangat bermanfaat.',
        'Terima kasih, ilmunya bertambah.',
        'Artikel yang sangat bagus, lanjutkan!',
        'Tulisannya rapi dan enak dibaca.',
        'Sangat membantu, terima kasih banyak.',
        'Jelas banget penjelasannya, mantap.',
        'Artikel ini wajib dibaca.',
        'Good job, ditunggu artikel berikutnya.',
        'Sangat informatif dan mudah dipahami.',
        'Alhamdulillah dapat pencerahan dari sini.',
        'Bagus, bahasanya lugas dan jelas.',
        'Saya simpan dulu artikelnya.',
        'Kontennya berkualitas, pertahankan!',
        'Mantap pembahasannya, terima kasih.',
        'Semoga makin banyak artikel seperti ini.',
        'Sip, langsung paham setelah baca ini.',
        'Bermanfaat sekali untuk pemula.',
        'Terima kasih, sangat membantu tugas saya.',
        'Detail dan jelas, recommended!',
        'Keren, tidak bertele-tele.',
        'Artikelnya lengkap dan terstruktur.',
        'Sukses selalu untuk penulisnya.',
        'Ini nih yang saya cari-cari.',
        'Ditunggu konten serupa berikutnya ya.'
    ];

    var DOMAINS = ['gmail.com', 'yahoo.co.id', 'outlook.com', 'ymail.com', 'hotmail.com'];

    function pick(arr) {
        return arr[Math.floor(Math.random() * arr.length)];
    }

    function cleanTerm(text) {
        return String(text || '')
            .replace(/\s+/g, ' ')
            .replace(/^[\s#*_`>\-]+|[\s*_`]+$/g, '')
            .trim();
    }

    function pushTerm(list, text) {
        var t = cleanTerm(text);
        if (t.length < 2 || t.length > 120) return;
        var key = t.toLowerCase();
        if (list.some(function (x) { return x.toLowerCase() === key; })) return;
        if (list.length >= 40) return;
        list.push(t);
    }

    // Ekstrak subjudul (h2/h3), istilah (strong/b/code), dan topik (judul artikel)
    function extractTerms() {
        var root = document.querySelector('.article-content');
        var topik = '';
        var h1 = root ? root.querySelector('h1') : null;
        if (!h1) h1 = document.querySelector('h1');
        if (h1) topik = cleanTerm(h1.textContent);
        if (!topik) {
            try { topik = String(document.title || '').split('|')[0].trim(); } catch (e) { /* abaikan */ }
        }
        var subjuduls = [], istilahs = [];
        if (root) {
            root.querySelectorAll('h2, h3').forEach(function (el) { pushTerm(subjuduls, el.textContent); });
            root.querySelectorAll('strong, b').forEach(function (el) { pushTerm(istilahs, el.textContent); });
            root.querySelectorAll('code').forEach(function (el) { pushTerm(istilahs, el.textContent); });
        }
        if (!subjuduls.length) subjuduls = [topik || 'artikel ini'];
        if (!istilahs.length) istilahs = [topik || 'topik ini'];
        return { topik: topik || 'artikel ini', subjuduls: subjuduls, istilahs: istilahs };
    }

    function makeEmail(name) {
        var slug = String(name).toLowerCase().replace(/[^a-z\s]/g, '').trim().split(/\s+/).join('.');
        if (!slug) slug = 'pengguna';
        var angka = 10 + Math.floor(Math.random() * 90);
        return slug + angka + '@' + pick(DOMAINS);
    }

    function fillTemplate(t, terms) {
        return t
            .replace(/\{subjudul\}/g, pick(terms.subjuduls))
            .replace(/\{istilah\}/g, pick(terms.istilahs))
            .replace(/\{topik\}/g, terms.topik);
    }

    // Isi ketiga input form komentar sekaligus
    function randomizeComment() {
        var name = pick(Math.random() < 0.5 ? NAMA_PRIA : NAMA_WANITA);
        var comment = fillTemplate(pick(TEMPLATES), extractTerms());
        var nameEl = document.getElementById('commentName');
        var emailEl = document.getElementById('commentEmail');
        var contentEl = document.getElementById('commentContent');
        if (nameEl) nameEl.value = name;
        if (emailEl) emailEl.value = makeEmail(name);
        if (contentEl) contentEl.value = comment;
        return { name: name, email: emailEl ? emailEl.value : '', comment: comment };
    }

    var inited = false;
    function init() {
        if (inited) return;
        var btn = document.getElementById('btnGenComment');
        var form = document.getElementById('commentForm');
        // Gerbang DEV ONLY: butuh tombol + form + tanda server data-cgen="1"
        if (!btn || !form || form.dataset.cgen !== '1') return;
        inited = true;
        btn.addEventListener('click', function () {
            randomizeComment();
        });
    }

    // Script dimuat dengan defer (DOM sudah siap), fallback DOMContentLoaded untuk kasus lain.
    init();
    document.addEventListener('DOMContentLoaded', init);

    // Expose untuk keperluan pengujian / integrasi
    window.CommentGenerator = {
        NAMA_PRIA: NAMA_PRIA,
        NAMA_WANITA: NAMA_WANITA,
        TEMPLATES: TEMPLATES,
        randomizeComment: randomizeComment,
        makeEmail: makeEmail,
        extractTerms: extractTerms
    };
})();
