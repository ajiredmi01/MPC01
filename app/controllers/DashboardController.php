<?php
// app/controllers/DashboardController.php
class DashboardController {
    
    public function index() {
        checkLogin();
        // var_dump($_SESSION['_user']);
        require_once APP_PATH . '/app/views/dashboard.php';
    }
}