<?php
// config/comment_generator_allowlist.php
// ------------------------------------------------------------------
// ALLOWLIST GENERATOR KOMENTAR (FITUR KHUSUS DEVELOPMENT)
// ------------------------------------------------------------------
// Generator komentar ("Klik tombol untuk mengacak semua input") di
// halaman publik /artikel/<slug> HANYA aktif untuk sesi login dari
// akun yang terdaftar di daftar ini.
//
// Admin web dapat menambah/menghapus akun di sini (satu email per baris,
// huruf kecil). Akun admin web: admin@mpc1.local.
//
// Catatan: pengunjung tanpa login TIDAK mendapat tombol generator
// (tidak dirender oleh article_view.php).
// ------------------------------------------------------------------

return [
    'admin@mpc1.local',
];
