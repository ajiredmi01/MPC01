<?php
// app/models/LoginTokenModel.php
class LoginTokenModel {
	private $db;

	public function __construct() {
		$this->db = new SQLite3(DB_PATH_USERS);
		$this->initTable();
	}

	private function initTable() {
		$this->db->exec("
			CREATE TABLE IF NOT EXISTS login_tokens (
				id INTEGER PRIMARY KEY AUTOINCREMENT,
				user_id INTEGER NOT NULL,
				token CHAR(64) NOT NULL UNIQUE,
				expires_at DATETIME NOT NULL,
				used INTEGER DEFAULT 0,
				FOREIGN KEY(user_id) REFERENCES users(id)
			);
			CREATE INDEX IF NOT EXISTS idx_token ON login_tokens(token);
			CREATE INDEX IF NOT EXISTS idx_expires ON login_tokens(expires_at);
		");
	}

	public function create($userId, $token, $expires) {
		$stmt = $this->db->prepare("INSERT INTO login_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
		$stmt->bindValue(1, $userId, SQLITE3_INTEGER);
		$stmt->bindValue(2, $token, SQLITE3_TEXT);
		$stmt->bindValue(3, $expires, SQLITE3_TEXT);
		$stmt->execute();
	}

	public function getByToken($token) {
		$stmt = $this->db->prepare("SELECT * FROM login_tokens WHERE token = ?");
		$stmt->bindValue(1, $token, SQLITE3_TEXT);
		$result = $stmt->execute();
		return $result->fetchArray(SQLITE3_ASSOC) ?: null;
	}

	public function markUsed($id) {
		$stmt = $this->db->prepare("UPDATE login_tokens SET used = 1 WHERE id = ?");
		$stmt->bindValue(1, $id, SQLITE3_INTEGER);
		$stmt->execute();
	}

	public function deleteByUserId($userId) {
		$stmt = $this->db->prepare("DELETE FROM login_tokens WHERE user_id = ?");
		$stmt->bindValue(1, $userId, SQLITE3_INTEGER);
		$stmt->execute();
	}

	/**
	 * Cek rate limit untuk email tertentu
	 * @param int $userId User ID
	 * @param int $maxAttempts Max login attempts
	 * @param int $windowMinutes Time window dalam menit
	 * @return bool True jika sudah exceed limit
	 */
	public function isRateLimited($userId, $maxAttempts = 5, $windowMinutes = 15) {
		$windowSeconds = $windowMinutes * 60;
		$cutoffTime = date('Y-m-d H:i:s', time() - $windowSeconds);
		
		$stmt = $this->db->prepare("
			SELECT COUNT(*) as count FROM login_tokens 
			WHERE user_id = ? AND expires_at > ?
		");
		$stmt->bindValue(1, $userId, SQLITE3_INTEGER);
		$stmt->bindValue(2, $cutoffTime, SQLITE3_TEXT);
		$result = $stmt->execute();
		$row = $result->fetchArray(SQLITE3_ASSOC);
		
		return $row['count'] >= $maxAttempts;
	}

	/**
	 * Get login attempts count untuk user dalam window tertentu
	 * @param int $userId User ID
	 * @param int $windowMinutes Time window dalam menit
	 * @return int Jumlah token yang masih valid
	 */
	public function getAttemptCount($userId, $windowMinutes = 15) {
		$windowSeconds = $windowMinutes * 60;
		$cutoffTime = date('Y-m-d H:i:s', time() - $windowSeconds);
		
		$stmt = $this->db->prepare("
			SELECT COUNT(*) as count FROM login_tokens 
			WHERE user_id = ? AND expires_at > ?
		");
		$stmt->bindValue(1, $userId, SQLITE3_INTEGER);
		$stmt->bindValue(2, $cutoffTime, SQLITE3_TEXT);
		$result = $stmt->execute();
		$row = $result->fetchArray(SQLITE3_ASSOC);
		
		return (int)$row['count'];
	}
}