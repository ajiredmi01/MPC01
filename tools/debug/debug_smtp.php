<?php
// debug_smtp.php
define('APP_PATH', dirname(__DIR__, 2));

require_once APP_PATH . '/config/config.php';
require_once APP_PATH . '/app/services/EmailService.php';

$service = new EmailService();
$link = BASE_URL . "debug_verify.php?token=test123";

if ($service->sendLoginLink('protocyber001@gmail.com', $link)) {
    echo "<h3 style='color:green'>EMAIL BERHASIL TERKIRIM!</h3>";
    echo "<p>Cek inbox atau spam.</p>";
} else {
    echo "<h3 style='color:red'>GAGAL!</h3>";
}
?>