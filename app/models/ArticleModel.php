<?php
// app/models/ArticleModel.php

class ArticleModel {
	private $db;

	public function __construct($pdo) {  // TERIMA $pdo
		$this->db = $pdo;
	}

	public function getAll($limit = 10, $offset = 0, $search = '', $hashtag = '') {

		$sql = "SELECT * FROM articles WHERE 1=1";
		$params = [];

		if ($search !== '') {
			if (strpos($search, '|') === false) {
				$sql .= " AND (title LIKE ? OR content LIKE ? OR hashtags LIKE ?)";
				array_push($params, "%$search%", "%$search%", "%$search%");
			} else {
				$part = explode('|', $search);
				$conditions = [];
				foreach (splitJudul($part[1], 'solid') as $v) {
					if (strlen($v) > 3) {
						$conditions[] = "({$part[0]} LIKE ?)";
						$params[] = "%$v%";
					}
				}
				foreach (splitJudul($part[1], 'logis') as $v) {
				    if (strlen($v) > 3) {
				        $conditions[] = "({$part[0]} LIKE ?)";
				        $params[] = "%$v%";
				    }
				}
				if (!empty($conditions)) {
					$sql .= " AND " . implode(' OR ', $conditions);
				}
			}
		}

		if ($hashtag !== '' && strpos($search, '|') === false) {
			$sql .= " AND hashtags LIKE ?";
			$params[] = "%$hashtag%";
		}

		$sql .= " ORDER BY id DESC LIMIT ? OFFSET ?";
		array_push($params, (int)$limit, (int)$offset);

		// error_log(implode(' __ ', $params));

		$stmt = $this->db->prepare($sql);
		
		foreach ($params as $index => $param) {
			$stmt->bindValue($index + 1, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
		}

		$stmt->execute();
		$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

		foreach ($rows as &$row) {
			$this->decodeReferences($row);
		}
		
		return $rows;
	}

	public function getTotal($search = '', $hashtag = '') {
		$sql = "SELECT COUNT(*) FROM articles WHERE 1=1";
		$params = [];

		if ($search !== '') {
			$sql .= " AND (title LIKE ? OR content LIKE ? OR hashtags LIKE ?)";
			$params[] = "%$search%";
			$params[] = "%$search%";
			$params[] = "%$search%";
		}
		if ($hashtag !== '') {
			$sql .= " AND hashtags LIKE ?";
			$params[] = "%$hashtag%";
		}

		$stmt = $this->db->prepare($sql);
		$stmt->execute($params); // di sini aman karena tidak ada integer
		return (int)$stmt->fetchColumn();
	}

	public function getById($id) {
		$stmt = $this->db->prepare("SELECT * FROM articles WHERE id = ?");
		$stmt->execute([$id]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);

		if ($row) {
			$this->decodeReferences($row);
		}

		return $row;
	}

	public function getByToken($token) {
		$stmt = $this->db->prepare("SELECT * FROM articles WHERE token = ?");
		$stmt->execute([$token]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);

		if ($row) {
			$this->decodeReferences($row);
		}

		return $row;
	}

	public function update($id, $title, $content, $hashtags) {

		$content = trim($content ?? '');
		$byte_size = calculateByteSize($content);

		$stmt = $this->db->prepare("UPDATE articles SET title = ?, content = ?, hashtags = ?, date_update = datetime('now'), byte_size = ? WHERE id = ?");
		return $stmt->execute([$title, $content, $hashtags, $byte_size, $id]);
	}

	private function decodeReferences(&$row) {
		if (!empty($row['reference_for'])) {
			$decoded = json_decode($row['reference_for'], true);
			$row['reference_for'] = is_array($decoded) ? $decoded : [];
		} else {
			$row['reference_for'] = [];
		}
	}

	public function getDb() {
		return $this->db;
	}

}