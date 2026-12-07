<?php
// app/services/EmailService.php
/**
 * Email Service - Menggunakan PHP mail() bawaan
 * Tidak memerlukan external library seperti PHPMailer
 */
class EmailService {
    private $fromEmail;
    private $fromName;

    public function __construct() {
        $this->fromEmail = EMAIL_FROM;
        $this->fromName = EMAIL_FROM_NAME;
    }

    /**
     * Kirim login link ke email user
     * @param string $toEmail Email user
     * @param string $link Login link dengan token
     * @param string $userName Nama user untuk personalisasi
     * @return bool True jika berhasil dikirim
     */
    public function sendLoginLink($toEmail, $link, $userName = '') {
        try {
            $greeting = !empty($userName) ? "Halo " . htmlspecialchars($userName) . "," : "Halo,";
            $subject = "Login ke MPC1 - " . date('Y-m-d H:i:s');
            
            $htmlBody = "
                <html>
                <head>
                    <meta charset='UTF-8'>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px; background: #f9f9f9; }
                        .header { background-color: #0d6efd; color: white; padding: 20px; border-radius: 8px 8px 0 0; text-align: center; }
                        .content { padding: 20px; background: white; }
                        .button { display: inline-block; padding: 12px 30px; background-color: #0d6efd; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                        .footer { font-size: 12px; color: #666; border-top: 1px solid #eee; padding-top: 10px; margin-top: 20px; }
                        .warning { background-color: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 0; font-size: 12px; color: #856404; border-left: 4px solid #ffc107; }
                        code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h2>🔐 Login MPC1</h2>
                        </div>
                        <div class='content'>
                            <p>$greeting</p>
                            <p>Kami menerima permintaan login untuk akun Anda. Klik tombol di bawah untuk melanjutkan:</p>
                            <div style='text-align: center;'>
                                <a href='$link' class='button'>Login Sekarang</a>
                            </div>
                            <p>Atau salin link ini ke browser:</p>
                            <p style='word-break: break-all; background-color: #f5f5f5; padding: 10px; border-radius: 5px;'>
                                <code>$link</code>
                            </p>
                            <div class='warning'>
                                <strong>⏰ Catatan Penting:</strong><br>
                                ✓ Link ini berlaku selama " . LOGIN_TOKEN_EXPIRE_MINS . " menit<br>
                                ✓ Link ini hanya dapat digunakan sekali<br>
                                ✗ Jika ini bukan permintaan Anda, abaikan email ini
                            </div>
                        </div>
                        <div class='footer'>
                            <p>Email ini dikirim otomatis. Jangan balas email ini.</p>
                            <p>© " . date('Y') . " MPC1 System. Semua hak dilindungi.</p>
                        </div>
                    </div>
                </body>
                </html>
            ";

            // Header email
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/html; charset=UTF-8\r\n";
            $headers .= "From: " . $this->fromName . " <" . $this->fromEmail . ">\r\n";
            $headers .= "Reply-To: " . $this->fromEmail . "\r\n";
            $headers .= "X-Mailer: MPC1/1.0\r\n";

            // Kirim email
            $result = mail($toEmail, $subject, $htmlBody, $headers);

            if ($result) {
                error_log("[EmailService] Login link berhasil dikirim ke: $toEmail");
                return true;
            } else {
                error_log("[EmailService] mail() function gagal untuk: $toEmail");
                return false;
            }
        } catch (Exception $e) {
            error_log("[EmailService] Gagal kirim email ke $toEmail: " . $e->getMessage());
            return false;
        }
    }
}