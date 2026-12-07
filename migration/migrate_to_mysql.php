<?php
/**
 * SQLite to MySQL Migration Script
 * Migrate data from SQLite databases to MySQL
 * 
 * Usage: php migration/migrate_to_mysql.php
 */

define('APP_PATH', dirname(__DIR__));
require_once APP_PATH . '/config/config.php';
require_once APP_PATH . '/config/config_mysql.php';

// ============================================
// CONFIGURATION
// ============================================
$SQLITE_ARTICLES = APP_PATH . '/storage/database/articles.db';
$SQLITE_USERS    = APP_PATH . '/storage/database/users.db';
$SQLITE_OWNERS   = APP_PATH . '/storage/database/owners.db';

$BATCH_SIZE = 1000; // Insert records in batches

// ============================================
// HELPER FUNCTIONS
// ============================================

function log_message($message) {
    $timestamp = date('Y-m-d H:i:s');
    echo "[{$timestamp}] {$message}\n";
}

function log_error($message) {
    $timestamp = date('Y-m-d H:i:s');
    echo "[{$timestamp}] ERROR: {$message}\n";
}

function log_success($message) {
    $timestamp = date('Y-m-d H:i:s');
    echo "[{$timestamp}] SUCCESS: {$message}\n";
}

/**
 * Migrate table from SQLite to MySQL
 */
function migrateTable($sqlitePdo, $mysqlPdo, $tableName, $columns, $batchSize = 1000) {
    log_message("Starting migration for table: {$tableName}");
    
    try {
        // Count total rows
        $countStmt = $sqlitePdo->query("SELECT COUNT(*) FROM {$tableName}");
        $totalRows = $countStmt->fetchColumn();
        log_message("Total rows to migrate: {$totalRows}");
        
        if ($totalRows === 0) {
            log_message("Table {$tableName} is empty, skipping...");
            return true;
        }
        
        // Truncate MySQL table (optional - comment out if you want to keep existing data)
        // $mysqlPdo->exec("TRUNCATE TABLE `{$tableName}`");
        // log_message("Truncated MySQL table: {$tableName}");
        
        // Prepare column list
        $columnList = implode(', ', array_map(function($col) {
            return "`{$col}`";
        }, $columns));
        
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        
        // Prepare INSERT statement
        $insertSql = "INSERT INTO `{$tableName}` ({$columnList}) VALUES ({$placeholders})";
        $insertStmt = $mysqlPdo->prepare($insertSql);
        
        // Fetch and insert in batches
        $offset = 0;
        $migrated = 0;
        
        while ($offset < $totalRows) {
            $selectSql = "SELECT " . implode(', ', $columns) . " FROM {$tableName} LIMIT {$batchSize} OFFSET {$offset}";
            $selectStmt = $sqlitePdo->query($selectSql);
            $rows = $selectStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Start transaction
            $mysqlPdo->beginTransaction();
            
            foreach ($rows as $row) {
                try {
                    $values = array_values($row);
                    $insertStmt->execute($values);
                    $migrated++;
                } catch (PDOException $e) {
                    log_error("Failed to insert row: " . $e->getMessage());
                    log_error("Row data: " . json_encode($row));
                    // Continue with next row
                }
            }
            
            // Commit transaction
            $mysqlPdo->commit();
            
            $offset += $batchSize;
            $progress = round(($migrated / $totalRows) * 100, 2);
            log_message("Progress: {$migrated}/{$totalRows} ({$progress}%)");
        }
        
        log_success("Completed migration for table: {$tableName} ({$migrated} rows)");
        return true;
        
    } catch (Exception $e) {
        log_error("Migration failed for table {$tableName}: " . $e->getMessage());
        if ($mysqlPdo->inTransaction()) {
            $mysqlPdo->rollBack();
        }
        return false;
    }
}

// ============================================
// MAIN MIGRATION PROCESS
// ============================================

log_message("===========================================");
log_message("SQLite to MySQL Migration Started");
log_message("===========================================");

// Test MySQL connection
log_message("Testing MySQL connection...");
$testResult = testDatabaseConnection();
if (!$testResult['success']) {
    log_error("MySQL connection failed: " . $testResult['message']);
    exit(1);
}
log_success("MySQL connected: " . $testResult['version']);

// Connect to MySQL
try {
    $mysqlPdo = getDatabaseConnection();
    log_success("MySQL connection established");
} catch (Exception $e) {
    log_error("Failed to connect to MySQL: " . $e->getMessage());
    exit(1);
}

// ============================================
// MIGRATE ARTICLES DATABASE
// ============================================
log_message("\n--- Migrating Articles Database ---");

if (!file_exists($SQLITE_ARTICLES)) {
    log_error("SQLite articles database not found: {$SQLITE_ARTICLES}");
} else {
    try {
        $sqliteArticles = new PDO("sqlite:{$SQLITE_ARTICLES}");
        $sqliteArticles->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Migrate articles table
        migrateTable(
            $sqliteArticles,
            $mysqlPdo,
            'articles',
            ['id', 'title', 'content', 'hashtags', 'date_add', 'date_update', 'is_publish', 
             'allow_comments', 'views', 'slug', 'reference_for', 'token', 'byte_size', 
             'is_replicated', 'replicated_at'],
            $BATCH_SIZE
        );
        
        // Migrate hashtags table
        migrateTable(
            $sqliteArticles,
            $mysqlPdo,
            'hashtags',
            ['id', 'hashtag', 'num_article', 'num_search', 'is_allow'],
            $BATCH_SIZE
        );
        
        // Migrate empty_title table
        migrateTable(
            $sqliteArticles,
            $mysqlPdo,
            'empty_title',
            ['id', 'title'],
            $BATCH_SIZE
        );
        
        // Migrate comments table
        migrateTable(
            $sqliteArticles,
            $mysqlPdo,
            'comments',
            ['id', 'article_id', 'parent_id', 'name', 'email', 'content', 'is_approved', 'date_add'],
            $BATCH_SIZE
        );
        
    } catch (Exception $e) {
        log_error("Failed to process articles database: " . $e->getMessage());
    }
}

// ============================================
// MIGRATE USERS DATABASE
// ============================================
log_message("\n--- Migrating Users Database ---");

if (!file_exists($SQLITE_USERS)) {
    log_error("SQLite users database not found: {$SQLITE_USERS}");
} else {
    try {
        $sqliteUsers = new PDO("sqlite:{$SQLITE_USERS}");
        $sqliteUsers->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Migrate users table
        migrateTable(
            $sqliteUsers,
            $mysqlPdo,
            'users',
            ['id', 'name', 'description', 'email', 'roles', 'date_add', 'date_update'],
            $BATCH_SIZE
        );
        
        // Migrate login_tokens table
        migrateTable(
            $sqliteUsers,
            $mysqlPdo,
            'login_tokens',
            ['id', 'user_id', 'token', 'expires_at', 'used'],
            $BATCH_SIZE
        );
        
    } catch (Exception $e) {
        log_error("Failed to process users database: " . $e->getMessage());
    }
}

// ============================================
// MIGRATE OWNERS DATABASE
// ============================================
log_message("\n--- Migrating Owners Database ---");

if (!file_exists($SQLITE_OWNERS)) {
    log_error("SQLite owners database not found: {$SQLITE_OWNERS}");
} else {
    try {
        $sqliteOwners = new PDO("sqlite:{$SQLITE_OWNERS}");
        $sqliteOwners->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Migrate owners table
        migrateTable(
            $sqliteOwners,
            $mysqlPdo,
            'owners',
            ['idowner', 'iduser', 'idarticle', 'date_add'],
            $BATCH_SIZE
        );
        
    } catch (Exception $e) {
        log_error("Failed to process owners database: " . $e->getMessage());
    }
}

// ============================================
// MIGRATION SUMMARY
// ============================================
log_message("\n===========================================");
log_message("Migration Summary");
log_message("===========================================");

$tables = ['articles', 'hashtags', 'empty_title', 'comments', 'users', 'login_tokens', 'owners'];
foreach ($tables as $table) {
    $count = getTableRowCount($table);
    log_message("{$table}: {$count} rows");
}

log_message("\n===========================================");
log_success("Migration Completed!");
log_message("===========================================");
log_message("\nNext steps:");
log_message("1. Verify data integrity");
log_message("2. Update config.php to use MySQL");
log_message("3. Test all application features");
log_message("4. Backup SQLite files before removing");
