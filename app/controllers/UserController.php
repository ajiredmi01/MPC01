<?php
// app/controllers/UserController.php

require_once APP_PATH .'/config/config.php';
require_once APP_PATH .'/app/models/UserModel.php';
require_once APP_PATH .'/app/presenters/UserPresenter.php';
require_once APP_PATH .'/app/views/users.php';  // Pindahkan ke atas

class UserController {
    private $model;
    private $presenter;
    private $view;

    public function __construct() {
        $this->model = new UserModel();
        $this->presenter = new UserPresenter($this->model);
        $this->view = new UserView();  // Sekarang kelas tersedia
    }

    public function index() {
        checkLogin();
        $formattedUsers = $this->presenter->getFormattedUsers();
        $this->view->render($formattedUsers);
    }
}
?>