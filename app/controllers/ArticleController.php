<?php
// app/controllers/ArticleController.php

require_once APP_PATH . '/app/views/articles.php';

class ArticleController {
    
    // public function __construct() {
    //     if (!isset($_SESSION['_user']['user_id'])) {
    //         header('Location: ' . BASE_URL . 'login');
    //         exit;
    //     }
    // }

    public function index() {
        checkLogin();
        $view = new ArticleView();
        $view->render();
    }
}