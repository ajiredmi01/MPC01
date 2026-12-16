<?php
// config/config.php

// Mulai session hanya jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --------------------------------------------------------------------
function rateLimitFile($ip, $limit = 60, $window = 60) {
    $safeIp = preg_replace('/[^a-zA-Z0-9._-]/', '_', $ip);
    $file = APP_PATH . "/storage/rate/pub_{$safeIp}.txt";
    @mkdir(dirname($file), 0755, true);
    $data = @file_get_contents($file);
    $requests = $data ? json_decode($data, true) : [];
    if (!is_array($requests)) $requests = [];
    $now = time();
    $requests = array_filter($requests, function($t) use ($now, $window) {
        return $t > $now - $window;
    });
    if (count($requests) >= $limit) {
        sleep(3);
    }
    $requests[] = $now;
    @file_put_contents($file, json_encode($requests));
}

// --------------------------------------------------------------------
// SET TIMEZONE
date_default_timezone_set('Asia/Jakarta');

// AUTOLOAD HELPERS
require_once APP_PATH . '/app/helpers.php';

// DEFINISI PATH & KONSTANTA (aman dari re-define)
if (!defined('APP_PATH')) {
    define('APP_PATH', 'D:/_titip_pa_kaji/UwAmp/www/MPC1');
}

$host_1 = 'http://192.168.0.100:8897';
$host_2 = 'http://localhost:8897';
$offline = ($_SERVER['SERVER_NAME'] === 'localhost') ? 1 : 0;

// ENABLE DEBUG MODE untuk IP development tertentu
$debugIPs = ['192.168.0.100', '192.168.0.107', '127.0.0.1'];
$currentIP = $_SERVER['REMOTE_ADDR'] ?? '';
$isDebugIP = in_array($currentIP, $debugIPs);

$host = $offline ? $host_2 : $host_1;

define('BASE_URL', $host . '/');
define('IS_OFF', $offline);
define('DEBUG_IP', $isDebugIP);

// Akses session dengan aman
define('IDUSER', isset($_SESSION['_user']['user_id']) ? (int)$_SESSION['_user']['user_id'] : 0);
define('API_URL', BASE_URL . 'api/');
define('APIARTICLES_URL', BASE_URL . 'api/');
// API_TOKEN: ambil dari session jika ada, untuk di-pass ke view
$apiToken = isset($_SESSION['_user']['token_api']) ? $_SESSION['_user']['token_api'] : '';
define('API_TOKEN', $apiToken);

// PUBLIC API TOKEN untuk komentar artikel (tanpa autentikasi)
// Prioritas: environment variable -> file persist di storage -> generate acak
function publicApiToken(): string {
    $envToken = getenv('PUBLIC_API_TOKEN');
    if ($envToken !== false && preg_match('/^[a-f0-9]{64}$/', $envToken)) {
        return $envToken;
    }
    $tokenFile = APP_PATH . '/storage/temp/public_api_token.txt';
    $existing = @file_get_contents($tokenFile);
    if (is_string($existing) && preg_match('/^[a-f0-9]{64}$/', trim($existing))) {
        return trim($existing);
    }
    $token = bin2hex(random_bytes(32));
    if (!is_dir(dirname($tokenFile))) {
        @mkdir(dirname($tokenFile), 0755, true);
    }
    @file_put_contents($tokenFile, $token);
    return $token;
}
define('PUBLIC_API_TOKEN', publicApiToken());

define('DB_PATH_USERS', APP_PATH . '/storage/database/users.db');
define('DB_PATH_ARTICLES', APP_PATH . '/storage/database/articles.db');
define('DB_PATH_OWNERSS', APP_PATH . '/storage/database/owners.db');
define('ASSETS_URL', BASE_URL . 'assets/');
define('cdn_CleanupCounterFile', APP_PATH . '/storage/temp/cdn_cleanup_counter.txt');
define('cdn_Dir', APP_PATH . '/public/cdn');

// EMAIL & LOGIN CONFIGURATION
define('APP_DEBUG_MODE', $offline || DEBUG_IP); // Development mode jika localhost atau debug IP
define('EMAIL_DEBUG_MODE', $offline || DEBUG_IP); // Show debug link hanya di development atau debug IP
define('EMAIL_FROM', 'no-reply@mpc1.local');
define('EMAIL_FROM_NAME', 'MPC1 System');
define('LOGIN_TOKEN_EXPIRE_MINS', 15); // Token berlaku 15 menit
define('LOGIN_SESSION_EXPIRE_HOURS', 24); // Session berlaku 24 jam

// RATE LIMITING CONFIGURATION
define('LOGIN_RATE_LIMIT_PER_EMAIL', 5); // Max 5 login attempts per email
define('LOGIN_RATE_LIMIT_WINDOW_MINS', 15); // Per 15 menit

// --------------------------------------------------------------------
/**
 * Cek login & kadaluarsa
 */
function checkLogin() {
    if (!isset($_SESSION['_user']['logged_in']) || !$_SESSION['_user']['logged_in']) {
        header('Location: ' . BASE_URL . 'login');
        exit;
    }

    if (isset($_SESSION['_user']['login_expires']) && time() > $_SESSION['_user']['login_expires']) {
        session_destroy();
        header('Location: ' . BASE_URL . 'login?expired=1');
        exit;
    }

    // Sliding expiration
    $_SESSION['_user']['login_expires'] = time() + (60 * 60 * 24);
}

/**
 * Tanggal & jam sekarang (format SQLite) — WIB (UTC+7).
 * Timezone sudah di-set 'Asia/Jakarta' di atas file, jadi DateTime() sudah
 * menghasilkan WIB. Offset manual '+7 hours' dihapus: itu hack lama dari era
 * sebelum timezone diset — sekarang justru menyebabkan offset GANDA sehingga
 * jam posting artikel maju 7 jam dari WIB.
 */
function now(): string {
    return (new DateTime())->format('Y-m-d H:i:s');
}

function isPostRequest(): bool {
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    return in_array($method, ['POST', 'GET', 'REQUEST'], true);
}
?>