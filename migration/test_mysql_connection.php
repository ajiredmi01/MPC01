<?php
/**
 * Test MySQL Connection & Configuration
 * Run this before starting migration
 */

define('APP_PATH', dirname(__DIR__));
require_once APP_PATH . '/config/config_mysql.php';

echo "===========================================\n";
echo "MySQL Connection Test\n";
echo "===========================================\n\n";

// Test 1: Basic Connection
echo "Test 1: Basic Connection\n";
echo "-------------------------\n";
$result = testDatabaseConnection();
if ($result['success']) {
    echo "✓ SUCCESS: Connected to MySQL\n";
    echo "  Version: " . $result['version'] . "\n";
} else {
    echo "✗ FAILED: " . $result['message'] . "\n";
    exit(1);
}
echo "\n";

// Test 2: Database Selection
echo "Test 2: Database Selection\n";
echo "-------------------------\n";
try {
    $pdo = getDatabaseConnection();
    $db = $pdo->query("SELECT DATABASE()")->fetchColumn();
    echo "✓ SUCCESS: Using database '{$db}'\n";
} catch (Exception $e) {
    echo "✗ FAILED: " . $e->getMessage() . "\n";
    exit(1);
}
echo "\n";

// Test 3: Character Set
echo "Test 3: Character Set\n";
echo "-------------------------\n";
try {
    $charset = $pdo->query("SELECT @@character_set_database")->fetchColumn();
    $collation = $pdo->query("SELECT @@collation_database")->fetchColumn();
    echo "✓ SUCCESS\n";
    echo "  Character Set: {$charset}\n";
    echo "  Collation: {$collation}\n";
    if ($charset !== 'utf8mb4') {
        echo "  ⚠ WARNING: Recommended charset is utf8mb4\n";
    }
} catch (Exception $e) {
    echo "✗ FAILED: " . $e->getMessage() . "\n";
}
echo "\n";

// Test 4: Table List
echo "Test 4: Existing Tables\n";
echo "-------------------------\n";
try {
    $tables = getTableList();
    if (empty($tables)) {
        echo "ℹ INFO: No tables found (this is OK before migration)\n";
    } else {
        echo "✓ FOUND: " . count($tables) . " tables\n";
        foreach ($tables as $table) {
            $count = getTableRowCount($table);
            echo "  - {$table}: {$count} rows\n";
        }
    }
} catch (Exception $e) {
    echo "✗ FAILED: " . $e->getMessage() . "\n";
}
echo "\n";

// Test 5: Write Permission
echo "Test 5: Write Permission\n";
echo "-------------------------\n";
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS test_write (id INT)");
    $pdo->exec("INSERT INTO test_write VALUES (1)");
    $count = $pdo->query("SELECT COUNT(*) FROM test_write")->fetchColumn();
    $pdo->exec("DROP TABLE test_write");
    echo "✓ SUCCESS: Can create, insert, and drop tables\n";
} catch (Exception $e) {
    echo "✗ FAILED: " . $e->getMessage() . "\n";
    echo "  Check user privileges\n";
}
echo "\n";

// Test 6: Transaction Support
echo "Test 6: Transaction Support\n";
echo "-------------------------\n";
try {
    $pdo->beginTransaction();
    $pdo->exec("CREATE TABLE IF NOT EXISTS test_trx (id INT)");
    $pdo->rollBack();
    
    // Table should not exist after rollback
    $exists = $pdo->query("SHOW TABLES LIKE 'test_trx'")->rowCount();
    if ($exists == 0) {
        echo "✓ SUCCESS: Transaction rollback works\n";
    } else {
        echo "⚠ WARNING: Transaction rollback may not work properly\n";
        $pdo->exec("DROP TABLE test_trx");
    }
} catch (Exception $e) {
    echo "✗ FAILED: " . $e->getMessage() . "\n";
}
echo "\n";

// Test 7: Foreign Key Support
echo "Test 7: Foreign Key Support\n";
echo "-------------------------\n";
try {
    $fkCheck = $pdo->query("SELECT @@foreign_key_checks")->fetchColumn();
    echo "✓ SUCCESS: Foreign key checks = {$fkCheck}\n";
} catch (Exception $e) {
    echo "✗ FAILED: " . $e->getMessage() . "\n";
}
echo "\n";

// Summary
echo "===========================================\n";
echo "Summary\n";
echo "===========================================\n";
echo "Configuration:\n";
echo "  Host: " . DB_HOST . "\n";
echo "  Port: " . DB_PORT . "\n";
echo "  Database: " . DB_NAME . "\n";
echo "  User: " . DB_USER . "\n";
echo "  Charset: " . DB_CHARSET . "\n";
echo "\n";

echo "Status: ";
if ($result['success']) {
    echo "✓ READY FOR MIGRATION\n";
} else {
    echo "✗ NOT READY - Fix issues above\n";
}

echo "\nNext steps:\n";
echo "1. Import schema: mysql -u root -p " . DB_NAME . " < migration/mysql_schema.sql\n";
echo "2. Run migration: php migration/migrate_to_mysql.php\n";
echo "3. Verify data: php migration/verify_migration.php\n";
echo "\n";
