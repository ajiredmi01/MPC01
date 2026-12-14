<?php
// debug_login.php (di root MPC1)
define('APP_PATH', dirname(__DIR__, 2));
require_once APP_PATH . '/config/config.php';

// ===== PENGAMAN AKSES: hanya untuk user yang sudah login =====
// File ini menampilkan data sensitif (user, token login, artikel).
if (!isset($_SESSION['_user']['roles']) || !hasPermission(ROLE_DETAIL_USER)) {
	http_response_code(403);
	echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>403</title></head>'
		. '<body style="font-family:sans-serif;padding:2rem;">'
		. '<h2>403 &mdash; Akses ditolak</h2>'
		. '<p>Halaman debug hanya untuk user yang sudah login dengan izin yang cukup.</p>'
		. '<p><a href="/login">Login di sini</a></p></body></html>';
	exit;
}
session_start();

// 1. CEK SESSION
echo "Session status: " . (session_status() === PHP_SESSION_ACTIVE ? "OK" : "GAGAL") . "<br>";

// 2. CEK POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<pre>POST DATA:\n";
    print_r($_POST);
    echo "</pre>";

    $email = trim($_POST['email'] ?? '');
    echo "Email: $email<br>";

    // 3. CEK USER MODEL
    require_once APP_PATH . '/app/models/UserModel.php';
    $userModel = new UserModel();
    $user = $userModel->getByEmail($email);
    echo "User ditemukan: " . ($user ? "YA (ID: {$user['id']})" : "TIDAK") . "<br>";

    if ($user) {
        // 4. CEK TOKEN MODEL
        require_once APP_PATH . '/app/models/LoginTokenModel.php';
        $tokenModel = new LoginTokenModel();
        $tokenModel->deleteByUserId($user['id']);
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 900);
        $tokenModel->create($user['id'], $token, $expires);
        echo "Token dibuat: $token<br>";

        // 5. UJI PHPMailer
        require_once APP_PATH . '/app/services/EmailService.php';
        $emailService = new EmailService();
        $link = BASE_URL . "debug_verify.php?token=$token";
        echo "Link: <a href='$link'>$link</a><br>";

        if ($emailService->sendLoginLink($email, $link)) {
            echo "<strong style='color:green'>EMAIL BERHASIL TERKIRIM!</strong>";
        } else {
            echo "<strong style='color:red'>EMAIL GAGAL!</strong>";
        }
    }
} else {
    // FORM DEBUG
    echo '<form method="POST">
        <input type="email" name="email" placeholder="email" required value="admin@mpc1.local"><br><br>
        <button type="submit">TEST KIRIM LINK</button>
    </form>';
}
?>