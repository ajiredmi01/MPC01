<?php
// app/controllers/PreferenceController.php
// Halaman Preferensi: versi editor (Versi 1/Versi 2) & ukuran font editor.
// Preferensi disimpan di localStorage browser (kunci: mdV2, mdFontSize) —
// cukup untuk aplikasi ini dan tidak butuh perubahan skema database.

class PreferenceController {

    public function index() {
        checkLogin();
        if (!isset($_SESSION['_user']['user_id'])) {
            header('Location: ' . BASE_URL . 'login');
            exit;
        }

        require_once APP_PATH . '/app/views/preferences.php';
    }
}
