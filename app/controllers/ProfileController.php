<?php
// app/controllers/ProfileController.php

class ProfileController {
    private $userModel;

    public function __construct() {
        require_once APP_PATH . '/app/models/UserModel.php';
        $this->userModel = new UserModel();
    }

    public function index() {
        checkLogin();
        if (!isset($_SESSION['_user']['user_id'])) {
            header('Location: ' . BASE_URL . 'login');
            exit;
        }

        $userId = $_SESSION['_user']['user_id'];
        $user = $this->userModel->getById($userId);

        require_once APP_PATH . '/app/views/profile.php';
    }
}