<?php
// migration/migrate_articles_fixed.php
// Fixed migration script untuk handle NULL values

// Define APP_PATH first
define('APP_PATH', 'D:/_titip_pa_kaji/UwAmp/www/MPC1');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/config_mysql.php';

echo "===========================================\n";
echo "Fixed Articles Migration (with NULL handling)\n";
echo "===========================================\n\n";

// Connect to SQLite
$sqlitePath = APP_PATH . '/storage/database/articles.db';
$sqlitePdo = new PDO("sqlite:$sqlitePath");
$sqlitePdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Connect to MySQL
$mysqlPdo = getDatabaseConnection();

// Get total articles from SQLite
$total = $sqlitePdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
echo "Total articles in SQLite: $total\n\n";

// Get current count in MySQL
$mysqlCount = $mysqlPdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
echo "Current articles in MySQL: $mysqlCount\n\n";

// Truncate and re-import?
if ($mysqlCount > 0) {
    echo "Deleting existing articles from MySQL...\n";
    $mysqlPdo->exec("SET FOREIGN_KEY_CHECKS=0");
    $mysqlPdo->exec("TRUNCATE TABLE articles");
    $mysqlPdo->exec("SET FOREIGN_KEY_CHECKS=1");
    echo "✓ Truncated articles table in MySQL\n\n";
}

// Prepare insert statement
$insertSql = "INSERT INTO articles 
    (id, title, content, hashtags, date_add, date_update, is_publish, 
     allow_comments, views, slug, reference_for, token, byte_size, 
     is_replicated, replicated_at)
VALUES 
    (:id, :title, :content, :hashtags, :date_add, :date_update, :is_publish,
     :allow_comments, :views, :slug, :reference_for, :token, :byte_size,
     :is_replicated, :replicated_at)";

$insertStmt = $mysqlPdo->prepare($insertSql);

// Fetch all articles
$selectStmt = $sqlitePdo->query("SELECT * FROM articles");

$success = 0;
$failed = 0;
$errors = [];

echo "Starting migration...\n";
echo str_repeat("-", 60) . "\n";

while ($row = $selectStmt->fetch(PDO::FETCH_ASSOC)) {
    try {
        // Clean NULL values for NOT NULL columns
        $row['is_publish'] = $row['is_publish'] ?? 0;
        $row['allow_comments'] = $row['allow_comments'] ?? 0;
        $row['views'] = $row['views'] ?? 0; // FIX: NULL views to 0
        $row['byte_size'] = $row['byte_size'] ?? 0;
        $row['is_replicated'] = $row['is_replicated'] ?? 0;
        
        $insertStmt->execute([
            ':id' => $row['id'],
            ':title' => $row['title'],
            ':content' => $row['content'],
            ':hashtags' => $row['hashtags'],
            ':date_add' => $row['date_add'],
            ':date_update' => $row['date_update'],
            ':is_publish' => (int)$row['is_publish'],
            ':allow_comments' => (int)$row['allow_comments'],
            ':views' => (int)$row['views'],
            ':slug' => $row['slug'],
            ':reference_for' => $row['reference_for'],
            ':token' => $row['token'],
            ':byte_size' => (int)$row['byte_size'],
            ':is_replicated' => (int)$row['is_replicated'],
            ':replicated_at' => $row['replicated_at']
        ]);
        
        $success++;
        
        if ($success % 100 == 0) {
            echo "Progress: $success/$total (" . round(($success/$total)*100, 1) . "%)\n";
        }
        
    } catch (PDOException $e) {
        $failed++;
        $errors[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'error' => $e->getMessage()
        ];
        
        if ($failed <= 10) { // Show first 10 errors
            echo "✗ Error on article ID {$row['id']}: " . $e->getMessage() . "\n";
        }
    }
}

echo str_repeat("=", 60) . "\n";
echo "\n✓ Migration Complete!\n\n";
echo "Summary:\n";
echo "  Success: $success articles\n";
echo "  Failed:  $failed articles\n";
echo "  Total:   $total articles\n\n";

if ($failed > 0) {
    echo "⚠ $failed articles failed to migrate. Check errors above.\n";
    
    // Save errors to file
    file_put_contents(
        APP_PATH . '/migration/migration_errors.json',
        json_encode($errors, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );
    echo "  Errors saved to: migration/migration_errors.json\n";
}

// Verify count
$finalCount = $mysqlPdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
echo "\nFinal MySQL article count: $finalCount\n";
