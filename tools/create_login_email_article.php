<?php
// Script untuk membuat artikel "Login via Email"

// Define APP_PATH terlebih dahulu
if (!defined('APP_PATH')) {
    define('APP_PATH', dirname(__DIR__));
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/app/services/ArticleService.php';
require_once __DIR__ . '/app/models/ArticleModel.php';

// Konten artikel
$title = "Login via Email";

$content = <<<'MARKDOWN'
# Login via Email

Login via email adalah metode autentikasi modern yang memungkinkan pengguna untuk masuk ke aplikasi tanpa perlu mengingat password yang kompleks. Metode ini menggunakan tautan verifikasi atau kode OTP (One-Time Password) yang dikirimkan ke email pengguna.

Artikel terkait: [[Email Service]], [[User Authentication]], [[Security Best Practices]], [[Database Design]], [[Session Management]]

## Keuntungan Login via Email

### 1. Keamanan Lebih Baik
- **Tidak ada password yang disimpan**: Mengurangi risiko kebocoran [[Database Security]]
- **Token sekali pakai**: Setiap link login hanya valid untuk satu sesi
- **Masa berlaku terbatas**: Token biasanya expired dalam 10-30 menit
- **Mengurangi serangan brute force**: Tidak ada password yang bisa ditebak

### 2. Pengalaman Pengguna Lebih Baik
- Tidak perlu mengingat password
- Proses login lebih cepat dan sederhana
- Mengurangi kasus "lupa password"
- Mobile-friendly karena mudah diakses dari email

### 3. Implementasi Sederhana
- Tidak perlu sistem [[Password Reset]] yang kompleks
- Mengurangi support ticket terkait password
- Lebih mudah untuk maintenance

## Cara Kerja Login via Email

### Alur Proses

```
1. User memasukkan email mereka
2. Sistem membuat token unik dan menyimpannya di database
3. Sistem mengirim email berisi link dengan token
4. User mengklik link dari email
5. Sistem memverifikasi token
6. Jika valid, user diberikan akses (session/cookie)
7. Token dihapus atau di-mark sebagai "used"
```

### Diagram Flow

```
┌──────────────┐
│   User       │
│ Input Email  │
└──────┬───────┘
       │
       ▼
┌──────────────────┐
│  Generate Token  │
│  Store in DB     │
└──────┬───────────┘
       │
       ▼
┌──────────────────┐
│  Send Email      │
│  with Magic Link │
└──────┬───────────┘
       │
       ▼
┌──────────────────┐
│  User Click Link │
└──────┬───────────┘
       │
       ▼
┌──────────────────┐
│  Verify Token    │
│  Check Expiry    │
└──────┬───────────┘
       │
       ▼
┌──────────────────┐
│  Create Session  │
│  Login Success   │
└──────────────────┘
```

## Implementasi dengan PHP

Untuk implementasi lengkap, lihat juga [[PHP PDO]], [[SQLite Database]], dan [[Email Configuration]].

### 1. Database Schema

Buat tabel untuk menyimpan token login:

```sql
CREATE TABLE IF NOT EXISTS login_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    token TEXT NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT (datetime('now', 'localtime'))
);

CREATE INDEX idx_token ON login_tokens(token);
CREATE INDEX idx_email ON login_tokens(email);
```

### 2. Generate dan Kirim Token

```php
<?php
function requestLoginEmail($email) {
    global $pdo;
    
    // Validasi email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['error' => 'Email tidak valid'];
    }
    
    // Generate token unik
    $token = bin2hex(random_bytes(32));
    
    // Token berlaku 30 menit
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 minutes'));
    
    // Simpan ke database
    $stmt = $pdo->prepare("
        INSERT INTO login_tokens (email, token, expires_at) 
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$email, $token, $expiresAt]);
    
    // Buat link magic
    $magicLink = "https://yourdomain.com/verify-login.php?token=$token";
    
    // Kirim email
    $subject = "Login Link untuk Akun Anda";
    $message = "
        <h2>Login ke Akun Anda</h2>
        <p>Klik link berikut untuk login:</p>
        <p><a href='$magicLink'>Login Sekarang</a></p>
        <p>Link ini berlaku selama 30 menit.</p>
        <p>Jika Anda tidak meminta login, abaikan email ini.</p>
    ";
    
    return sendEmail($email, $subject, $message);
}
```

### 3. Verifikasi Token

```php
<?php
function verifyLoginToken($token) {
    global $pdo;
    
    // Cari token di database
    $stmt = $pdo->prepare("
        SELECT * FROM login_tokens 
        WHERE token = ? 
        AND used = 0 
        AND datetime(expires_at) > datetime('now', 'localtime')
    ");
    $stmt->execute([$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$row) {
        return ['error' => 'Token tidak valid atau sudah kadaluarsa'];
    }
    
    // Mark token sebagai used
    $stmt = $pdo->prepare("UPDATE login_tokens SET used = 1 WHERE id = ?");
    $stmt->execute([$row['id']]);
    
    // Buat session
    session_start();
    $_SESSION['user_email'] = $row['email'];
    $_SESSION['logged_in'] = true;
    
    return ['success' => true, 'email' => $row['email']];
}
```

### 4. Form Request Login

```html
<!DOCTYPE html>
<html>
<head>
    <title>Login via Email</title>
    <style>
        .login-form {
            max-width: 400px;
            margin: 100px auto;
            padding: 30px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        input[type="email"] {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        button {
            width: 100%;
            padding: 12px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <div class="login-form">
        <h2>Login dengan Email</h2>
        <form method="POST" action="process-login.php">
            <label>Email Anda:</label>
            <input type="email" name="email" required 
                   placeholder="nama@email.com">
            <button type="submit">Kirim Link Login</button>
        </form>
        <p style="text-align: center; margin-top: 20px; color: #666;">
            Kami akan mengirim link login ke email Anda
        </p>
    </div>
</body>
</html>
```

## Best Practices

### Security

1. **Token Harus Unik dan Random**
   - Gunakan `random_bytes()` atau `openssl_random_pseudo_bytes()`
   - Minimal 32 bytes untuk keamanan yang baik

2. **Batasi Waktu Expired**
   - Token sebaiknya berlaku 10-30 menit saja
   - Hapus token lama secara berkala

3. **Rate Limiting**
   - Batasi jumlah request per email (misalnya 3x dalam 1 jam)
   - Cegah spam dan abuse
   - Implementasi [[Rate Limiting]] untuk mencegah abuse

```php
function checkRateLimit($email) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM login_tokens 
        WHERE email = ? 
        AND created_at > datetime('now', '-1 hour')
    ");
    $stmt->execute([$email]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['count'] < 3; // max 3 request per jam
}
```

4. **Gunakan HTTPS**
   - Link login harus selalu menggunakan [[HTTPS Configuration]]
   - Jangan pernah kirim token via HTTP

5. **Validasi Email**
   - Pastikan email valid sebelum kirim token
   - Cek apakah email terdaftar di sistem
   - Gunakan [[Email Validation]] yang proper

### User Experience

1. **Feedback yang Jelas**
   - Beritahu user bahwa email sudah dikirim
   - Berikan instruksi untuk cek inbox dan spam folder

2. **Link yang User-Friendly**
   - Gunakan endpoint yang jelas seperti `/login?token=...`
   - Redirect ke dashboard setelah login berhasil

3. **Handle Edge Cases**
   - Token expired: tampilkan pesan dan tombol untuk request ulang
   - Token sudah digunakan: berikan opsi untuk request token baru
   - Email tidak ditemukan: berikan opsi untuk registrasi

## Membersihkan Token Lama

Buat [[Cron Job]] atau scheduled task untuk membersihkan token yang sudah expired:

```php
<?php
// cleanup-tokens.php
require_once 'config/config.php';

// Hapus token yang sudah expired atau used
$pdo->exec("
    DELETE FROM login_tokens 
    WHERE used = 1 
    OR datetime(expires_at) < datetime('now', 'localtime')
");

echo "Token lama telah dibersihkan\n";
```

Jalankan script ini setiap hari dengan cron:
```bash
0 0 * * * /usr/bin/php /path/to/cleanup-tokens.php
```

## Alternatif: Login dengan OTP

Selain magic link, Anda juga bisa menggunakan kode [[OTP (One-Time Password)]] (6 digit):

```php
function generateOTP() {
    return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function sendOTPEmail($email) {
    $otp = generateOTP();
    
    // Simpan OTP ke database dengan format yang sama
    $stmt = $pdo->prepare("
        INSERT INTO login_tokens (email, token, expires_at) 
        VALUES (?, ?, ?)
    ");
    $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $stmt->execute([$email, $otp, $expiresAt]);
    
    // Kirim email dengan OTP
    $message = "
        <h2>Kode OTP Login Anda</h2>
        <p>Gunakan kode berikut untuk login:</p>
        <h1 style='color: #007bff; letter-spacing: 5px;'>$otp</h1>
        <p>Kode ini berlaku selama 10 menit.</p>
    ";
    
    return sendEmail($email, "Kode OTP Login", $message);
}
```

## Kesimpulan

Login via email adalah metode autentikasi yang:
- ✅ Lebih aman dari password tradisional
- ✅ Lebih mudah untuk user
- ✅ Mengurangi kompleksitas development
- ✅ Mobile-friendly
- ✅ Mengurangi support overhead

Metode ini sangat cocok untuk:
- Aplikasi internal/enterprise
- Aplikasi yang tidak terlalu sering diakses
- Aplikasi dengan fokus pada user experience
- Sistem yang ingin mengurangi risiko [[Password Breach]]

Lihat juga: [[Two-Factor Authentication]], [[OAuth Integration]], [[API Security]]

## Referensi

- [OWASP Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)
- [Magic Links: A Better Way to Login](https://www.smashingmagazine.com/2019/06/magic-links-sign-up-sign-in/)
- [Passwordless Authentication](https://auth0.com/passwordless)

#security #authentication #email #passwordless #php
MARKDOWN;

$hashtags = "#security #authentication #email #passwordless #php";

// Set environment variables untuk menghindari warning
$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? 'localhost';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

try {
    // Buat koneksi database
    $dbPath = APP_PATH . '/storage/database/articles.db';
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Buat instance ArticleService
    $articleService = new ArticleService($pdo);
    $articleModel = new ArticleModel($pdo);
    
    // Buat artikel menggunakan method create
    $articleId = $articleService->create($title, $content, $hashtags);
    
    if ($articleId) {
        // Ambil artikel yang baru dibuat
        $article = $articleModel->getById($articleId);
        
        echo "✅ Artikel berhasil dibuat!\n\n";
        echo "ID: " . $articleId . "\n";
        echo "Title: " . $title . "\n";
        echo "Slug: " . ($article['slug'] ?? 'N/A') . "\n";
        echo "Byte Size: " . ($article['byte_size'] ?? 'N/A') . " bytes\n";
        echo "\n📝 Artikel tentang 'Login via Email' telah ditambahkan ke database.\n";
        
        if (isset($article['slug'])) {
            echo "\n🔗 Akses artikel di: " . BASE_URL . "public/article/" . $article['slug'] . "\n";
        }
    } else {
        echo "❌ Gagal membuat artikel.\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
