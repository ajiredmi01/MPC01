<?php
// app/presenters/ArticlePresenter.php

require_once APP_PATH .'/config/config.php';

class ArticlePresenter {
	private $model;

	public function __construct($model) {
		$this->model = $model;
	}

	public function getFormattedArticles() {
		$url = API_URL . API_TOKEN . '?action=getAll&limit=10&offset=0';
		error_log("Requesting URL: $url");
		$response = @file_get_contents($url);
		if ($response === false) {
			$error = error_get_last();
			error_log("API request failed: " . ($error['message'] ?? 'Unknown error'));
			return ['error' => 'API request failed: ' . ($error['message'] ?? 'Unknown error')];
		}

		$responseData = json_decode($response, true) ?: [];
		if (isset($responseData['error'])) {
			return ['error' => $responseData['error']];
		}

		$users = $responseData['data'] ?? [];
		$formatted = [];
		foreach ($users as $user) {
			$validated = $this->model->validateUserData($user);
			if (isset($validated['error'])) {
				continue;
			}
			$formatted[] = "ID: {$user['id']} - Nama: {$user['name']} - Deskripsi: " . ($user['description'] ?: 'Tidak ada deskripsi');
		}
		return $formatted;
	}
}
?>