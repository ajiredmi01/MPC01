<?php
// config/config_mysql.php
// MySQL Database Configuration

// ============================================
// .ENV LOADER (kredensial tidak di-commit)
// ============================================
if (!function_exists('loadEnvFile')) {
    function loadEnvFile($path) {
        if (!is_file($path)) {
            return;
        }
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($line, 0, $pos));
            $value = trim(substr($line, $pos + 1));
            $value = trim($value, "\"'");
            if ($key !== '' && getenv($key) === false) {
                putenv($key . '=' . $value);
            }
        }
    }
}
loadEnvFile(dirname(__DIR__) . '/.env');

// ============================================
// MYSQL CONNECTION SETTINGS
// ============================================
define('DB_TYPE', 'mysql'); // 'mysql' atau 'sqlite'

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: 3306); // WAMP64 MySQL port
define('DB_NAME', getenv('DB_NAME') ?: 'mpc1_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// ============================================
// PDO CONNECTION FUNCTION
// ============================================
function getDatabaseConnection($dbName = DB_NAME) {
    $dsn = sprintf(
        "mysql:host=%s;port=%d;dbname=%s;charset=%s",
        DB_HOST,
        DB_PORT,
        $dbName,
        DB_CHARSET
    );
    
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ];
    
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log("MySQL Connection Error: " . $e->getMessage());
        throw new Exception("Database connection failed: " . $e->getMessage());
    }
}

// ============================================
// SIMPLIFIED CONNECTION (backward compatible)
// ============================================
function getArticlesDB() {
    return getDatabaseConnection();
}

function getUsersDB() {
    return getDatabaseConnection();
}

function getOwnersDB() {
    return getDatabaseConnection();
}

// ============================================
// UTILITY FUNCTIONS
// ============================================

/**
 * Test database connection
 */
function testDatabaseConnection() {
    try {
        $pdo = getDatabaseConnection();
        $version = $pdo->query('SELECT VERSION()')->fetchColumn();
        return [
            'success' => true,
            'message' => "Connected to MySQL",
            'version' => $version
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

/**
 * Get table list
 */
function getTableList() {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->query("SHOW TABLES");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Get table row count
 */
function getTableRowCount($tableName) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$tableName}`");
        $stmt->execute();
        return $stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

// ============================================
// MIGRATION MODE FLAG
// ============================================
// Set this to true during migration, false after migration complete
define('IS_MIGRATING', false);

// If migrating, log all queries for debugging
if (IS_MIGRATING) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}
