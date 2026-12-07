<?php
require_once APP_PATH .'/config/config.php';
require_once APP_PATH .'/app/services/UserService.php';

class UserPresenter {
	private $model;
	private $service;

	public function __construct($model) {
		$this->model = $model;
		// Initialize UserService with SQLite database
		try {
			$db = new PDO('sqlite:' . DB_PATH_USERS);
			$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
			$this->service = new UserService($db);
		} catch (Exception $e) {
			error_log("Database error: " . $e->getMessage());
			$this->service = null;
		}
	}

	public function getFormattedUsers() {
		// Load data directly from database via UserService instead of HTTP calls
		if (!$this->service) {
			return [];
		}

		try {
			// Get first 10 users for initial display
			$users = $this->service->getAll(10, 0, '');
			
			if (empty($users)) {
				return []; // No users to display
			}

			$formatted = [];
			foreach ($users as $user) {
				// Skip if not a valid array
				if (!is_array($user) || empty($user['id'])) {
					continue;
				}
				
				$id = $user['id'] ?? '';
				$name = $user['name'] ?? '';
				$description = $user['description'] ?? '';
				
				$formatted[] = "ID: $id - Nama: $name - Deskripsi: " . ($description ?: 'Tidak ada deskripsi');
			}
			return $formatted;
		} catch (Exception $e) {
			error_log("Error loading users: " . $e->getMessage());
			return [];
		}
	}
}
?>