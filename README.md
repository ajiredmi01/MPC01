# MPC01

Aplikasi web PHP untuk manajemen artikel (MVC sederhana) dengan login via email token, komentar publik, dan API artikel berbasis token.

## Struktur

```
app/           Controllers, models, services, views, helpers
config/        Konfigurasi aplikasi & database
public/        Webroot (front controller, API, assets)
includes/      Data seed & data statis
migration/     Skrip & panduan migrasi SQLite -> MySQL
tools/         Skrip sekali pakai: test, verify, debug, utilitas
docs/          Dokumentasi fitur
storage/       Runtime (database SQLite, rate limit, temp) - tidak di-commit
```

## Menjalankan (development)

1. Aplikasi ini berjalan di stack Windows (UwAmp/WAMP) dengan PHP + MySQL (atau SQLite).
2. Arahkan webroot ke folder `public/` (di root sudah ada `.htaccess` yang me-rewrite ke `public/`).
3. Salin `config/config.php` dan sesuaikan `APP_PATH` bila lokasi proyek berbeda.
4. Kredensial database dibaca dari file `.env` di root (lihat `.env.example`) — salin `.env.example` menjadi `.env` lalu isi password aslinya. File `.env` tidak pernah di-commit.

## Konfigurasi sensitif

- `DB_PASS` (MySQL) — disimpan di `.env` (jangan pernah di-commit); rotasi secara berkala.
- `PUBLIC_API_TOKEN` — token komentar publik. Diambil dari environment variable `PUBLIC_API_TOKEN`; jika tidak ada, dibuat acak otomatis dan disimpan di `storage/temp/public_api_token.txt`.

## Catatan keamanan

- Folder `storage/` berisi database dan data runtime — di-gitignore, jangan pernah di-commit.
- Skrip debug/test ada di `tools/` dan **tidak** boleh ditaruh di dalam `public/`.
