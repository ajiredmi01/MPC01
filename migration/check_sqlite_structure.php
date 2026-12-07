<?php
$pdo = new PDO('sqlite:storage/database/articles.db');
$result = $pdo->query('PRAGMA table_info(articles)');

echo "SQLite articles table structure:\n";
echo str_repeat("=", 60) . "\n";
printf("%-20s | %-15s | %-8s | %s\n", "Name", "Type", "Not Null", "Default");
echo str_repeat("=", 60) . "\n";

foreach ($result as $row) {
    printf("%-20s | %-15s | %-8s | %s\n", 
        $row['name'], 
        $row['type'], 
        $row['notnull'], 
        $row['dflt_value'] ?? 'NULL'
    );
}
