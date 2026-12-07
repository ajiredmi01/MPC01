<?php
// Temporary script to find correct MySQL password

$host = 'localhost';
$port = 3306;
$user = 'root';
$passwords = ['', 'root', 'mysql', 'password', '123456', 'admin', 'wamp'];

echo "===========================================\n";
echo "Finding MySQL Password (MySQL 8.x)\n";
echo "===========================================\n\n";

foreach ($passwords as $pass) {
    echo "Testing password: '" . ($pass === '' ? '(empty)' : $pass) . "'... ";
    
    try {
        $dsn = "mysql:host=$host;port=$port;charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false
        ]);
        
        echo "✓ SUCCESS!\n";
        echo "\nCorrect credentials:\n";
        echo "  Username: $user\n";
        echo "  Password: " . ($pass === '' ? '(empty string)' : $pass) . "\n";
        
        // Test query
        $version = $pdo->query("SELECT VERSION()")->fetchColumn();
        echo "  MySQL Version: $version\n";
        
        echo "\nUpdate config/config_mysql.php with:\n";
        echo "  define('DB_PASS', '$pass');\n";
        exit(0);
        
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (strpos($msg, 'Access denied') !== false) {
            echo "✗ Access denied\n";
        } elseif (strpos($msg, 'No connection') !== false) {
            echo "✗ Connection refused (wrong port?)\n";
        } else {
            echo "✗ Error: " . substr($msg, 0, 50) . "...\n";
        }
    }
}

echo "\n❌ None of the common passwords worked.\n";
echo "\nTroubleshooting:\n";
echo "1. Buka phpMyAdmin di WAMP64 untuk cek password\n";
echo "2. Atau gunakan MySQL command line:\n";
echo "   D:\\_titip_pa_kaji\\wamp64-2\\bin\\mysql\\mysql8.4.7\\bin\\mysql.exe -u root -p\n";
exit(1);
