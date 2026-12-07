<?php
/**
 * Database Connection Wrapper
 * Supports both SQLite and MySQL
 * 
 * Usage:
 *   $db = new DatabaseConnection('articles');
 *   $pdo = $db->getPDO();
 */

class DatabaseConnection {
    private $pdo;
    private $dbType;
    private $dbName;
    
    /**
     * Create database connection
     * @param string $database - 'articles', 'users', or 'owners'
     */
    public function __construct($database = 'articles') {
        $this->dbType = defined('DB_TYPE') ? DB_TYPE : 'sqlite';
        $this->dbName = $database;
        $this->connect();
    }
    
    /**
     * Establish database connection
     */
    private function connect() {
        if ($this->dbType === 'mysql') {
            $this->connectMySQL();
        } else {
            $this->connectSQLite();
        }
    }
    
    /**
     * Connect to MySQL
     */
    private function connectMySQL() {
        if (!defined('DB_HOST') || !defined('DB_NAME')) {
            throw new Exception("MySQL configuration not found. Include config_mysql.php");
        }
        
        $dsn = sprintf(
            "mysql:host=%s;port=%d;dbname=%s;charset=%s",
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];
        
        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("MySQL Connection Error: " . $e->getMessage());
            throw new Exception("Failed to connect to MySQL: " . $e->getMessage());
        }
    }
    
    /**
     * Connect to SQLite
     */
    private function connectSQLite() {
        $dbPaths = [
            'articles' => APP_PATH . '/storage/database/articles.db',
            'users'    => APP_PATH . '/storage/database/users.db',
            'owners'   => APP_PATH . '/storage/database/owners.db'
        ];
        
        if (!isset($dbPaths[$this->dbName])) {
            throw new Exception("Unknown database: {$this->dbName}");
        }
        
        $dbPath = $dbPaths[$this->dbName];
        
        try {
            $this->pdo = new PDO("sqlite:{$dbPath}");
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            error_log("SQLite Connection Error: " . $e->getMessage());
            throw new Exception("Failed to connect to SQLite: " . $e->getMessage());
        }
    }
    
    /**
     * Get PDO instance
     * @return PDO
     */
    public function getPDO() {
        return $this->pdo;
    }
    
    /**
     * Get database type
     * @return string 'mysql' or 'sqlite'
     */
    public function getType() {
        return $this->dbType;
    }
    
    /**
     * Check if using MySQL
     * @return bool
     */
    public function isMySQL() {
        return $this->dbType === 'mysql';
    }
    
    /**
     * Check if using SQLite
     * @return bool
     */
    public function isSQLite() {
        return $this->dbType === 'sqlite';
    }
    
    /**
     * Get AUTO_INCREMENT statement based on database type
     * @return string
     */
    public function getAutoIncrementSQL() {
        return $this->isMySQL() ? 'AUTO_INCREMENT' : 'AUTOINCREMENT';
    }
    
    /**
     * Get current timestamp SQL based on database type
     * @return string
     */
    public function getCurrentTimestampSQL() {
        if ($this->isMySQL()) {
            return 'CURRENT_TIMESTAMP';
        } else {
            return "datetime('now', 'localtime')";
        }
    }
    
    /**
     * Get LIMIT clause with offset
     * @param int $limit
     * @param int $offset
     * @return string
     */
    public function getLimitSQL($limit, $offset = 0) {
        if ($this->isMySQL()) {
            return "LIMIT {$limit} OFFSET {$offset}";
        } else {
            return "LIMIT {$limit} OFFSET {$offset}";
        }
    }
    
    /**
     * Escape identifier (table name, column name)
     * @param string $identifier
     * @return string
     */
    public function escapeIdentifier($identifier) {
        if ($this->isMySQL()) {
            return "`{$identifier}`";
        } else {
            return "\"{$identifier}\"";
        }
    }
    
    /**
     * Get last insert ID
     * @return int
     */
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        return $this->pdo->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        return $this->pdo->rollBack();
    }
    
    /**
     * Check if in transaction
     * @return bool
     */
    public function inTransaction() {
        return $this->pdo->inTransaction();
    }
}

/**
 * Global helper functions for backward compatibility
 */

function getDB($database = 'articles') {
    static $connections = [];
    
    if (!isset($connections[$database])) {
        $connections[$database] = new DatabaseConnection($database);
    }
    
    return $connections[$database];
}

function getArticlesDB() {
    return getDB('articles')->getPDO();
}

function getUsersDB() {
    return getDB('users')->getPDO();
}

function getOwnersDB() {
    return getDB('owners')->getPDO();
}
