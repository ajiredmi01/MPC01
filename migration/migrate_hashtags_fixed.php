<?php
// migration/migrate_hashtags_fixed.php
// Fixed migration script untuk hashtags

// Define APP_PATH first
define('APP_PATH', 'D:/_titip_pa_kaji/UwAmp/www/MPC1');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/config_mysql.php';

echo "===========================================\n";
echo "Fixed Hashtags Migration\n";
echo "===========================================\n\n";

// Connect to SQLite
$sqlitePath = APP_PATH . '/storage/database/articles.db';
$sqlitePdo = new PDO("sqlite:$sqlitePath");
$sqlitePdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Connect to MySQL
$mysqlPdo = getDatabaseConnection();

// Get total hashtags from SQLite
$total = $sqlitePdo->query("SELECT COUNT(*) FROM hashtags")->fetchColumn();
echo "Total hashtags in SQLite: $total\n\n";

// Get current count in MySQL
$mysqlCount = $mysqlPdo->query("SELECT COUNT(*) FROM hashtags")->fetchColumn();
echo "Current hashtags in MySQL: $mysqlCount\n\n";

// Delete and re-import
if ($mysqlCount > 0) {
    echo "Deleting existing hashtags from MySQL...\n";
    $mysqlPdo->exec("DELETE FROM hashtags");
    echo "✓ Deleted hashtags from MySQL\n\n";
}

// Prepare insert statement
$insertSql = "INSERT INTO hashtags 
    (id, hashtag, num_article, num_search, is_allow)
VALUES 
    (:id, :hashtag, :num_article, :num_search, :is_allow)";

$insertStmt = $mysqlPdo->prepare($insertSql);

// Fetch all hashtags
$selectStmt = $sqlitePdo->query("SELECT * FROM hashtags");

$success = 0;
$failed = 0;
$errors = [];

echo "Starting migration...\n";
echo str_repeat("-", 60) . "\n";

while ($row = $selectStmt->fetch(PDO::FETCH_ASSOC)) {
    try {
        // Clean NULL values for NOT NULL columns
        $row['num_article'] = $row['num_article'] ?? 0;
        $row['num_search'] = $row['num_search'] ?? 0;
        $row['is_allow'] = $row['is_allow'] ?? 0;
        
        $insertStmt->execute([
            ':id' => $row['id'],
            ':hashtag' => $row['hashtag'],
            ':num_article' => (int)$row['num_article'],
            ':num_search' => (int)$row['num_search'],
            ':is_allow' => (int)$row['is_allow']
        ]);
        
        $success++;
        
    } catch (PDOException $e) {
        $failed++;
        $errors[] = [
            'id' => $row['id'],
            'hashtag' => $row['hashtag'],
            'error' => $e->getMessage()
        ];
        
        echo "✗ Error on hashtag ID {$row['id']}: " . $e->getMessage() . "\n";
    }
}

echo str_repeat("=", 60) . "\n";
echo "\n✓ Migration Complete!\n\n";
echo "Summary:\n";
echo "  Success: $success hashtags\n";
echo "  Failed:  $failed hashtags\n";
echo "  Total:   $total hashtags\n\n";

// Verify count
$finalCount = $mysqlPdo->query("SELECT COUNT(*) FROM hashtags")->fetchColumn();
echo "Final MySQL hashtag count: $finalCount\n";
