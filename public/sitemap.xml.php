<?
// public/sitemap.xml.php
header('Content-Type: application/xml');
echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

$pdo = new PDO("sqlite:" . APP_PATH . "/storage/database/articles.db");
$stmt = $pdo->query("SELECT id, title, date_add FROM articles ORDER BY date_add DESC");
while ($row = $stmt->fetch()) {
    $slug = slugify($row['title']);
    // Contoh URL artikel detail:
    // http://192.168.0.100:8897/artikel/linux-security-modules-lsm
    $url = BASE_URL . "artikel/$slug/{$row['id']}";
    echo "<url><loc>$url</loc><lastmod>" . date('Y-m-d', strtotime($row['date_add'])) . "</lastmod></url>";
}
echo '</urlset>';