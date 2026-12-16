<?php
// app/services/ArticleService.php

class ArticleService {
	private $pdo;

	public function __construct($pdo) {
		$this->pdo = $pdo;
	}

	public function initializeDatabase() {
		$sql = "
		
			CREATE TABLE IF NOT EXISTS articles (
				id 			INTEGER PRIMARY KEY AUTOINCREMENT,
				title 		TEXT NOT NULL,
				content 	TEXT,
				hashtags 	TEXT,
				date_add 	DATETIME DEFAULT (datetime('now', 'localtime')),
				date_update DATETIME DEFAULT (datetime('now', 'localtime')),
				is_publish	INTEGER NOT NULL DEFAULT 0,
				allow_comments	INTEGER NOT NULL DEFAULT 0,
				views		INTEGER NOT NULL DEFAULT 0,
				slug 		TEXT,
				reference_for TEXT,
				token 		TEXT,
				byte_size	INTEGER NOT NULL,
				is_replicated INTEGER NOT NULL DEFAULT 0,        -- BARU
				replicated_at DATETIME                          -- BARU (opsional)
			);

			CREATE TABLE IF NOT EXISTS hashtags (
				id 			INTEGER PRIMARY KEY AUTOINCREMENT,
				hashtag 	TEXT NOT NULL UNIQUE,
				num_article INTEGER DEFAULT 0,
				num_search 	INTEGER DEFAULT 0,
				is_allow 	INTEGER NOT NULL DEFAULT 1
			);

			CREATE TABLE IF NOT EXISTS empty_title (
				id 			INTEGER PRIMARY KEY AUTOINCREMENT,
				title 		TEXT NOT NULL UNIQUE
			);

			CREATE TABLE IF NOT EXISTS articles_group (
				id			INTEGER PRIMARY KEY AUTOINCREMENT,
				article_id	INTEGER NOT NULL,
				group_name	TEXT NOT NULL UNIQUE,
				sequence	INTEGER NOT NULL
			);

		CREATE TABLE IF NOT EXISTS comments (
			id 			INTEGER PRIMARY KEY AUTOINCREMENT,
			article_id	INTEGER NOT NULL,
			parent_id	INTEGER DEFAULT NULL,
			name		TEXT NOT NULL,
			email		TEXT NOT NULL,
			content		TEXT NOT NULL,
			is_approved	INTEGER NOT NULL DEFAULT 0,
			date_add	DATETIME DEFAULT (datetime('now', 'localtime')),
			FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
			FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE
		);

			-- LOG KUNJUNGAN HARIAN (statistik tren per-hari, ringan: 1 insert per kunjungan)
			CREATE TABLE IF NOT EXISTS article_visit_log (
				id 			INTEGER PRIMARY KEY AUTOINCREMENT,
				article_id	INTEGER NOT NULL,
				visit_date	DATE NOT NULL,
				created_at	DATETIME DEFAULT (datetime('now', 'localtime')),
				FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE
			);
			CREATE INDEX IF NOT EXISTS idx_visit_log_date ON article_visit_log(visit_date);
			CREATE INDEX IF NOT EXISTS idx_visit_log_article ON article_visit_log(article_id);
			CREATE INDEX IF NOT EXISTS idx_comments_article ON comments(article_id);

			-- LOG AKSI ARTIKEL (copy markdown / unduh PDF / unduh markdown)
			-- 1 insert per aksi; agregasi per artikel dihitung saat panel statistik dibuka
			CREATE TABLE IF NOT EXISTS article_action_log (
				id 			INTEGER PRIMARY KEY AUTOINCREMENT,
				article_id	INTEGER NOT NULL,
				action		TEXT NOT NULL,
				action_date	DATE NOT NULL,
				created_at	DATETIME DEFAULT (datetime('now', 'localtime')),
				FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE
			);
			CREATE INDEX IF NOT EXISTS idx_action_log_article ON article_action_log(article_id, action);
			CREATE INDEX IF NOT EXISTS idx_action_log_date ON article_action_log(action_date);

			-- VOTING PEMBACA: 'benar' / 'meragukan' / 'salah_total' (1 vote per user per artikel, WAJIB sesi login)
			CREATE TABLE IF NOT EXISTS article_votes (
				id 			INTEGER PRIMARY KEY AUTOINCREMENT,
				article_id	INTEGER NOT NULL,
				user_id		INTEGER NOT NULL,
				vote		TEXT NOT NULL,
				created_at	DATETIME DEFAULT (datetime('now', 'localtime')),
				UNIQUE(article_id, user_id)
			);
			CREATE INDEX IF NOT EXISTS idx_votes_article ON article_votes(article_id);
			CREATE INDEX IF NOT EXISTS idx_votes_vote ON article_votes(vote);

			-- PENANDAAN EMAIL KOMENTATOR: jumlah komentar yang telah dihapus per email
			-- (diisi otomatis setiap deleteComment; 1 kenaikan per komentar terhapus)
			CREATE TABLE IF NOT EXISTS commenter_deletion_stats (
				email		TEXT PRIMARY KEY,
				deleted_count	INTEGER NOT NULL DEFAULT 0,
				updated_at	DATETIME DEFAULT (datetime('now', 'localtime'))
			);

	";
	$this->pdo->exec($sql);
	// Tambah kolom jika tabel sudah ada (biar aman saat update)
	try {
		$this->pdo->exec("ALTER TABLE articles ADD COLUMN is_replicated INTEGER NOT NULL DEFAULT 0");
		$this->pdo->exec("ALTER TABLE articles ADD COLUMN replicated_at DATETIME");
	} catch (Exception $e) {
		// Kolom sudah ada → abaikan
	}
	try {
		$this->pdo->exec("ALTER TABLE comments ADD COLUMN parent_id INTEGER DEFAULT NULL");
	} catch (Exception $e) {
		// Kolom sudah ada → abaikan
	}
	}

	public function generateArticle($count = 10) {
		$this->initializeDatabase();
		if (!class_exists('ArticleData')) {
			return ['error' => 'ArticleData.php tidak ditemukan'];
		}

		$dummy = ArticleData::generateArticles($count);
		$stmt = $this->pdo->prepare("
			INSERT INTO articles (title, content, hashtags, date_add, date_update) 
			VALUES (?, ?, ?, ?, ?)
		");

		$inserted = 0;
		foreach ($dummy as $item) {
			try {
				$now = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
				$stmt->execute([
					$item['title'], 
					$item['content'], 
					$item['hashtags'], 
					$now, 
					$now
				]);
				$inserted++;
			} catch (PDOException $e) {
				continue;
			}
		}

		return [
			'success' => true,
			'inserted' => $inserted,
			'message' => "Berhasil menambahkan $inserted artikel dummy"
		];
	}

	public function deleteById($id) {
		$stmt = $this->pdo->prepare("DELETE FROM articles WHERE id = ?");
		return $stmt->execute([$id]);
	}

	public function resetDatabase($count = 10) {
		// Hapus semua
		$this->pdo->exec("DELETE FROM articles");
		$this->pdo->exec("DELETE FROM sqlite_sequence WHERE name='articles'");

		// Generate ulang
		$this->generateArticle($count);
	}

	/**
	 * Generate slug unik dari title
	 * @param string $title
	 * @param int $currentId (opsional, untuk exclude saat cek duplikat)
	 * @return string
	 */
	private function generateUniqueSlug($title, $currentId = 0) {
		$slug = slugify($title);
		$originalSlug = $slug;

		$stmt = $this->pdo->prepare('SELECT id FROM articles WHERE slug = ? AND id != ?');
		$i = 1;

		while (true) {
			$stmt->execute([$slug, $currentId]);
			if (!$stmt->fetch()) {
				break; // slug unik
			}
			$slug = $originalSlug . '-' . $i++;
		}

		return $slug;
	}

	public function create($title, $content, $hashtags = '') {
		$now = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
		$slug = $this->generateUniqueSlug($title);

		$content = trim($content ?? '');
		$byte_size = calculateByteSize($content);

		$stmt = $this->pdo->prepare("
			INSERT INTO articles (title, content, hashtags, slug, date_add, date_update, byte_size)
			VALUES (?, ?, ?, ?, ?, ?, ?)
		");
		$stmt->execute([$title, $content, $hashtags, $slug, $now, $now, $byte_size]);
		$articleId = $this->pdo->lastInsertId();
		
		// Update related articles
		if (function_exists('updateRelatedArticles')) {
			updateRelatedArticles($this->pdo, $articleId, $content);
		}
		
		return $articleId;
	}

	public function update($id, $title, $content, $hashtags = '') {
		$now = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
		$slug = $this->generateUniqueSlug($title, $id);

		$content = trim($content ?? '');
		$byte_size = calculateByteSize($content);

		$stmt = $this->pdo->prepare("
			UPDATE articles
			SET title = ?
			, 	content = ?
			, 	hashtags = ?
			, 	slug = ?
			, 	date_update = ?
			, 	byte_size = ?
			,	is_replicated = 0           -- RESET REPLIKA KETIKA DIEDIT
			,	replicated_at = NULL         -- HAPUS TANGGAL REPLIKA
			WHERE id = ?
		");
		$stmt->execute([$title, $content, $hashtags, $slug, $now, $byte_size, $id]);
		
		// Update related articles
		if (function_exists('updateRelatedArticles')) {
			updateRelatedArticles($this->pdo, $id, $content);
		}
		
		return true;
	}

	public function syncHashtags($oldHashtags, $newHashtags) {
		$oldTags = $oldHashtags ? array_filter(array_map('trim', explode(',', $oldHashtags))) : [];
		$newTags = $newHashtags ? array_filter(array_map('trim', explode(',', $newHashtags))) : [];

		// KURANGI LAMA (SQLite-safe)
		foreach ($oldTags as $tag) {
			if (!in_array($tag, $newTags)) {
				$this->pdo->prepare("
					UPDATE hashtags 
					SET num_article = CASE 
						WHEN num_article > 0 THEN num_article - 1 
						ELSE 0 
					END 
					WHERE hashtag = ?
				")->execute([$tag]);
			}
		}

		// TAMBAH BARU (KOMPATIBEL SEMUA VERSI)
		foreach ($newTags as $tag) {
			if ($tag === '') continue;

			// 1. INSERT JIKA BELUM ADA
			$this->pdo->prepare("INSERT OR IGNORE INTO hashtags (hashtag, num_article, is_allow) VALUES (?, 0, 1)")->execute([$tag]);

			// 2. TAMBAH +1 SELALU (BARU ATAU LAMA)
			$this->pdo->prepare("UPDATE hashtags SET num_article = num_article + 1, is_allow = 1 WHERE hashtag = ?")->execute([$tag]);
		}
	}

// BAWAH PUBLIC ---------------------------------------------


	/**
	 * Ambil semua artikel dengan paginasi dan pencarian
	 * @param int $limit
	 * @param int $offset
	 * @param string $search
	 * @return array ['data' => [], 'total' => int]
	 */

	public function getAll($limit = 10, $offset = 0, $search = '', $hashtag = '') {
		$params = [];
		$where = ['is_publish = 1'];
		if ($search) {
			$where[] = "(title LIKE ? OR content LIKE ? OR hashtags LIKE ?)";
			$params[] = "%$search%";
			$params[] = "%$search%";
			$params[] = "%$search%";
		}
		if ($hashtag) {
			$where[] = "hashtags LIKE ?";
			$params[] = "%#$hashtag%";
		}
		$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

		// TOTAL
		$totalStmt = $this->pdo->prepare("SELECT COUNT(*) FROM articles $whereClause");
		$totalStmt->execute($params);
		$total = (int)$totalStmt->fetchColumn();

		// DATA
		$sql = "SELECT id, title, slug, content, date_add, views, hashtags
				FROM articles $whereClause
				ORDER BY date_add DESC
				LIMIT ? OFFSET ?";
		$params[] = $limit;
		$params[] = $offset;

		$stmt = $this->pdo->prepare($sql);
		$stmt->execute($params);
		$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

		return ['data' => $data, 'total' => $total];
	}

	public function search($query, $limit = 10, $offset = 0) {
		$searchTerm = '%' . $query . '%';

		// TOTAL
		$totalStmt = $this->pdo->prepare("
			SELECT COUNT(*) FROM articles 
			WHERE is_publish = 1 
			  AND (title LIKE ? OR content LIKE ? OR hashtags LIKE ?)
		");
		$totalStmt->execute([$searchTerm, $searchTerm, $searchTerm]);
		$total = (int)$totalStmt->fetchColumn();

		// DATA
		$stmt = $this->pdo->prepare("
			SELECT id, title, slug, content, date_add, views, hashtags
			FROM articles 
			WHERE is_publish = 1 
			  AND (title LIKE ? OR content LIKE ? OR hashtags LIKE ?)
			ORDER BY date_add DESC
			LIMIT ? OFFSET ?
		");
		$stmt->execute([$searchTerm, $searchTerm, $searchTerm, $limit, $offset]);

		return [
			'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
			'total' => $total
		];
	}

	/**
	 * Ambil satu artikel berdasarkan ID
	 * Jika slug kosong → generate dari title + update DB
	 * @param int $id
	 * @return array|null
	 */
	public function getById($id) {
		if ($id <= 0) return null;

		$stmt = $this->pdo->prepare('SELECT * FROM articles WHERE id = ? AND is_publish = 1');
		$stmt->execute([$id]);
		$article = $stmt->fetch(PDO::FETCH_ASSOC);

		if (!$article) return null;

		// CEK & GENERATE SLUG JIKA KOSONG
		if (empty($article['slug'])) {
			$slug = $this->generateUniqueSlug($article['title'], $article['id']);
			
			// UPDATE DB
			$updateStmt = $this->pdo->prepare('UPDATE articles SET slug = ? WHERE id = ?');
			$updateStmt->execute([$slug, $article['id']]);

			$article['slug'] = $slug; // update array
		}

		return $article;
	}

	/**
	 * Ambil satu artikel berdasarkan ID
	 * Jika slug kosong → generate dari title + update DB
	 * @param int $id
	 * @return array|null
	 */
	public function getByToken($token) {
		if ($token === '') return null;

		$stmt = $this->pdo->prepare('SELECT * FROM articles WHERE token = ? AND is_publish = 1');
		$stmt->execute([$token]);
		$article = $stmt->fetch(PDO::FETCH_ASSOC);

		if (!$article) return null;

		return $article;
	}

	public function getBySlug($slug) {
		$stmt = $this->pdo->prepare("SELECT * FROM articles WHERE slug = ? AND is_publish = 1 LIMIT 1");
		$stmt->execute([$slug]);
		return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
	}

	public function incrementViews($id) {
		$stmt = $this->pdo->prepare("UPDATE articles SET views = COALESCE(views, 0) + 1 WHERE id = ?");
		$stmt->execute([$id]);
		// CATATAN KUNJUNGAN HARIAN: 1 baris per kunjungan (ringan), dipakai
		// untuk grafik tren per-hari di halaman articles.
		try {
			$log = $this->pdo->prepare("INSERT INTO article_visit_log (article_id, visit_date) VALUES (?, ?)");
			$log->execute([$id, date('Y-m-d')]);
		} catch (Exception $e) {
			// Tabel belum ada / gagal log: jangan ganggu tampilan artikel
		}
	}

	/**
	 * Tren kunjungan per-hari (dari article_visit_log).
	 * Return: [['date' => 'Y-m-d', 'total' => N], ...] panjang = $days, hari kosong = 0.
	 */
	public function getVisitTrend($days = 30) {
		$days = max(1, min(365, (int)$days));
		$cutoff = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
		$stmt = $this->pdo->prepare("SELECT visit_date, COUNT(*) AS total FROM article_visit_log WHERE visit_date >= ? GROUP BY visit_date");
		$stmt->execute([$cutoff]);
		$map = [];
		foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
			$map[$row['visit_date']] = (int)$row['total'];
		}
		// Isi deret hari lengkap (hari tanpa kunjungan = 0) supaya grafik kontinu
		$series = [];
		for ($i = $days - 1; $i >= 0; $i--) {
			$d = date('Y-m-d', strtotime("-$i days"));
			$series[] = ['date' => $d, 'total' => isset($map[$d]) ? (int)$map[$d] : 0];
		}
		return $series;
	}

	/**
	 * GRAFIK PERTUMBUHAN per hari: judul artikel baru, komentar, komentator unik,
	 * dan internal link baru ([[Judul::token]] di konten artikel yang dibuat hari itu).
	 * Return: [['date'=>'Y-m-d','articles'=>n,'comments'=>n,'commenters'=>n,'links'=>n], ...]
	 */
	public function getGrowthTrend($days = 30) {
		$days = max(1, min(365, (int)$days));
		$cutoff = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));

		// Artikel baru per hari
		$stmt = $this->pdo->prepare("SELECT date(date_add) AS d, COUNT(*) AS c FROM articles WHERE date_add >= ? GROUP BY date(date_add)");
		$stmt->execute([$cutoff]);
		$artMap = [];
		foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) { $artMap[$r['d']] = (int)$r['c']; }

		// Komentar + komentator unik (email berbeda) per hari
		$stmt = $this->pdo->prepare("SELECT date(date_add) AS d, COUNT(*) AS c, COUNT(DISTINCT email) AS u FROM comments WHERE date_add >= ? GROUP BY date(date_add)");
		$stmt->execute([$cutoff]);
		$comMap = []; $uniMap = [];
		foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
			$comMap[$r['d']] = (int)$r['c'];
			$uniMap[$r['d']] = (int)$r['u'];
		}

		// Internal link [[Judul::token]] per hari (dikelompokkan ke tanggal pembuatan artikel)
		$stmt = $this->pdo->prepare("SELECT id, title, content, date(date_add) AS d FROM articles WHERE date_add >= ?");
		$stmt->execute([$cutoff]);
		$linkMap = [];
		foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $a) {
			$n = preg_match_all('/\[\[[^\]\r\n]+::[^\]\r\n]+\]\]/', (string)$a['content']);
			if ($n > 0) { $linkMap[$a['d']] = ($linkMap[$a['d']] ?? 0) + $n; }
		}

		// Isi deret hari lengkap (hari tanpa aktivitas = 0) supaya grafik kontinu
		$series = [];
		for ($i = $days - 1; $i >= 0; $i--) {
			$d = date('Y-m-d', strtotime("-$i days"));
			$series[] = [
				'date' => $d,
				'articles' => isset($artMap[$d]) ? $artMap[$d] : 0,
				'comments' => isset($comMap[$d]) ? $comMap[$d] : 0,
				'commenters' => isset($uniMap[$d]) ? $uniMap[$d] : 0,
				'links' => isset($linkMap[$d]) ? $linkMap[$d] : 0,
			];
		}
		return $series;
	}

	/**
	 * Artikel yang PALING BANYAK direferensikan dari internal link [[Judul::token]]
	 * di konten artikel lain. Return: [['title','article_id','is_publish','ref_count'], ...]
	 */
	public function getTopReferenced($limit = 10) {
		$limit = max(1, min(50, (int)$limit));
		$rows = $this->pdo->query("SELECT title, content FROM articles")->fetchAll(PDO::FETCH_ASSOC);
		$counts = []; // judul target => jumlah referensi
		foreach ($rows as $a) {
			$sourceTitle = trim((string)$a['title']);
			preg_match_all('/\[\[([^\]\r\n]+)::[^\]\r\n]+\]\]/', (string)$a['content'], $m);
			foreach ($m[1] as $raw) {
				$target = trim($raw);
				if ($target === '' || $target === $sourceTitle) continue; // abaikan link ke diri sendiri
				$counts[$target] = ($counts[$target] ?? 0) + 1;
			}
		}
		arsort($counts);
		$top = array_slice($counts, 0, $limit, true);
		if (!$top) return [];
		// Resolusi judul target ke artikel (id + status publish) untuk link di UI
		$in = implode(',', array_fill(0, count($top), '?'));
		$stmt = $this->pdo->prepare("SELECT id, title, is_publish FROM articles WHERE title IN ($in)");
		$stmt->execute(array_keys($top));
		$byTitle = [];
		foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) { $byTitle[$r['title']] = $r; }
		$out = [];
		foreach ($top as $title => $cnt) {
			$art = isset($byTitle[$title]) ? $byTitle[$title] : null;
			$out[] = [
				'title' => $title,
				'article_id' => $art ? (int)$art['id'] : null,
				'is_publish' => $art ? (int)$art['is_publish'] : null,
				'ref_count' => (int)$cnt,
			];
		}
		return $out;
	}

	/**
	 * Komentar yang paling banyak dibalas (Top Thread) — hitung dari parent_id.
	 * $days > 0: hanya balasan dalam N hari terakhir yang dihitung.
	 * Return: [['id','name','content','article_id','article_title','reply_count'], ...]
	 */
	public function getTopCommentThreads($limit = 5, $days = 0) {
		$limit = max(1, min(20, (int)$limit));
		$days = max(0, (int)$days);
		$sql = "SELECT c.id, c.name, c.content, c.article_id, a.title AS article_title, COUNT(r.id) AS reply_count
				FROM comments c
				JOIN comments r ON r.parent_id = c.id AND r.is_approved = 1
				JOIN articles a ON a.id = c.article_id";
		$params = [];
		if ($days > 0) {
			$sql .= " WHERE r.date_add >= ?";
			$params[] = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
		}
		$sql .= " GROUP BY c.id, c.name, c.content, c.article_id, a.title
				  ORDER BY reply_count DESC, c.id DESC
				  LIMIT $limit";
		$stmt = $this->pdo->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
		foreach ($rows as &$r) {
			$r['reply_count'] = (int)$r['reply_count'];
			// Potongan komentar singkat untuk widget
			$content = trim((string)$r['content']);
			$cut = function_exists('mb_substr') ? mb_substr($content, 0, 90) : substr($content, 0, 90);
			if (strlen($content) > 90) $cut .= '...';
			$r['content'] = $cut;
		}
		return $rows;
	}

	/* ================= STATISTIK PERKEMBANGAN ARTIKEL ================= */

	/** Catat aksi pembaca: copy_md / download_pdf / download_md (1 insert per aksi) */
	public function logArticleAction($articleId, $action) {
		$allowed = ['copy_md', 'download_pdf', 'download_md'];
		if (!in_array($action, $allowed, true)) return false;
		$stmt = $this->pdo->prepare("INSERT INTO article_action_log (article_id, action, action_date) VALUES (?, ?, ?)");
		return $stmt->execute([(int)$articleId, $action, date('Y-m-d')]);
	}

	/** Rekap vote artikel: ['benar'=>n,'meragukan'=>n,'salah_total'=>n,'total'=>n,'my_vote'=>..null] */
	public function getArticleVotes($articleId, $userId = null) {
		$stmt = $this->pdo->prepare("SELECT vote, COUNT(*) AS n FROM article_votes WHERE article_id = ? GROUP BY vote");
		$stmt->execute([(int)$articleId]);
		$out = ['benar' => 0, 'meragukan' => 0, 'salah_total' => 0, 'total' => 0, 'my_vote' => null];
		foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
			if (isset($out[$row['vote']])) { $out[$row['vote']] = (int)$row['n']; $out['total'] += (int)$row['n']; }
		}
		if ($userId) {
			$v = $this->pdo->prepare("SELECT vote FROM article_votes WHERE article_id = ? AND user_id = ?");
			$v->execute([(int)$articleId, (int)$userId]);
			$mine = $v->fetchColumn();
			if ($mine !== false) $out['my_vote'] = $mine;
		}
		return $out;
	}

	/** Simpan/update vote pembaca (WAJIB dipanggil hanya untuk user bersesi login) */
	public function voteArticle($articleId, $userId, $vote) {
		$allowed = ['benar', 'meragukan', 'salah_total'];
		if (!in_array($vote, $allowed, true)) return false;
		// Upsert: 1 vote per user per artikel (pilih ulang = ganti)
		$stmt = $this->pdo->prepare("INSERT OR REPLACE INTO article_votes (article_id, user_id, vote) VALUES (?, ?, ?)");
		return $stmt->execute([(int)$articleId, (int)$userId, $vote]);
	}

	/** 10 artikel tercepat dikomentari (selisih tanggal artikel -> komentar pertama, detik) */
	public function getFastestCommented($limit = 10) {
		$limit = max(1, min(20, (int)$limit));
		$sql = "SELECT a.id, a.title, a.date_add AS article_date, MIN(c.date_add) AS first_comment,
				CAST((julianday(MIN(c.date_add)) - julianday(a.date_add)) * 86400 AS INTEGER) AS seconds
				FROM articles a
				JOIN comments c ON c.article_id = a.id AND c.is_approved = 1
				WHERE a.is_publish = 1 AND a.date_add IS NOT NULL AND c.date_add IS NOT NULL
				GROUP BY a.id, a.title, a.date_add
				HAVING seconds >= 0
				ORDER BY seconds ASC, a.id DESC
				LIMIT $limit";
		return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
	}

	/** 10 artikel butuh promosi: publish >= 7 hari dengan kunjungan paling sedikit */
	public function getNeedsPromotion($limit = 10) {
		$limit = max(1, min(20, (int)$limit));
		$cutoff = date('Y-m-d H:i:s', strtotime('-7 days'));
		$sql = "SELECT a.id, a.title, a.views, a.date_add,
				(SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.is_approved = 1) AS comment_count
				FROM articles a
				WHERE a.is_publish = 1 AND a.date_add <= ?
				ORDER BY a.views ASC, a.date_add ASC
				LIMIT $limit";
		$stmt = $this->pdo->prepare($sql);
		$stmt->execute([$cutoff]);
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	/** 10 artikel dengan copy markdown / unduh PDF / unduh markdown terbanyak */
	public function getTopActionArticles($limit = 10) {
		$limit = max(1, min(20, (int)$limit));
		$sql = "SELECT a.id, a.title,
				SUM(CASE WHEN l.action = 'copy_md' THEN 1 ELSE 0 END) AS copy_md,
				SUM(CASE WHEN l.action = 'download_pdf' THEN 1 ELSE 0 END) AS download_pdf,
				SUM(CASE WHEN l.action = 'download_md' THEN 1 ELSE 0 END) AS download_md,
				COUNT(*) AS total
				FROM article_action_log l
				JOIN articles a ON a.id = l.article_id
				GROUP BY a.id, a.title
				ORDER BY total DESC, a.id DESC
				LIMIT $limit";
		return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
	}

	/** Rekap vote per artikel (bahan ranking benar/meragukan/salah total + agregat penulis) */
	public function getVoteSummary($limit = 100) {
		$limit = max(1, min(500, (int)$limit));
		$sql = "SELECT a.id, a.title,
				SUM(CASE WHEN v.vote = 'benar' THEN 1 ELSE 0 END) AS benar,
				SUM(CASE WHEN v.vote = 'meragukan' THEN 1 ELSE 0 END) AS meragukan,
				SUM(CASE WHEN v.vote = 'salah_total' THEN 1 ELSE 0 END) AS salah_total,
				COUNT(*) AS total
				FROM article_votes v
				JOIN articles a ON a.id = v.article_id
				GROUP BY a.id, a.title
				ORDER BY total DESC, a.id DESC
				LIMIT $limit";
		return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
	}

	/** Statistik dasar per artikel (views + komentar + vote) untuk agregasi penulis */
	public function getArticleBaseStats() {
		$sql = "SELECT a.id, a.title, a.views,
				(SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id AND c.is_approved = 1) AS comment_count,
				(SELECT COUNT(*) FROM article_votes v WHERE v.article_id = a.id AND v.vote = 'benar') AS vote_benar,
				(SELECT COUNT(*) FROM article_votes v WHERE v.article_id = a.id AND v.vote = 'meragukan') AS vote_meragukan,
				(SELECT COUNT(*) FROM article_votes v WHERE v.article_id = a.id AND v.vote = 'salah_total') AS vote_salah_total
				FROM articles a";
		return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
	}

	/** 10 komentator paling aktif: jumlah artikel berbeda yang dikomentarinya */
	public function getActiveCommenters($limit = 10) {
		$limit = max(1, min(20, (int)$limit));
		$sql = "SELECT name, email,
				COUNT(DISTINCT article_id) AS article_count,
				COUNT(*) AS comment_count
				FROM comments
				WHERE is_approved = 1 AND email IS NOT NULL AND email != ''
				GROUP BY email, name
				ORDER BY article_count DESC, comment_count DESC, name ASC
				LIMIT $limit";
		return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
	}

	public function getByTitle($title, $requirePublished = false) {
		// Bersihkan title dari karakter * dan whitespace
		$title = trim(ltrim($title, '*'));
		$title = str_replace('*', '', $title);
		
		// Decode URL encoding jika ada (untuk keamanan dari double encoding)
		$title = urldecode($title);
		$title = trim($title);

		// Query dengan atau tanpa filter is_publish berdasarkan parameter
		$publishFilter = $requirePublished ? ' AND is_publish = 1' : '';
		
		$stmt = $this->pdo->prepare("SELECT id, title, slug, content, hashtags, date_add, date_update, byte_size, is_publish FROM articles WHERE title = ?{$publishFilter} LIMIT 1");
		$stmt->execute([$title]);
		$result = $stmt->fetch(PDO::FETCH_ASSOC);
		
		if (!$result) {
			// Coba cari dengan LIKE untuk case-insensitive dan handling whitespace
			$stmt = $this->pdo->prepare("SELECT id, title, slug, content, hashtags, date_add, date_update, byte_size, is_publish FROM articles WHERE LOWER(TRIM(title)) = LOWER(TRIM(?)){$publishFilter} LIMIT 1");
			$stmt->execute([$title]);
			$result = $stmt->fetch(PDO::FETCH_ASSOC);
		}
		
		return $result ?: null;
	}

	public function extractReferences($content) {
		$references = [];
		$pdo = $this->pdo;

		// 1. [[*Judul]] → hanya jika TIDAK mengandung "::" (artinya bukan format ID/token)
		preg_match_all('/\[\[\*([^\]]+)\]\]/', $content, $matches);

		foreach ($matches[1] as $rawTitle) {
			$title = trim($rawTitle);

			// === CEGAH PROSES JUDUL YANG MENGANDUNG "::" ===
			if (strpos($title, '::') !== false) {
				// Ini kemungkinan besar [[*Judul::token]] → skip pencarian title
				continue;
			}

			if ($title === '') continue;

			$stmt = $pdo->prepare("SELECT id FROM articles WHERE title = ? AND is_publish = 1 LIMIT 1");
			$stmt->execute([$title]);
			$id = $stmt->fetchColumn();

			if ($id) {
				$references[] = (int)$id;
			} else {
				$this->saveEmptyTitle($title); // Hanya masuk jika benar-benar title murni
			}
		}

		// 2. [[Nama::ID]] atau [[Nama::token-abc123]] → ambil berdasarkan ID atau token
		preg_match_all('/\[\[([^]:]+)::([^]]+)\]\]/', $content, $matches);

		foreach ($matches[2] as $ref) {
			$ref = trim($ref);
			if ($ref === '') continue;

			$id = 0;

			// Coba sebagai ID numerik dulu
			if (is_numeric($ref) && (int)$ref > 0) {
				$id = (int)$ref;
			} else {
				// Kalau bukan angka → coba cari via token
				$stmt = $pdo->prepare("SELECT id FROM articles WHERE token = ? AND is_publish = 1 LIMIT 1");
				$stmt->execute([$ref]);
				$id = (int)$stmt->fetchColumn();
			}

			if ($id > 0) {
				$references[] = $id;
			}
			// Tidak perlu saveEmptyTitle() karena ini bukan link judul
		}

		$references = array_unique($references);
		return !empty($references) ? json_encode($references) : null;
	}

	private function saveEmptyTitle($title) {
		$pdo = $this->pdo;
		$stmt = $pdo->prepare("INSERT OR REPLACE INTO empty_title (title) VALUES (?)");
		$stmt->execute([$title]);
	}

	/**
	 * Cari artikel terkait berdasarkan keyword di title, content, atau hashtag
	 * @param string $keyword
	 * @param int $currentId (opsional, exclude artikel sendiri)
	 * @param int $limit
	 * @return array
	 */
	public function getRelatedArticles($keyword, $currentId = 0, $limit = 5) {
		$keyword = trim($keyword);
		if ($keyword === '') return [];

		$searchTerm = '%' . $keyword . '%';
		$params = [$searchTerm, $searchTerm, $searchTerm];
		$where = "(title LIKE ? OR content LIKE ? OR hashtags LIKE ?)";
		if ($currentId > 0) {
			$where .= " AND id != ?";
			$params[] = $currentId;
		}
		$where .= " AND is_publish = 1";

		$sql = "SELECT id, title FROM articles WHERE $where ORDER BY 
				(CASE 
					WHEN title LIKE ? THEN 3
					WHEN hashtags LIKE ? THEN 2
					ELSE 1 
				END) DESC, date_update DESC 
				LIMIT ?";

		$params[] = $searchTerm;
		$params[] = $searchTerm;
		$params[] = $limit;

		$stmt = $this->pdo->prepare($sql);
		$stmt->execute($params);
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

// REPLIKA DB -----------------------------------------------------------------
// REPLIKA DB -----------------------------------------------------------------
// REPLIKA DB -----------------------------------------------------------------
// REPLIKA DB -----------------------------------------------------------------


	public function createReplicaCluster() {
		ini_set('memory_limit', '512M');
		$clustersDir = APP_PATH . '/storage/replika/clusters';

		// Pastikan folder ada
		if (!is_dir($clustersDir) && !mkdir($clustersDir, 0755, true)) {
			return ['success' => false, 'message' => 'Gagal buat folder replika'];
		}

		$now = date('Y-m-d H:i:s');
		$replicatedCount = 0;
		$replicatedList  = []; // ← Untuk menyimpan token + judul

		// 1. Ambil 10 artikel acak
		$stmt = $this->pdo->query("SELECT * FROM articles WHERE 1 AND is_replicated = 0 ORDER BY RANDOM() LIMIT 50");
	   
		while ($art = $stmt->fetch(PDO::FETCH_ASSOC)) {
			$month    = getMonthClusterName($art['date_add']);
			$filePath = "$clustersDir/$month.json";
			$needWrite = false;

			// 2. Cek apakah perlu ditulis
			if ($art['is_replicated'] == 1) {
				if (file_exists($filePath)) {
					$content = file_get_contents($filePath);
					$found = $content !== false && (
						strpos($content, '"id":'.$art['id']) !== false ||
						strpos($content, '"id": '.$art['id']) !== false ||
						strpos($content, '"id":"'.$art['id'].'"') !== false
					);
					if ($found) {
						continue; // sudah ada → lewatkan
					}
				}
				$needWrite = true;
			} else {
				$needWrite = true;
			}

			// 3. & 4. Tulis ke file JSON + simpan ke list
			if ($needWrite) {
				$data = rowToBinary($art, $this->pdo);

				$handle = fopen($filePath, file_exists($filePath) ? 'c+' : 'w');
				if ($handle) {
					fseek($handle, -1, SEEK_END);
					if (ftell($handle) <= 1) {
						fwrite($handle, "[\n");
					} else {
						fseek($handle, -1, SEEK_END);
						fwrite($handle, ",\n");
					}
					fwrite($handle, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
					fwrite($handle, "\n]");
					fclose($handle);

					// Update DB
					$this->pdo->prepare("
						UPDATE articles SET is_replicated = 1, replicated_at = ? WHERE id = ?
					")->execute([$now, $art['id']]);

					$replicatedCount++;

					// Tambahkan ke list: token + title
					$replicatedList[] = $art['token'] . ' ' . $art['title'];
				}
			}
			unset($art);
		}
		$newline = '
';
		// Format list jadi string rapi dengan newline
		$listText = $replicatedList ? implode($newline, $replicatedList) : 'Tidak ada artikel yang direplika kali ini.';

		return [
			'success'            => true,
			'articles_processed' => $replicatedCount,
			'message'            => "Replika selesai! $replicatedCount artikel berhasil diproses.",
			'path'               => 'storage/replika/clusters/',
			'list'               => htmlentities($listText)
		];
	}

	// === METHODS FOR API ABSTRACTION ===

	/**
	 * Check if article with given slug already exists (excluding current article)
	 */
	public function slugExists($slug, $excludeId = 0) {
		$stmt = $this->pdo->prepare("SELECT id FROM articles WHERE slug = ? AND id != ?");
		$stmt->execute([$slug, $excludeId]);
		return $stmt->fetch() !== false;
	}

	/**
	 * Check if article with given title already exists
	 */
	public function titleExists($title) {
		$stmt = $this->pdo->prepare("SELECT id FROM articles WHERE title = ? LIMIT 1");
		$stmt->execute([$title]);
		return $stmt->fetch() !== false;
	}

	/**
	 * Publish or unpublish article
	 */
	public function setPublished($id, $isPublish = 1) {
		$stmt = $this->pdo->prepare("UPDATE articles SET is_publish = ? WHERE id = ?");
		return $stmt->execute([$isPublish ? 1 : 0, $id]);
	}

	/**
	 * Get empty titles not yet created as articles
	 */
	public function getEmptyTitles() {
		// Total SEBENAR semua judul di empty_title (tidak terpotong LIMIT) -
		// dipakai heading "Judul Wiki Belum Dibuat (N judul)" agar selalu akurat
		// setelah INSERT/DELETE di tabel empty_title.
		$total = (int) $this->pdo->query("SELECT COUNT(*) FROM empty_title")->fetchColumn();

		$stmt = $this->pdo->query("
			SELECT et.id, et.title,
				   CASE WHEN a.id IS NOT NULL THEN 1 ELSE 0 END AS exists_in_articles,
				   (SELECT COUNT(*) FROM articles a2
					WHERE instr(a2.content, '[[*' || et.title || ']]') > 0) AS usage_count
			FROM empty_title et
			LEFT JOIN articles a ON LOWER(a.title) = LOWER(et.title)
			ORDER BY et.id DESC 
			LIMIT 50
		");
		$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

		return ['total' => $total, 'items' => $items];
	}

	/**
	 * Delete empty title
	 */
	public function deleteEmptyTitle($title) {
		$stmt = $this->pdo->prepare("DELETE FROM empty_title WHERE title = ?");
		return $stmt->execute([$title]);
	}

	/**
	 * Cari artikel yang kontennya memuat referensi wiki [[*Judul]] persis
	 * (dipakai tombol "Sesuaikan konteks di artikel" pada daftar empty titles)
	 */
	public function findWikiContext($title) {
		$needle = '[[*' . $title . ']]';
		// instr() = pencocokan substring persis (aman dari wildcard LIKE % _)
		$stmt = $this->pdo->prepare("SELECT id, title FROM articles WHERE instr(content, ?) > 0 ORDER BY id DESC");
		$stmt->execute([$needle]);
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	/**
	 * Ganti SEMUA referensi [[*Judul]] menjadi teks judul polos (hapus penanda wiki)
	 * di seluruh artikel yang memuatnya, lalu hapus judul dari daftar empty_title.
	 * @return int jumlah artikel yang diperbarui
	 */
	public function replaceWikiContext($title) {
		$needle = '[[*' . $title . ']]';
		$plain  = $title;
		$stmt = $this->pdo->prepare("
			UPDATE articles
			SET content = replace(content, ?, ?),
				date_update = CURRENT_TIMESTAMP,
				byte_size = LENGTH(replace(content, ?, ?))
			WHERE instr(content, ?) > 0
		");
		$stmt->execute([$needle, $plain, $needle, $plain, $needle]);
		$updated = $stmt->rowCount();

		if ($updated > 0) {
			// tidak ada lagi [[*Judul]] -> bersihkan dari daftar empty_title
			$this->deleteEmptyTitle($title);
		}
		return $updated;
	}

	/**
	 * Cleanup empty titles that already exist in articles
	 */
	public function cleanupEmptyTitles() {
		$deleted = 0;
		$stmt = $this->pdo->query("
			SELECT et.title 
			FROM empty_title et
			INNER JOIN articles a ON LOWER(a.title) = LOWER(et.title)
		");
		
		while ($row = $stmt->fetch()) {
			$this->deleteEmptyTitle($row['title']);
			$deleted++;
		}
		
		return $deleted;
	}

	/**
	 * Get hashtag suggestions
	 */
	public function getHashtagSuggestions($q) {
		if (trim($q) === '') {
			return [];
		}

		$stmt = $this->pdo->prepare("
			SELECT hashtag, num_article 
			FROM hashtags 
			WHERE hashtag LIKE ? 
			  AND is_allow = 1 
			ORDER BY num_article DESC 
			LIMIT 10
		");
		$stmt->execute(["%$q%"]);
		$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

		// Increment search count
		foreach ($results as $row) {
			$this->pdo->prepare("UPDATE hashtags SET num_search = num_search + 1 WHERE hashtag = ?")
				->execute([$row['hashtag']]);
		}

		return $results;
	}

	/**
	 * Get comment count for article
	 */
	public function getCommentCount($articleId) {
		$stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM comments WHERE article_id = ?");
		$stmt->execute([$articleId]);
		$result = $stmt->fetch(PDO::FETCH_ASSOC);
		
		$stmtPending = $this->pdo->prepare("SELECT COUNT(*) as pending FROM comments WHERE article_id = ? AND is_approved = 0");
		$stmtPending->execute([$articleId]);
		$pendingResult = $stmtPending->fetch(PDO::FETCH_ASSOC);
		
		return [
			'count' => (int)$result['count'],
			'pending' => (int)$pendingResult['pending']
		];
	}

	/**
	 * Get all comments for article
	 */
	public function getComments($articleId, $approvedOnly = true) {
		$sql = "SELECT id, parent_id, name, email, content, is_approved, date_add FROM comments WHERE article_id = ?";
		if ($approvedOnly) {
			$sql .= " AND is_approved = 1";
		}
		$sql .= " ORDER BY date_add ASC";
		
		$stmt = $this->pdo->prepare($sql);
		$stmt->execute([$articleId]);
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	/**
	 * Add comment
	 */
	public function addComment($articleId, $parentId, $name, $email, $content) {
		// Check if article exists and allows comments
		$stmt = $this->pdo->prepare("SELECT allow_comments FROM articles WHERE id = ?");
		$stmt->execute([$articleId]);
		$article = $stmt->fetch(PDO::FETCH_ASSOC);
		
		if (!$article || $article['allow_comments'] != 1) {
			return ['error' => 'Article not found or comments disabled'];
		}
		
		$stmt = $this->pdo->prepare("
			INSERT INTO comments (article_id, parent_id, name, email, content, is_approved, date_add)
			VALUES (?, ?, ?, ?, ?, 0, datetime('now', 'localtime'))
		");
		// Konten komentar kini HTML kaya (editor B/I/U/Link) — disanitasi whitelist sebelum disimpan.
		$stmt->execute([$articleId, $parentId, htmlspecialchars($name), htmlspecialchars($email), self::sanitizeCommentHtml($content)]);
		
		return ['success' => true];
	}

	/**
	 * Sanitasi HTML komentar (whitelist tag + atribut aman).
	 * Editor komentar kaya (B/I/U/Link + link card artikel) mengirim HTML;
	 * semua tag/atribut lain (termasuk event handler & javascript:) dibuang.
	 */
	public static function sanitizeCommentHtml($html) {
		$html = (string)$html;
		$allowed = '<b><strong><i><em><u><a><br><p><div><span><img>';
		$html = strip_tags($html, $allowed);
		if ($html === '' || !class_exists('DOMDocument')) {
			// Fallback tanpa DOMDocument: buang atribut berbahaya via regex
			$html = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
			$html = preg_replace('/\s(href|src)\s*=\s*("|\')\s*(javascript|data(?!:image\/))[^"\']*\2/i', '', $html);
			return $html;
		}
		$doc = new DOMDocument();
		libxml_use_internal_errors(true);
		$doc->loadHTML('<?xml encoding="utf-8"?><body><div id="__comment_wrap">' . $html . '</div></body>');
		libxml_clear_errors();
		$wrap = $doc->getElementById('__comment_wrap');
		if (!$wrap) return $html;

		$tagAttrs = [
			'a'   => ['href', 'target', 'rel', 'class'],
			'img' => ['src', 'alt', 'class', 'loading', 'width', 'height'],
		];
		$commonAttrs = ['class'];

		foreach (iterator_to_array($wrap->getElementsByTagName('*')) as $el) {
			$tag = strtolower($el->tagName);
			$allow = array_merge($commonAttrs, $tagAttrs[$tag] ?? []);
			foreach (iterator_to_array($el->attributes) as $attr) {
				$name = strtolower($attr->nodeName);
				$value = $attr->nodeValue;
				$keep = in_array($name, $allow, true) && strpos($name, 'on') !== 0;
				if ($keep && ($name === 'href' || $name === 'src')) {
					$v = trim($value);
					$ok = preg_match('/^(https?:\/\/|\/|#|mailto:)/i', $v)
						|| ($name === 'src' && preg_match('/^data:image\//i', $v));
					if (!$ok) $keep = false;
				}
				if ($keep && $name === 'target') {
					$el->setAttribute('rel', 'noopener');
				}
				if (!$keep) $el->removeAttribute($attr->nodeName);
			}
		}

		$out = '';
		foreach (iterator_to_array($wrap->childNodes) as $child) {
			$out .= $doc->saveHTML($child);
		}
		return trim($out);
	}

	/**
	 * Approve comment
	 */
	public function approveComment($commentId) {
		$stmt = $this->pdo->prepare("UPDATE comments SET is_approved = 1 WHERE id = ?");
		$stmt->execute([$commentId]);
		return $stmt->rowCount() > 0;
	}

	/** APPROVE MASSAL (tombol [Terima] setelah [Tandai Semua]) — kembalikan jumlah yang di-approve */
	public function approveCommentsBulk(array $commentIds) {
		$ids = array_values(array_unique(array_filter(array_map('intval', $commentIds), function ($v) { return $v > 0; })));
		if (!$ids) return 0;
		$in = implode(',', array_fill(0, count($ids), '?'));
		$stmt = $this->pdo->prepare("UPDATE comments SET is_approved = 1 WHERE id IN ($in) AND is_approved = 0");
		$stmt->execute($ids);
		return $stmt->rowCount();
	}

	/** TOLAK MASSAL (batalkan approval) — khusus komentar yang sudah approved; kembalikan jumlah yang ditolak */
	public function rejectCommentsBulk(array $commentIds) {
		$ids = array_values(array_unique(array_filter(array_map('intval', $commentIds), function ($v) { return $v > 0; })));
		if (!$ids) return 0;
		$in = implode(',', array_fill(0, count($ids), '?'));
		$stmt = $this->pdo->prepare("UPDATE comments SET is_approved = 0 WHERE id IN ($in) AND is_approved = 1");
		$stmt->execute($ids);
		return $stmt->rowCount();
	}

	/** RESOLUSI LINK ARTIKEL DI KOMENTAR: slug => {title, thumb}.
	 *  Thumb = gambar pertama di dalam konten (markdown ![alt](src) atau <img src>), null bila tidak ada. */
	public function getArticleLinksBySlugs(array $slugs) {
		$slugs = array_values(array_unique(array_filter(array_map('trim', $slugs), function ($s) { return $s !== ''; })));
		if (!$slugs) return [];
		$slugs = array_slice($slugs, 0, 50);	// batasi jumlah lookup per request
		$in = implode(',', array_fill(0, count($slugs), '?'));
		$stmt = $this->pdo->prepare("SELECT slug, title, content FROM articles WHERE slug IN ($in)");
		$stmt->execute($slugs);
		$map = [];
		foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
			$thumb = null;
			if (!empty($row['content']) && preg_match('/!\[[^\]]*\]\(([^)\s]+)/', $row['content'], $m)) {
				$thumb = $m[1];
			} elseif (!empty($row['content']) && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $row['content'], $m2)) {
				$thumb = $m2[1];
			}
			$map[$row['slug']] = ['title' => $row['title'], 'thumb' => $thumb];
		}
		return $map;
	}

	/** NAVIGASI MODAL KOMENTAR: id artikel terbaru (<) dan terlama (>) relatif terhadap artikel ini,
	 *  urutan date_add DESC (sama dengan urutan daftar artikel) */
	public function getArticleNeighbors($articleId, $onlyPending = false) {
		// $onlyPending = true  -> navigasi hanya antar artikel yang PUNYA komentar belum di-approve
		//                         (entry point kartu "Artikel dengan Komentar Belum Approval")
		// $onlyPending = false -> navigasi sepanjang seluruh list artikel (tombol [Komentar] / badge)
		//
		// Kasus khusus mode pending: artikel saat ini BARU saja habis pending-nya (semua komentar
		// selesai di-approve) sehingga tidak ada lagi di daftar pending. Navigasi tetap mengembalikan
		// kandidat pending TERDEKAT relatif terhadap posisi artikel di urutan penuh (date_add DESC):
		// next_id = pending terdekat yang LEBIH LAMA, prev_id = yang LEBIH BARU.
		$stmt = $this->pdo->prepare("
			SELECT a.id,
				EXISTS (SELECT 1 FROM comments pc WHERE pc.article_id = a.id AND pc.is_approved = 0) AS has_pending
			FROM articles a
			ORDER BY a.date_add DESC, a.id DESC
		");
		$stmt->execute();
		$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
		$fullIds = array_map('intval', array_column($rows, 'id'));
		$pendingIds = array_map('intval', array_column(array_filter($rows, function ($r) { return $r['has_pending']; }), 'id'));

		if (!$onlyPending) {
			$idx = array_search((int)$articleId, $fullIds, true);
			if ($idx === false) return ['prev_id' => null, 'next_id' => null];
			return [
				'prev_id' => $idx > 0 ? $fullIds[$idx - 1] : null,			// artikel lebih baru
				'next_id' => $idx < count($fullIds) - 1 ? $fullIds[$idx + 1] : null,	// artikel lebih lama
			];
		}

		$idx = array_search((int)$articleId, $pendingIds, true);
		if ($idx !== false) {
			return [
				'prev_id' => $idx > 0 ? $pendingIds[$idx - 1] : null,
				'next_id' => $idx < count($pendingIds) - 1 ? $pendingIds[$idx + 1] : null,
			];
		}

		// Artikel saat ini tidak (lagi) punya pending: cari pending terdekat di urutan penuh
		$fidx = array_search((int)$articleId, $fullIds, true);
		if ($fidx === false) return ['prev_id' => null, 'next_id' => null];
		$next = null; // lebih lama
		for ($i = $fidx + 1; $i < count($fullIds); $i++) {
			if (in_array($fullIds[$i], $pendingIds, true)) { $next = $fullIds[$i]; break; }
		}
		$prev = null; // lebih baru
		for ($i = $fidx - 1; $i >= 0; $i--) {
			if (in_array($fullIds[$i], $pendingIds, true)) { $prev = $fullIds[$i]; break; }
		}
		return ['prev_id' => $prev, 'next_id' => $next];
	}

	/** PENANDAAN EMAIL: map email => jumlah komentar yang sudah dihapus (untuk badge di modal komentar) */
	public function getCommenterDeletionFlags(array $emails) {
		$emails = array_values(array_unique(array_filter(array_map(function ($e) { return strtolower(trim((string)$e)); }, $emails))));
		if (!$emails) return [];
		$in = implode(',', array_fill(0, count($emails), '?'));
		$stmt = $this->pdo->prepare("SELECT email, deleted_count FROM commenter_deletion_stats WHERE email IN ($in)");
		$stmt->execute($emails);
		$map = [];
		foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) { $map[$r['email']] = (int)$r['deleted_count']; }
		return $map;
	}

	/**
	 * Delete comment
	 */
	public function deleteComment($commentId) {
		// Ambil email semua komentar yang akan terhapus (target + balasannya) SEBELUM DELETE
		// untuk menandai email komentator: jumlah komentar dihapus +1 per komentar
		$get = $this->pdo->prepare("SELECT email FROM comments WHERE id = ? OR parent_id = ?");
		$get->execute([$commentId, $commentId]);
		$emails = $get->fetchAll(PDO::FETCH_COLUMN);

		$stmt = $this->pdo->prepare("DELETE FROM comments WHERE id = ? OR parent_id = ?");
		$stmt->execute([$commentId, $commentId]);
		$deleted = $stmt->rowCount() > 0;

		if ($deleted && $emails) {
			// UPSERT: tambah 1 per komentar terhapus untuk email terkait
			$upd = $this->pdo->prepare("INSERT INTO commenter_deletion_stats (email, deleted_count, updated_at)
				VALUES (?, 1, datetime('now', 'localtime'))
				ON CONFLICT(email) DO UPDATE SET deleted_count = deleted_count + 1, updated_at = datetime('now', 'localtime')");
			foreach ($emails as $em) { $upd->execute([strtolower(trim((string)$em))]); }
		}
		return $deleted;
	}

	/**
	 * Get articles with pending comments
	 */
	public function getArticlesWithPendingComments() {
		$stmt = $this->pdo->prepare("
			SELECT 
				a.id,
				a.title,
				a.slug,
				COUNT(c.id) as pending_count
			FROM articles a
			INNER JOIN comments c ON c.article_id = a.id AND c.is_approved = 0
			GROUP BY a.id
			ORDER BY pending_count DESC, a.title ASC
		");
		$stmt->execute();
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	/**
	 * Get old hashtags for article before update
	 */
	public function getOldHashtags($id) {
		$stmt = $this->pdo->prepare("SELECT hashtags FROM articles WHERE id = ?");
		$stmt->execute([$id]);
		return $stmt->fetchColumn() ?: '';
	}

	/**
	 * Get token for article
	 */
	public function getToken($id) {
		$stmt = $this->pdo->prepare("SELECT token FROM articles WHERE id = ?");
		$stmt->execute([$id]);
		return $stmt->fetchColumn();
	}

	/**
	 * Update article token
	 */
	public function updateToken($id, $token) {
		$stmt = $this->pdo->prepare("UPDATE articles SET token = ? WHERE id = ?");
		return $stmt->execute([$token, $id]);
	}

	/**
	 * Edit article with transaction
	 */
	public function editArticle($id, $title, $content, $hashtags, $iduser, $pdoOwners = null) {
		if ($id <= 0 || trim($title) === '') {
			return ['error' => 'Invalid ID or title'];
		}

		try {
			$this->pdo->beginTransaction();

			// Get old hashtags
			$oldHashtags = $this->getOldHashtags($id);

			// Update article
			$now = date('Y-m-d H:i:s');
			$byte_size = strlen($content);
			$slug = $this->generateUniqueSlug($title, $id);
			
			$stmt = $this->pdo->prepare("
				UPDATE articles SET
					title        = ?,
					content      = ?,
					hashtags     = ?,
					slug         = ?,
					is_publish   = 1,
					date_update  = ?,
					byte_size    = ?,
					is_replicated = 0,
					replicated_at = NULL
				WHERE id = ?
			");
			$stmt->execute([$title, $content, $hashtags, $slug, $now, $byte_size, $id]);

			// Update reference_for
			$references = $this->extractReferences($content);
			$this->pdo->prepare("UPDATE articles SET reference_for = ? WHERE id = ?")
				->execute([$references, $id]);

			// Auto generate token if empty or invalid format
			$token = $this->getToken($id);
			if (!$token || !preg_match('/^[a-z]{10}-[a-f0-9]{5}$/', $token)) {
				$newToken = generateTokenName($title);
				$this->updateToken($id, $newToken);
			}

			// Sync hashtags
			$this->syncHashtags($oldHashtags, $hashtags);

			// Set owner
			if ($iduser > 0 && $pdoOwners) {
				$ownerService = new OwnerService($pdoOwners);
				$ownerService->addOwner($iduser, $id);
			}

			$this->pdo->commit();
			
			// === AUTO CLEANUP: Hapus dari empty_title jika ada ===
			$this->deleteEmptyTitle($title);
			
			return ['success' => true];

		} catch (Exception $e) {
			$this->pdo->rollBack();
			return ['error' => 'Failed to save: ' . $e->getMessage()];
		}
	}

	/**
	 * Get all empty titles
	 */
	public function getAllEmptyTitles() {
		$stmt = $this->pdo->query("SELECT title FROM empty_title");
		return $stmt->fetchAll(PDO::FETCH_COLUMN);
	}

	/**
	 * Advanced search with multiple filters
	 */
	public function searchAdvanced($limit = 10, $offset = 0, $rawSearch = '', $hashtag = '', $inPanel = 0) {
		$where = [];
		$params = [];
		
		if ($rawSearch) {
			// Parse filter format: title:abc | content:xyz | link:laravel
			$searchTitle = $searchHashtag = $searchContent = $searchLink = '';
			
			foreach (explode('|', $rawSearch) as $part) {
				$part = trim($part);
				if (strncmp($part, 'title:', 6) === 0)    $searchTitle    = trim(substr($part, 6));
				if (strncmp($part, 'hashtag:', 8) === 0)  $searchHashtag  = trim(substr($part, 8));
				if (strncmp($part, 'content:', 8) === 0)  $searchContent  = trim(substr($part, 8));
				if (strncmp($part, 'link:', 5) === 0)     $searchLink     = trim(substr($part, 5));
			}

			if ($searchTitle) {
				$where[] = "title LIKE ?";
				$params[] = "%$searchTitle%";
			}
			if ($searchHashtag) {
				$where[] = "hashtags LIKE ?";
				$params[] = "%$searchHashtag%";
			}
			if ($searchContent) {
				$where[] = "content LIKE ?";
				$params[] = "%$searchContent%";
			}
			if ($searchLink) {
				$escaped = preg_quote($searchLink, '/');
				$where[] = "(content LIKE ? OR content LIKE ?)";
				$params[] = "%[[*{$escaped}]]%";
				$params[] = "%[[{$escaped}::%";
			}
		}

		if ($hashtag && $hashtag !== 'on' && $hashtag !== '1') {
			$where[] = "hashtags LIKE ?";
			$params[] = "%#$hashtag%";
		}

		// Build WHERE clause
		$whereClause = '';
		if (!empty($where)) {
			$whereClause = 'WHERE ' . implode(' AND ', $where);
		} else {
			// Fallback search
			if ($inPanel === 1) {
				$whereClause = "WHERE title LIKE ?";
				$params[] = "%$rawSearch%";
			} else {
				$whereClause = "WHERE (title LIKE ? OR content LIKE ?)";
				$params[] = "%$rawSearch%";
				$params[] = "%$rawSearch%";
			}
		}

		// Count total
		$totalStmt = $this->pdo->prepare("SELECT COUNT(*) FROM articles $whereClause");
		$totalStmt->execute($params);
		$total = (int)$totalStmt->fetchColumn();

		// Get data
		$sql = "SELECT id, token, title, slug, content, date_add, date_update, views, hashtags, is_publish, is_replicated, byte_size
				FROM articles $whereClause
				ORDER BY date_add DESC
				LIMIT ? OFFSET ?";

		$dataParams = $params;
		$dataParams[] = (int)$limit;
		$dataParams[] = (int)$offset;

		$stmt = $this->pdo->prepare($sql);
		$stmt->execute($dataParams);
		$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

		return [
			'data' => $data,
			'total' => $total
		];
	}

	/**
	 * Advanced search with special format parsing: ABC (AAA BBBB CCC) or ABC - AAA BBBB CCC
	 */
	public function searchWithFormat($limit = 10, $offset = 0, $rawSearch = '', $hashtag = '', $inPanel = 0) {
		$where = [];
		$params = [];

		// === PARSE FORMAT KHUSUS: ABC (AAA BBBB CCC) atau ABC - AAA BBBB CCC ===
		$searchParts = [];
		
		if ($rawSearch) {
			// Cek format dengan kurung: ABC (AAA BBBB CCC)
			if (preg_match('/^(.+?)\s*\((.+?)\)$/', $rawSearch, $matches)) {
				$searchParts[] = trim($matches[1]); // ABC
				$searchParts[] = trim($matches[2]); // AAA BBBB CCC
			}
			// Cek format dengan dash: ABC - AAA BBBB CCC
			elseif (preg_match('/^(.+?)\s*-\s*(.+)$/', $rawSearch, $matches)) {
				$searchParts[] = trim($matches[1]); // ABC
				$searchParts[] = trim($matches[2]); // AAA BBBB CCC
			}
		}

		// === PARSE FILTER: title:abc | content:xyz | link:laravel ===
		$searchTitle = $searchHashtag = $searchContent = $searchLink = '';

		if ($rawSearch) {
			foreach (explode('|', $rawSearch) as $part) {
				$part = trim($part);
				if (strncmp($part, 'title:', 6) === 0)    $searchTitle    = trim(substr($part, 6));
				if (strncmp($part, 'hashtag:', 8) === 0)  $searchHashtag  = trim(substr($part, 8));
				if (strncmp($part, 'content:', 8) === 0)  $searchContent  = trim(substr($part, 8));
				if (strncmp($part, 'link:', 5) === 0)     $searchLink     = trim(substr($part, 5));
			}
		}

		// === BANGUN WHERE & PARAMS ===
		if ($searchTitle) {
			$where[] = "title LIKE ?";
			$params[] = "%$searchTitle%";
		}
		if ($searchHashtag) {
			$where[] = "hashtags LIKE ?";
			$params[] = "%$searchHashtag%";
		}
		if ($searchContent) {
			$where[] = "content LIKE ?";
			$params[] = "%$searchContent%";
		}
		if ($searchLink) {
			$escaped = preg_quote($searchLink, '/');
			$where[] = "(content LIKE ? OR content LIKE ?)";
			$params[] = "%[[*{$escaped}]]%";
			$params[] = "%[[{$escaped}::%";
		}
		if ($hashtag && $hashtag !== 'on' && $hashtag !== '1') {
			$where[] = "hashtags LIKE ?";
			$params[] = "%#$hashtag%";
		}

		// === TAMBAHAN: Handle format khusus jika ada ===
		if (!empty($searchParts)) {
			$searchConditions = [];
			
			foreach ($searchParts as $searchPart) {
				if (!empty($searchPart)) {
					$searchConditions[] = "(title LIKE ?)";
					$params[] = "%$searchPart%";
				}
			}
			
			if (!empty($searchConditions)) {
				$where[] = "(" . implode(" OR ", $searchConditions) . ")";
			}
		}

		// Bangun whereClause
		$whereClause = '';
		if (!empty($where)) {
			$whereClause = 'WHERE ' . implode(' AND ', $where);
		} 
		else {
			// Fallback ke pencarian default jika tidak ada filter lain
			if ($inPanel === 1) {
				$whereClause = "WHERE title LIKE ?";
				$params[] = "%$rawSearch%";
			} else {
				$whereClause = "WHERE (title LIKE ? OR content LIKE ?)";
				$params[] = "%$rawSearch%";
				$params[] = "%$rawSearch%";
			}
		}

		// === HITUNG TOTAL ===
		$totalStmt = $this->pdo->prepare("SELECT COUNT(*) FROM articles $whereClause");
		$totalStmt->execute($params);
		$total = (int)$totalStmt->fetchColumn();

		// === AMBIL DATA ===
		$sql = "SELECT id, token, title, slug, content, date_add, date_update, views, hashtags, is_publish, is_replicated, byte_size
				FROM articles $whereClause
				ORDER BY date_add DESC
				LIMIT ? OFFSET ?";

		$dataParams = $params;
		$dataParams[] = (int)$limit;
		$dataParams[] = (int)$offset;

		$stmt = $this->pdo->prepare($sql);
		$stmt->execute($dataParams);
		$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

		return [
			'data' => $data,
			'total' => $total
		];
	}

	/**
	 * Check if transaction is active
	 * 
	 * @param PDO $pdo
	 * @return bool
	 */
	public function isInTransaction($pdo) {
		try {
			$stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='__trans_check'");
			return $stmt !== false;
		} catch (Exception $e) {
			return false;
		}
	}

	/**
	 * Create new article with transaction support
	 * 
	 * @param string $title
	 * @param string $content
	 * @param string $hashtags
	 * @param string $proposedSlug
	 * @param string $token
	 * @param int $byteSize
	 * @param int $iduser (optional)
	 * @param string $datetimenow (optional, uses CURRENT_TIMESTAMP if not provided)
	 * @return array ['success' => bool, 'id' => int or 'error' => string]
	 */
	public function createArticle($title, $content, $hashtags, $proposedSlug, $token, $byteSize, $iduser = 0, $datetimenow = null) {
		$transStarted = false;
		try {
			$this->pdo->exec("BEGIN IMMEDIATE");
			$transStarted = true;

			// Use provided datetime or SQL's CURRENT_TIMESTAMP
			if ($datetimenow === null) {
				$datetimenow = date('Y-m-d H:i:s');
			}

			$stmt = $this->pdo->prepare("
				INSERT INTO articles (title, content, hashtags, slug, is_publish, allow_comments, date_add, date_update, token, byte_size) 
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
			");
			$stmt->execute([$title, $content, $hashtags, $proposedSlug, 0, 1, $datetimenow, $datetimenow, $token, $byteSize]);
			$id = $this->pdo->lastInsertId();

			if ($id === 0) {
				throw new Exception("Gagal generate ID");
			}

			$referenceJson = $this->extractReferences($content);
			$this->pdo->prepare("UPDATE articles SET reference_for = ? WHERE id = ?")
						->execute([$referenceJson, $id]);

			$this->pdo->exec("COMMIT");
			$transStarted = false;

			$this->syncHashtags('', $hashtags);

			// === AUTO CLEANUP: Hapus dari empty_title jika ada ===
			$this->deleteEmptyTitle($title);

			return ['success' => true, 'id' => $id];
		} catch (Exception $e) {
			if ($transStarted && $this->isInTransaction($this->pdo)) {
				try { $this->pdo->exec("ROLLBACK"); } catch (Exception $e2) { /* ignore */ }
			}
			return ['error' => 'Gagal buat ' . $title . ' : ' . $e->getMessage()];
		}
	}

	/**
	 * Check which titles exist in published articles
	 * 
	 * @param array $titles
	 * @return array [$title => bool]
	 */
	public function checkTitlesExist($titles) {
		if (!is_array($titles) || empty($titles)) {
			return [];
		}

		$cleanTitles = array_map('trim', $titles);
		$placeholders = str_repeat('?,', count($cleanTitles) - 1) . '?';
		
		$stmt = $this->pdo->prepare("
			SELECT title FROM articles 
			WHERE title IN ($placeholders) AND is_publish = 1
		");
		$stmt->execute($cleanTitles);
		$existing = $stmt->fetchAll(PDO::FETCH_COLUMN);

		$result = [];
		foreach ($cleanTitles as $t) {
			$result[$t] = in_array($t, $existing);
		}

		return $result;
	}

}