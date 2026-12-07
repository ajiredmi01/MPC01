<?php
// app/models/UserModel.php
class UserModel {
	private $db;

	public function __construct() {
		// BUKA KONEKSI DI SINI!
		$this->db = new SQLite3(DB_PATH_USERS);
		$this->initTable(); // Pastikan tabel ada
	}

	private function initTable() {
		$this->db->exec("
			CREATE TABLE IF NOT EXISTS users (
				id INTEGER PRIMARY KEY AUTOINCREMENT,
				name TEXT NOT NULL,
				description TEXT,
				email TEXT UNIQUE,
				date_add DATETIME DEFAULT (datetime('now', 'localtime')),
				date_update DATETIME DEFAULT (datetime('now', 'localtime'))
			)
		");
	}

	public function getByEmail($email) {
		$stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
		$stmt->bindValue(1, $email, SQLITE3_TEXT);
		$result = $stmt->execute();
		return $result->fetchArray(SQLITE3_ASSOC) ?: null;
	}

	public function getById($id) {
		$stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
		$stmt->bindValue(1, $id, SQLITE3_INTEGER);
		$result = $stmt->execute();
		return $result->fetchArray(SQLITE3_ASSOC) ?: null;
	}

	public function create($name, $email, $description = '') {
		$stmt = $this->db->prepare("
			INSERT INTO users (name, email, description) 
			VALUES (?, ?, ?)
		");
		$stmt->bindValue(1, $name, SQLITE3_TEXT);
		$stmt->bindValue(2, $email, SQLITE3_TEXT);
		$stmt->bindValue(3, $description, SQLITE3_TEXT);
		$stmt->execute();
		return $this->db->lastInsertRowID();
	}

	// TAMBAH SETELAH create() atau di akhir class

	/**
	 * Validasi data user sebelum create/update
	 * @param array $data
	 * @return array ['valid' => bool, 'errors' => array]
	 */
	public function validateUserData($data) {
	    $errors = [];

	    // Nama wajib
	    if (empty(trim($data['name'] ?? ''))) {
	        $errors['name'] = 'Nama wajib diisi';
	    }

	    // Email wajib & format valid
	    $email = trim($data['email'] ?? '');
	    if (empty($email)) {
	        $errors['email'] = 'Email wajib diisi';
	    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
	        $errors['email'] = 'Format email tidak valid';
	    } else {
	        // Cek apakah email sudah ada (kecuali saat update dengan ID sama)
	        $existing = $this->getByEmail($email);
	        if ($existing && (!isset($data['id']) || $existing['id'] != $data['id'])) {
	            $errors['email'] = 'Email sudah digunakan';
	        }
	    }

	    // Deskripsi opsional
	    $data['description'] = trim($data['description'] ?? '');

	    return [
	        'valid' => empty($errors),
	        'errors' => $errors,
	        'data' => [
	            'name' => trim($data['name'] ?? ''),
	            'email' => $email,
	            'description' => $data['description']
	        ]
	    ];
	}

}