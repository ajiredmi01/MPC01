<?php
// services/UserService.php

class UserService
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function initializeDatabase(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT,
                email TEXT,
                roles INTEGER DEFAULT 0,
                date_add DATETIME DEFAULT (datetime('now', 'localtime')),
                date_update DATETIME DEFAULT (datetime('now', 'localtime'))
            );

            CREATE TABLE IF NOT EXISTS online_users (
                session_id TEXT PRIMARY KEY,
                user_id INTEGER,
                last_activity DATETIME DEFAULT (datetime('now', 'localtime')),
                ip_address TEXT
            );
        ");
        // ...
    }

    /**
     * Ambil semua data pengguna dengan paginasi dan pencarian
     */
    public function getAll(int $limit, int $offset, string $search = ''): array
    {
        $sql = 'SELECT * FROM users';
        $params = [];

        if ($search !== '') {
            $sql .= ' WHERE name LIKE ?';
            $params[] = '%' . $search . '%';
        }

        $sql .= ' ORDER BY id DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Hitung total
        $countSql = 'SELECT COUNT(*) FROM users';
        if ($search !== '') {
            $countSql .= ' WHERE name LIKE ?';
            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute(['%' . $search . '%']);
        } else {
            $countStmt = $this->pdo->query($countSql);
        }
        $total = $countStmt->fetchColumn();

        return [
            'data' => $users,
            'total' => (int)$total,
            'limit' => $limit,
            'offset' => $offset
        ];
    }

    /**
     * Ambil detail pengguna berdasarkan ID
     *
     * @param int $id
     * @return array|null  // <-- gunakan docblock
     */
    public function getById($id)
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    /**
     * Update data pengguna
     */
    public function update(int $id, string $name, string $description, int $role): bool
    {
        if ($id <= 0 || trim($name) === '') {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE users SET name = ?, description = ?, role = ?, date_update = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $stmt->execute([$name, $description, $role, $id]);

        return $stmt->rowCount() > 0;
    }

    // app/services/OwnerService.php

    public function addOwner($iduser, $idarticle) {
        try {
            // 1. HAPUS SEMUA OWNER LAMA DARI ARTIKEL INI
            $this->pdo->prepare("DELETE FROM owners WHERE idarticle = ?")->execute([$idarticle]);

            // 2. TAMBAH OWNER BARU
            $stmt = $this->pdo->prepare("INSERT INTO owners (iduser, idarticle) VALUES (?, ?)");
            $stmt->execute([$iduser, $idarticle]);

            return ['success' => true];
        } catch (PDOException $e) {
            return ['error' => 'Gagal set owner: ' . $e->getMessage()];
        }
    }

    /**
     * Generate data acak dan masukkan ke database
     */
    public function generateRandom(int $count): array
    {
        if ($count <= 0) {
            $count = 10;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO users (name, description, date_add, date_update) 
            VALUES (:name, :description, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");

        for ($i = 0; $i < $count; $i++) {
            $profile = generateProfile(); // dari includes/UserData.php
            $stmt->execute([
                ':name' => $profile['name'],
                ':description' => $profile['description']
            ]);
        }

        // Ambil 10 data terbaru
        $stmt = $this->pdo->query("SELECT * FROM users ORDER BY id DESC LIMIT 10");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total = $this->pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

        return [
            'data' => $users,
            'total' => (int)$total,
            'limit' => 10,
            'offset' => 0,
            'generated' => $count
        ];
    }

    public function deleteById($id) {
        $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function resetDatabase($count = 10) {
        // Hapus semua
        $this->pdo->exec("DELETE FROM users");
        $this->pdo->exec("DELETE FROM sqlite_sequence WHERE name='users'"); // reset auto increment

        // Generate ulang
        $this->generateRandom($count);
    }

    /**
     * Create new user
     */
    public function create(string $name, string $description, string $email): array
    {
        if (trim($name) === '') {
            return ['error' => 'Name is required'];
        }
        
        if (trim($email) === '') {
            return ['error' => 'Email is required'];
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'Invalid email format'];
        }

        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO users (name, description, email, date_add, date_update)
                VALUES (?, ?, ?, datetime('now', 'localtime'), datetime('now', 'localtime'))
            ");
            $stmt->execute([$name, $description, $email]);
            $id = $this->pdo->lastInsertId();
            return ['success' => true, 'id' => $id];
        } catch (Exception $e) {
            return ['error' => 'Failed to create user: ' . $e->getMessage()];
        }
    }

    /**
     * Update user
     */
    public function updateUser(int $id, string $name, string $description, string $email, int $rolesBitmask): array
    {
        if ($id <= 0 || trim($name) === '') {
            return ['error' => 'ID and Name are required'];
        }

        if (trim($email) === '') {
            return ['error' => 'Email is required'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'Invalid email format'];
        }

        try {
            $stmt = $this->pdo->prepare("UPDATE users SET name = ?, description = ?, roles = ?, email = ?, date_update = datetime('now') WHERE id = ?");
            $stmt->execute([$name, $description, $rolesBitmask, $email, $id]);
            return ['success' => true, 'message' => 'Changes saved'];
        } catch (Exception $e) {
            return ['error' => 'Failed to update user: ' . $e->getMessage()];
        }
    }

    /**
     * Track user online
     */
    public function trackOnline(string $sessionId, int $userId, string $ip): void
    {
        $stmt = $this->pdo->prepare("
            INSERT OR REPLACE INTO online_users (session_id, user_id, last_activity, ip_address)
            VALUES (?, ?, datetime('now', 'localtime'), ?)
        ");
        $stmt->execute([$sessionId, $userId, $ip]);
    }

    /**
     * Clean up old online sessions
     */
    public function cleanupOldSessions(): void
    {
        $this->pdo->exec("DELETE FROM online_users WHERE last_activity < datetime('now', '-15 minutes')");
    }

    /**
     * Get online user count
     */
    public function getOnlineCount(): int
    {
        $stmt = $this->pdo->query("SELECT COUNT(DISTINCT user_id) FROM online_users");
        return (int)$stmt->fetchColumn();
    }

    /**
     * Update user role
     */
    public function updateRole(int $id, int $role): array
    {
        if ($id <= 0) {
            return ['error' => 'Invalid ID'];
        }

        try {
            $stmt = $this->pdo->prepare("UPDATE users SET roles = ? WHERE id = ?");
            $stmt->execute([$role, $id]);
            return ['success' => true];
        } catch (Exception $e) {
            return ['error' => 'Failed to update role: ' . $e->getMessage()];
        }
    }

    /**
     * Check if user has articles (uses separate owners.db)
     */
    public function getUserArticleCount(PDO $pdoOwners, int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        try {
            $stmt = $pdoOwners->prepare("SELECT COUNT(*) FROM owners WHERE iduser = ?");
            $stmt->execute([$userId]);
            return (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Get articles owned by user (requires both owners.db and articles.db PDOs)
     */
    public function getArticlesByUser(int $userId, PDO $pdoOwners, PDO $pdoArticles): array
    {
        if ($userId <= 0) {
            return ['data' => []];
        }

        try {
            // Ambil idarticle milik user dari owners.db
            $stmt = $pdoOwners->prepare("SELECT idarticle FROM owners WHERE iduser = ?");
            $stmt->execute([$userId]);
            $articleIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

            if (empty($articleIds)) {
                return ['data' => []];
            }

            // Buka articles.db dan ambil data artikel
            $placeholders = str_repeat('?,', count($articleIds) - 1) . '?';
            $stmt = $pdoArticles->prepare("SELECT id, title FROM articles WHERE id IN ($placeholders)");
            $stmt->execute($articleIds);
            $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return ['data' => $articles];
        } catch (Exception $e) {
            return ['error' => 'Gagal ambil artikel: ' . $e->getMessage()];
        }
    }

}