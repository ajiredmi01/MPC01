<?php
/**
 * Verify Migration Data Integrity
 * Compare SQLite vs MySQL data after migration
 */

define('APP_PATH', dirname(__DIR__));
require_once APP_PATH . '/config/config.php';
require_once APP_PATH . '/config/config_mysql.php';

$SQLITE_ARTICLES = APP_PATH . '/storage/database/articles.db';
$SQLITE_USERS    = APP_PATH . '/storage/database/users.db';
$SQLITE_OWNERS   = APP_PATH . '/storage/database/owners.db';

echo "===========================================\n";
echo "Migration Verification\n";
echo "===========================================\n\n";

$errors = 0;
$warnings = 0;

/**
 * Compare row counts
 */
function compareTableCount($sqlitePdo, $mysqlPdo, $tableName) {
    global $errors;
    
    try {
        $sqliteCount = $sqlitePdo->query("SELECT COUNT(*) FROM {$tableName}")->fetchColumn();
        $mysqlCount = $mysqlPdo->query("SELECT COUNT(*) FROM `{$tableName}`")->fetchColumn();
        
        echo "Table: {$tableName}\n";
        echo "  SQLite: {$sqliteCount} rows\n";
        echo "  MySQL:  {$mysqlCount} rows\n";
        
        if ($sqliteCount == $mysqlCount) {
            echo "  ✓ MATCH\n";
        } else {
            echo "  ✗ MISMATCH (diff: " . abs($sqliteCount - $mysqlCount) . ")\n";
            $errors++;
        }
        echo "\n";
        
        return [
            'sqlite' => $sqliteCount,
            'mysql' => $mysqlCount,
            'match' => $sqliteCount == $mysqlCount
        ];
    } catch (Exception $e) {
        echo "  ✗ ERROR: " . $e->getMessage() . "\n\n";
        $errors++;
        return null;
    }
}

/**
 * Compare sample data
 */
function compareSampleData($sqlitePdo, $mysqlPdo, $tableName, $limit = 5) {
    global $warnings;
    
    echo "Sample data check for {$tableName} (first {$limit} rows):\n";
    
    try {
        $sqliteData = $sqlitePdo->query("SELECT * FROM {$tableName} LIMIT {$limit}")->fetchAll(PDO::FETCH_ASSOC);
        $mysqlData = $mysqlPdo->query("SELECT * FROM `{$tableName}` LIMIT {$limit}")->fetchAll(PDO::FETCH_ASSOC);
        
        $matches = 0;
        for ($i = 0; $i < min(count($sqliteData), count($mysqlData)); $i++) {
            $sqliteRow = $sqliteData[$i];
            $mysqlRow = $mysqlData[$i];
            
            // Compare key fields (ID)
            $idField = array_key_exists('id', $sqliteRow) ? 'id' 
                     : (array_key_exists('idowner', $sqliteRow) ? 'idowner' : null);
            
            if ($idField && $sqliteRow[$idField] == $mysqlRow[$idField]) {
                $matches++;
            }
        }
        
        if ($matches == min(count($sqliteData), count($mysqlData)) && $matches > 0) {
            echo "  ✓ Sample data matches\n";
        } else {
            echo "  ⚠ Sample data may have differences\n";
            $warnings++;
        }
        echo "\n";
        
    } catch (Exception $e) {
        echo "  ⚠ Could not compare sample data: " . $e->getMessage() . "\n\n";
        $warnings++;
    }
}

// Connect to MySQL
try {
    $mysqlPdo = getDatabaseConnection();
    echo "✓ Connected to MySQL\n\n";
} catch (Exception $e) {
    echo "✗ Failed to connect to MySQL: " . $e->getMessage() . "\n";
    exit(1);
}

// ============================================
// Verify Articles Database
// ============================================
echo "==========================================\n";
echo "Articles Database Verification\n";
echo "==========================================\n\n";

if (file_exists($SQLITE_ARTICLES)) {
    try {
        $sqliteArticles = new PDO("sqlite:{$SQLITE_ARTICLES}");
        $sqliteArticles->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Compare articles table
        compareTableCount($sqliteArticles, $mysqlPdo, 'articles');
        compareSampleData($sqliteArticles, $mysqlPdo, 'articles', 3);
        
        // Compare hashtags table
        compareTableCount($sqliteArticles, $mysqlPdo, 'hashtags');
        
        // Compare empty_title table
        compareTableCount($sqliteArticles, $mysqlPdo, 'empty_title');
        
        // Compare comments table
        compareTableCount($sqliteArticles, $mysqlPdo, 'comments');
        
    } catch (Exception $e) {
        echo "✗ Error accessing articles database: " . $e->getMessage() . "\n\n";
        $errors++;
    }
} else {
    echo "⚠ SQLite articles database not found\n\n";
    $warnings++;
}

// ============================================
// Verify Users Database
// ============================================
echo "==========================================\n";
echo "Users Database Verification\n";
echo "==========================================\n\n";

if (file_exists($SQLITE_USERS)) {
    try {
        $sqliteUsers = new PDO("sqlite:{$SQLITE_USERS}");
        $sqliteUsers->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Compare users table
        compareTableCount($sqliteUsers, $mysqlPdo, 'users');
        compareSampleData($sqliteUsers, $mysqlPdo, 'users', 3);
        
        // Compare login_tokens table
        compareTableCount($sqliteUsers, $mysqlPdo, 'login_tokens');
        
    } catch (Exception $e) {
        echo "✗ Error accessing users database: " . $e->getMessage() . "\n\n";
        $errors++;
    }
} else {
    echo "⚠ SQLite users database not found\n\n";
    $warnings++;
}

// ============================================
// Verify Owners Database
// ============================================
echo "==========================================\n";
echo "Owners Database Verification\n";
echo "==========================================\n\n";

if (file_exists($SQLITE_OWNERS)) {
    try {
        $sqliteOwners = new PDO("sqlite:{$SQLITE_OWNERS}");
        $sqliteOwners->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Compare owners table
        compareTableCount($sqliteOwners, $mysqlPdo, 'owners');
        compareSampleData($sqliteOwners, $mysqlPdo, 'owners', 5);
        
    } catch (Exception $e) {
        echo "✗ Error accessing owners database: " . $e->getMessage() . "\n\n";
        $errors++;
    }
} else {
    echo "⚠ SQLite owners database not found\n\n";
    $warnings++;
}

// ============================================
// Data Integrity Checks
// ============================================
echo "==========================================\n";
echo "Data Integrity Checks\n";
echo "==========================================\n\n";

echo "1. Check for NULL values in required fields\n";
try {
    $nullTitle = $mysqlPdo->query("SELECT COUNT(*) FROM articles WHERE title IS NULL OR title = ''")->fetchColumn();
    if ($nullTitle == 0) {
        echo "  ✓ No NULL/empty titles in articles\n";
    } else {
        echo "  ✗ Found {$nullTitle} articles with NULL/empty title\n";
        $errors++;
    }
} catch (Exception $e) {
    echo "  ⚠ Could not check: " . $e->getMessage() . "\n";
    $warnings++;
}

echo "\n2. Check for orphaned foreign keys\n";
try {
    // Check comments without articles
    $orphanComments = $mysqlPdo->query("
        SELECT COUNT(*) FROM comments c 
        LEFT JOIN articles a ON c.article_id = a.id 
        WHERE a.id IS NULL
    ")->fetchColumn();
    
    if ($orphanComments == 0) {
        echo "  ✓ No orphaned comments\n";
    } else {
        echo "  ✗ Found {$orphanComments} comments without articles\n";
        $errors++;
    }
} catch (Exception $e) {
    echo "  ⚠ Could not check: " . $e->getMessage() . "\n";
    $warnings++;
}

echo "\n3. Check date formats\n";
try {
    $invalidDates = $mysqlPdo->query("
        SELECT COUNT(*) FROM articles 
        WHERE date_add = '0000-00-00 00:00:00' OR date_add IS NULL
    ")->fetchColumn();
    
    if ($invalidDates == 0) {
        echo "  ✓ All dates are valid\n";
    } else {
        echo "  ⚠ Found {$invalidDates} articles with invalid dates\n";
        $warnings++;
    }
} catch (Exception $e) {
    echo "  ⚠ Could not check: " . $e->getMessage() . "\n";
    $warnings++;
}

echo "\n";

// ============================================
// Summary
// ============================================
echo "==========================================\n";
echo "Verification Summary\n";
echo "==========================================\n";
echo "Errors:   {$errors}\n";
echo "Warnings: {$warnings}\n";
echo "\n";

if ($errors == 0 && $warnings == 0) {
    echo "✓ PERFECT: Migration successful with no issues!\n";
    echo "\nNext steps:\n";
    echo "1. Update config.php to use DB_TYPE = 'mysql'\n";
    echo "2. Test application thoroughly\n";
    echo "3. Keep SQLite backups for at least 1 month\n";
} elseif ($errors == 0) {
    echo "⚠ GOOD: Migration successful but with some warnings\n";
    echo "Review warnings above before deploying to production\n";
} else {
    echo "✗ ISSUES FOUND: Review errors above\n";
    echo "You may need to re-run migration or fix data manually\n";
}

echo "\n";
exit($errors > 0 ? 1 : 0);
