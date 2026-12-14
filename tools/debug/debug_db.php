<?php
define('APP_PATH', dirname(__DIR__, 2));
require_once APP_PATH . '/config/config.php';

// ===== PENGAMAN AKSES: hanya untuk user yang sudah login =====
// File ini menampilkan data sensitif (user, token login, artikel).
if (!isset($_SESSION['_user']['roles']) || !hasPermission(ROLE_DETAIL_USER)) {
	http_response_code(403);
	echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>403</title></head>'
		. '<body style="font-family:sans-serif;padding:2rem;">'
		. '<h2>403 &mdash; Akses ditolak</h2>'
		. '<p>Halaman debug hanya untuk user yang sudah login dengan izin yang cukup.</p>'
		. '<p><a href="/login">Login di sini</a></p></body></html>';
	exit;
}
$db = new SQLite3(DB_PATH_USERS);
$dba = new SQLite3(DB_PATH_ARTICLES);

// --------- USERS
$res = $db->query("SELECT id, name, email FROM users");
echo "<pre>";
while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
    echo "ID: {$row['id']} | {$row['name']} | {$row['email']}\n";
}
echo "</pre><hr>";

// --------- TOKENS
$res = $db->query("SELECT user_id, token, expires_at FROM login_tokens");
echo "<pre>";
while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
    echo "ID: {$row['user_id']} | {$row['token']} | {$row['expires_at']}\n";
}
echo "</pre><hr>";

echo '// --------- ONLINE';
$res = $db->query("SELECT session_id, user_id, last_activity, ip_address FROM online_users");
echo "<pre>";
while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
    echo "ID: {$row['session_id']} | {$row['user_id']} | {$row['last_activity']} | {$row['ip_address']}\n";
}
echo "</pre><hr>";


// --------- EMPTY TITLES
$res = $dba->query("SELECT id, title FROM empty_title ORDER BY id DESC LIMIT 0,150");
echo "<pre>";
while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
    echo "ID: {$row['id']} | {$row['title']}\n";
}
echo "</pre><hr>";


// --------- LAST ARTICLES
$res = $dba->query("SELECT id, date_add, date_update, SUBSTR(title, 1, 100) as parttitle, slug, reference_for as rfor, token FROM articles WHERE 1 AND 1 ORDER BY id DESC LIMIT 0,1500");
echo "<pre>";
while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
    echo "ID: {$row['id']} | {$row['date_add']} | {$row['date_update']} | {$row['token']} | {$row['parttitle']} | {$row['slug']} | {$row['rfor']}\n";
}
echo "</pre><hr>";


// --------- replicated
$res = $dba->query("SELECT id, title, is_replicated FROM articles WHERE 1 AND is_replicated = 0 ORDER BY id DESC LIMIT 0,150");
echo "<pre>---- REPICATED ------
";
while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
    echo "ID: {$row['id']} | {$row['title']} | {$row['is_replicated']}\n";
}
echo "</pre><hr>";


?>