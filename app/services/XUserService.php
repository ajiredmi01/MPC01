<?php

class XUserService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Initialize database with tables and default data
     */
    public function initializeDatabase() {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT,
                date_add DATETIME DEFAULT CURRENT_TIMESTAMP,
                date_update DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $this->pdo->exec("
            INSERT INTO users (name, description, date_add, date_update) VALUES
            ('John Doe', 'Software Engineer', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
            ('Jane Smith', 'Data Analyst', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
            ('Bob Johnson', 'Project Manager', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
    }

    /**
     * Get all users with pagination and search
     */
    public function getAll($limit, $offset, $search = '') {
        $sql = 'SELECT * FROM users';
        $params = [];
        
        if ($search) {
            $sql .= ' WHERE name LIKE ?';
            $params[] = '%' . $search . '%';
        }
        
        $sql .= ' ORDER BY id DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countSql = 'SELECT COUNT(*) FROM users';
        if ($search) {
            $countSql .= ' WHERE name LIKE ?';
            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute(['%' . $search . '%']);
        } else {
            $countStmt = $this->pdo->query($countSql);
        }
        $total = $countStmt->fetchColumn();

        return [
            'data' => $users,
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset
        ];
    }

    /**
     * Get user by ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Update user
     */
    public function update($id, $name, $description) {
        $stmt = $this->pdo->prepare('UPDATE users SET name = ?, description = ?, date_update = CURRENT_TIMESTAMP WHERE id = ?');
        $stmt->execute([$name, $description, $id]);
        return $stmt->rowCount() > 0;
    }
}