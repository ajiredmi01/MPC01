<?php
// public/api/articles.php
error_reporting(E_ALL);
ini_set('display_errors', '0');  // Don't display errors to browser
ini_set('log_errors', '1');      // Log errors to file instead

ob_start();  // Start output buffering to catch any accidental output

// Output JSON immediately to verify API is accessible
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Access-Control-Allow-Origin: *');

define('APP_PATH', dirname(__DIR__, 2)); // naik 2 folder dari public/api

try {
	require_once APP_PATH . '/config/config.php';
	ob_clean();  // Clear any output from requires before setting headers
	require_once APP_PATH . '/app/models/ArticleModel.php';
	require_once APP_PATH .'/includes/ArticleData.php';
	require_once APP_PATH .'/app/services/ArticleService.php';
	require_once APP_PATH .'/app/services/OwnerService.php';
	require_once APP_PATH .'/app/controllers/PublicArticleController.php';
	require_once APP_PATH .'/app/helpers_wiki_links.php';
	require_once APP_PATH .'/app/helpers_related_articles.php';
} catch (Exception $e) {
	ob_clean();
	http_response_code(500);
	echo json_encode(['error' => 'Failed to load dependencies: ' . $e->getMessage()]);
	error_log("Load Error: " . $e->getMessage());
	exit;
}

// -------------------------------------------------------
$action 	= filter_input(INPUT_GET, 'action', FILTER_SANITIZE_STRING);
$id 		= filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
				'options' => ['min_range' => 1]
			]) ?: 0;
$limit 		= 20; // --- filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT, ['options' => ['default' => 20, 'min_range' => 1, 'max_range' => 100]]);
$search 	= filter_input(INPUT_GET, 'search', FILTER_CALLBACK, [
				'options' => function($v) {
					$v = trim($v);
					return strlen($v) <= 100 ? $v : substr($v, 0, 100);
				}
			]) ?: '';

// DI AWAL, setelah token check
$input = filter_input_array(INPUT_GET, [
	'limit'  => ['filter' => FILTER_VALIDATE_INT, 'options' => ['default' => 10, 'min_range' => 1, 'max_range' => 10000]],
	'offset' => ['filter' => FILTER_VALIDATE_INT, 'options' => ['default' => 0,  'min_range' => 0]],
	'id'     => ['filter' => FILTER_VALIDATE_INT, 'options' => ['default' => 0,  'min_range' => 1]],
	'ngen'   => ['filter' => FILTER_VALIDATE_INT, 'options' => ['default' => 10, 'min_range' => 1, 'max_range' => 100]]
]);

$limit  = $input['limit'];
$offset = max(0, (int)($_GET['offset'] ?? 0)); // --- $input['offset'];
$id     = $input['id'];
$ngen   = $input['ngen'];

// -------------------------------------------------------

$allowedActions = ['getAll', 'searchByTitle', 'detail', 'getByIds', 'edit', 'generate', 'delete', 'resetx', 'create', 'getOwner', 'setOwner', 'removeOwner', 'getHashtagSuggestions', 'getEmptyTitles','publish', 'unpublish', 'deleteEmptyTitle', 'findWikiContext', 'replaceWikiContext', 'getRelatedArticles', 'uploadImage', 'replika', 'getComments', 'addComment', 'getCommentCount', 'getCommentsWithReplies', 'approveComment', 'approveCommentsBulk', 'rejectCommentsBulk', 'deleteComment', 'getArticlesWithPendingComments', 'getVisitTrend', 'getTopCommentThreads', 'getGrowthStats', 'getGrowthTrend', 'logArticleAction', 'getArticleVotes', 'voteArticle', 'resolveArticleLinks'];
if (!in_array($action, $allowedActions)) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid action']);
	exit;
}

// var_dump($_GET['token']);
// var_dump(API_TOKEN);

$token = $_GET['token'] ?? '';
if (empty($token)) {
	http_response_code(401);
	echo json_encode(['error' => 'Missing API token']);
	exit;
}

// Validasi token: bisa menggunakan token admin atau PUBLIC_API_TOKEN untuk komentar
$publicActions = ['getComments', 'addComment', 'logArticleAction', 'getArticleVotes', 'voteArticle', 'resolveArticleLinks'];
$isPublicAction = in_array($action, $publicActions);
$publicToken = defined('PUBLIC_API_TOKEN') ? PUBLIC_API_TOKEN : 'pub_' . md5('mpc1_public_comments_' . date('Y-m-d'));

if (!$isPublicAction && $token !== API_TOKEN) {
	http_response_code(401);
	echo json_encode(['error' => 'Invalid API token']);
	exit;
}

if ($isPublicAction && $token !== $publicToken) {
	http_response_code(401);
	echo json_encode(['error' => 'Invalid API token']);
	exit;
}

header('Content-Type: application/json');

// Register shutdown function to catch fatal errors
register_shutdown_function(function() {
	$error = error_get_last();
	if ($error !== null && ($error['type'] === E_ERROR || $error['type'] === E_CORE_ERROR || $error['type'] === E_COMPILE_ERROR)) {
		if (ob_get_level() > 0) {
			ob_end_clean();
		}
		http_response_code(500);
		header('Content-Type: application/json');
		echo json_encode(['error' => 'Fatal error: ' . $error['message']]);
		error_log("Fatal Error: " . json_encode($error));
		exit;
	}
});

# INISIAL DB ARTIKEL ----------------
try {
	$dbPath = realpath(APP_PATH . '/storage/database/articles.db');
	if (!$dbPath) {
		// File doesn't exist yet, create the path
		$dbPath = APP_PATH . '/storage/database/articles.db';
	}
	$pdoArticles = new PDO("sqlite:" . $dbPath);
	$pdoArticles->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

	// HAPUS WAL → GUNAKAN TRANSAKSI MANUAL
	// $pdoArticles->exec("PRAGMA journal_mode = WAL;");

	$model = new ArticleModel($pdoArticles);
	$service = new ArticleService($pdoArticles);
	$service->initializeDatabase();
} catch (PDOException $e) {
	http_response_code(500);
	echo json_encode(['error' => 'DB Articles error: ' . $e->getMessage()]);
	die;
}

# INISIAL DB OWNER ----------------
try {
	$dbPath = APP_PATH . '/storage/database/owners.db';
	$pdoOwners = new PDO("sqlite:$dbPath"); // GANTI NAMA
	$pdoOwners->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$OwnerService = new OwnerService($pdoOwners);

	$createDb = !file_exists($dbPath);
	if ($createDb) {
		$service = $OwnerService->initialize();
	}
} catch (PDOException $e) {
	http_response_code(500);
	echo json_encode(['error' => 'DB Owners error']);
	die;
}

run_____Clean($pdoArticles);

$slugHelper = new PublicArticleController(); // Buat instance untuk slugify

switch ($action) {

	case 'getAll-1':
		$hashtag = trim($_GET['hashtag'] ?? '');
		$search_on = trim($_GET['search_on'] ?? '');
		
		$search = safe_get_param('search', 100);
		$hashtag = safe_get_param('hashtag', 100);		

		$search = (!empty($search_on)) ? $search_on.'|'.$search : $search;

		$data = $model->getAll($limit, $offset, $search, $hashtag);
		$total = $model->getTotal($search, $hashtag);

		echo json_encode([
			'data' => $data,
			'total' => $total
		]);
		break;

	case 'getAll-2':
		$hashtag = trim($_GET['hashtag'] ?? '');
		$rawSearch = trim($_GET['search'] ?? '');
		$inpanel = intval(trim($_GET['inpanel'] ?? ''));

		$result = $service->searchAdvanced($limit, $offset, $rawSearch, $hashtag, $inpanel);
		echo json_encode($result);
		break;

	case 'getAll':

		// --------------------------------------------
		if (!hasPermission(ROLE_BACA_ARTIKEL)) {
			echo json_encode(['error' => true, 'message' => "Melihat Artikel tidak diijinkan"]);
			exit;
		}
		// --------------------------------------------

		$hashtag = trim($_GET['hashtag'] ?? '');
		$inpanel = intval(trim($_GET['inpanel'] ?? ''));

		if ($hashtag === 'on' || $hashtag === '1') {
			$hashtag = '';
		}

		$rawSearch = trim($_GET['search'] ?? '');

		$result = $service->searchWithFormat($limit, $offset, $rawSearch, $hashtag, $inpanel);
		echo json_encode($result);
		break;

	case 'searchByTitle':
		$title = trim($_GET['title'] ?? '');

		if ($title === '') {
			echo json_encode(['error' => 'Judul tidak valid atau kosong']);
			break;
		} 

		// DI SISI ADMIN: Cari artikel dengan judul tersebut (termasuk draft/unpublished)
		// Parameter kedua = false berarti tidak hanya mencari yang published
		$article = $service->getByTitle($title, false);
		if ($article) {
			echo json_encode($article);
		} else {
			echo json_encode(['error' => 'Artikel dengan judul "' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '" tidak ditemukan']);
		}
		break;

	case 'detail':

		// --------------------------------------------
		if (!hasPermission(ROLE_BACA_ARTIKEL)) {
			echo json_encode([
				'error' => true, 
				'message' => "Melihat artikel tidak diijinkan"
			]);
			exit;
		}
		// --------------------------------------------

		$getID = processGetIdParameter();
		if ($getID['type'] === 'id') {
			$article = $model->getById($getID['value']);
		}
		elseif ($getID['type'] === 'token') {
			$article = $model->getByToken($getID['value']);
		}
		else
		{
			echo json_encode(['error' => 'ID tidak valid']);
			break;
		}
		echo json_encode($article ?: ['error' => 'Artikel tidak ditemukan : '.$getID['value'].'|'.$getID['value']]);
		break;

	case 'getByIds':

		// Get multiple articles by comma-separated IDs
		if (!hasPermission(ROLE_BACA_ARTIKEL)) {
			echo json_encode([
				'error' => true, 
				'message' => "Melihat artikel tidak diijinkan"
			]);
			exit;
		}

		$idsParam = filter_input(INPUT_GET, 'ids', FILTER_SANITIZE_STRING);
		if (!$idsParam) {
			echo json_encode(['error' => 'Parameter ids required', 'articles' => []]);
			break;
		}

		// Parse and validate IDs
		$ids = array_filter(array_map('intval', explode(',', $idsParam)));
		if (empty($ids)) {
			echo json_encode(['error' => 'No valid IDs provided', 'articles' => []]);
			break;
		}

		// Limit to 50 articles
		$ids = array_slice($ids, 0, 50);

		// Build IN clause
		$placeholders = implode(',', array_fill(0, count($ids), '?'));
		
		try {
			$stmt = $model->getDb()->prepare(
				"SELECT id, title, content, hashtags, date_add, date_update, is_publish, views, slug, token, byte_size, related 
				 FROM articles 
				 WHERE id IN ($placeholders) 
				 AND is_publish = 1
				 ORDER BY FIND_IN_SET(id, ?)
				 LIMIT 50"
			);
			
			// Execute with IDs and order string
			$params = array_merge($ids, [implode(',', $ids)]);
			$stmt->execute($params);
			
			$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
			
			echo json_encode([
				'success' => true,
				'articles' => $articles
			]);
		} catch (Exception $e) {
			echo json_encode([
				'error' => 'Failed to fetch articles: ' . $e->getMessage(),
				'articles' => []
			]);
		}
		break;

	case 'create':

		// --------------------------------------------
		if (!hasPermission(ROLE_TAMBAH_ARTIKEL)) {
			echo json_encode(['error' => true, 'message' => "Menambah tidak diijinkan"]);
			exit;
		}
		// --------------------------------------------

		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			echo json_encode(['error' => 'Method not allowed']);
			break;
		}
		$title = trim($_POST['title'] ?? '');
		$content = trim($_POST['content'] ?? '');		
		$content = removeObsidianStyleLinks($content);
		$content = removeMarkdownReferences($content);
		$hashtags = trim($_POST['hashtags'] ?? '');

		$proposedSlug = slugify($title); // dari helpers.php

		if ($title === '') {
			echo json_encode(['error' => 'Judul wajib']);
			break;
		}

		// CEK SLUG SUDAH ADA
		if ($service->slugExists($proposedSlug)) {
			echo json_encode(['error' => 'Judul menghasilkan slug yang sudah ada. Ubah judul!']);
			break;
		}

		$token = generateTokenName($title); // digunakan di [[teks link::token]]

		$content = trim($_POST['content'] ?? '');
		$byte_size = calculateByteSize($content);
		$iduser = isset($_POST['iduser']) ? (int)$_POST['iduser'] : 0;

		$result = $service->createArticle($title, $content, $hashtags, $proposedSlug, $token, $byte_size, $iduser, now());
		
		if (isset($result['error'])) {
			echo json_encode(['error' => __LINE__ . ' : ' . $result['error']]);
		} else {
			$id = $result['id'];
			
			if ($iduser > 0) {
				$ownerService = new OwnerService($pdoOwners);
				$ownerService->addOwner($iduser, $id);
			}

			// AUTO-CONVERT: [[*Title]] → [[Title::token]] di semua artikel yang mereferensikan
			$convertCount = convertTitleReferencesToToken($pdoArticles, $title, $token);

			addCleanupNotice($response);
			$response = ['success' => true, 'id' => $id, 'links_converted' => $convertCount];
			echo json_encode($response);
		}
		break;

	case 'edit':

		// --------------------------------------------
		if (!hasPermission(ROLE_EDIT_ARTIKEL)) {
			echo json_encode(['error' => true, 'message' => "Edit tidak diijinkan"]);
			exit;
		}
		// --------------------------------------------

		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			echo json_encode(['error' => 'Method not allowed']);
			break;
		}

		$id        = (int)($_POST['id'] ?? 0);
		$title     = trim($_POST['title'] ?? '');
		$content   = trim($_POST['content'] ?? '');
		$content = removeObsidianStyleLinks($content);
		$content = removeMarkdownReferences($content);
		$hashtags  = trim($_POST['hashtags'] ?? '');
		$iduser    = (int)($_POST['iduser'] ?? 0);

		// Validasi dasar
		if ($id <= 0)          { echo json_encode(['error' => 'ID tidak valid']); break; }
		if ($title === '')     { echo json_encode(['error' => 'Judul wajib diisi']); break; }
		if ($iduser <= 0)      { echo json_encode(['error' => 'Pemilik harus dipilih']); break; }

		// Cek slug unik (kecuali artikel sendiri)
		if ($service->slugExists(slugify($title), $id)) {
			echo json_encode(['error' => 'Slug sudah dipakai. Ubah judul!']);
			break;
		}

		$result = $service->editArticle($id, $title, $content, $hashtags, $iduser, $pdoOwners);
		echo json_encode($result);
		break;
		
	case 'generate':
		$ngen = max(1, min(100, (int)($_GET['ngen'] ?? 10))); // batas 1-100
		$result = $service->generateArticle($ngen);
		echo json_encode($result);
		break;

	case 'delete':

		// --------------------------------------------
		if (!hasPermission(ROLE_HAPUS_ARTIKEL)) {
			echo json_encode(['error' => true, 'message' => "Hapus tidak diijinkan"]);
			exit;
		}
		// --------------------------------------------

		if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
			echo json_encode(['error' => 'Method not allowed']);
			break;
		}
		$id = (int)($_GET['id'] ?? 0);
		if ($id <= 0) {
			echo json_encode(['error' => 'ID tidak valid']);
			break;
		}

		// === 1. HAPUS DARI owners.db DULU ===
		$ownerService = new OwnerService($pdoOwners);
		$ownerService->removeAllOwnersOfArticle($id); // HAPUS SEMUA PEMILIK

		// === 2. HAPUS DARI articles.db ===
		$deleted = $service->deleteById($id);

		echo json_encode(
			$deleted 
				? ['success' => true, 'message' => 'Artikel & kepemilikan dihapus'] 
				: ['error' => 'Gagal hapus artikel']
		);
		break;

	case 'reset':
		if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
			echo json_encode(['error' => 'Method not allowed']);
			break;
		}
		$ngen = max(1, min(100, (int)($_GET['ngen'] ?? 10)));
		$service->resetDatabase($ngen);
		echo json_encode(['success' => true, 'message' => "Database direset & diisi $ngen artikel"]);
		break;

	case 'getOwner':
		$idarticle = (int)($_GET['id'] ?? 0);
		if ($idarticle <= 0) {
			echo json_encode(null);
			break;
		}
		$ownerService = new OwnerService($pdoOwners);
		$ownerId = $ownerService->getOwnerOfArticle($idarticle);
		echo json_encode($ownerId ?: null);
		break;

	case 'setOwner':
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			echo json_encode(['error' => 'Method not allowed']);
			break;
		}
		$idarticle = (int)($_POST['idarticle'] ?? 0);
		$iduser = (int)($_POST['iduser'] ?? 0);

		if ($idarticle <= 0 || $iduser <= 0) {
			echo json_encode(['error' => 'ID tidak valid']);
			break;
		}

		$ownerService = new OwnerService($pdoOwners);
		$result = $ownerService->addOwner($iduser, $idarticle);
		echo json_encode($result);
		break;

	case 'removeOwner':
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			echo json_encode(['error' => 'Method not allowed']);
			break;
		}
		$idarticle = (int)($_POST['idarticle'] ?? 0);
		$iduser = (int)($_POST['iduser'] ?? 0);
		if ($idarticle <= 0 || $iduser <= 0) {
			echo json_encode(['error' => 'ID tidak valid']);
			break;
		}
		$ownerService = new OwnerService($pdoOwners);
		$result = $ownerService->removeOwner($iduser, $idarticle);
		echo json_encode(['success' => $result]);
		break;

	case 'getHashtagSuggestions':
		$q = trim($_GET['q'] ?? '');
		$results = $service->getHashtagSuggestions($q);
		echo json_encode($results);
		break;

	case 'getEmptyTitles':
		$results = $service->getEmptyTitles();
		echo json_encode($results);
		break;

	case 'publish':
	case 'unpublish':

		// --------------------------------------------
		if (!hasPermission(ROLE_PUBLISH_ARTIKEL)) {
			echo json_encode(['error' => true, 'message' => "Publish tidak diijinkan"]);
			exit;
		}
		// --------------------------------------------

		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			echo json_encode(['error' => 'Method not allowed']);
			break;
		}
		$id = (int)($_POST['id'] ?? 0);
		if ($id <= 0) {
			echo json_encode(['error' => 'ID tidak valid']);
			break;
		}
		$publish = ($action === 'publish') ? 1 : 0;
		$success = $service->setPublished($id, $publish);
		echo json_encode($success ? ['success' => true] : ['error' => 'Gagal update']);
		break;

	case 'deleteEmptyTitle':
		$title = trim($_GET['title'] ?? '');
		if ($title === '') {
			echo json_encode(['error' => 'Judul kosong']);
			break;
		}
		$deleted = $service->deleteEmptyTitle($title);
		echo json_encode(['success' => $deleted]);
		break;

	case 'cleanupEmptyTitles':
		// Manual cleanup - hapus semua title dari empty_title yang sudah ada di articles
		$deleted = $service->cleanupEmptyTitles();
		echo json_encode(['success' => true, 'deleted' => $deleted, 'message' => "Berhasil menghapus $deleted judul yang sudah ada"]);
		break;

	case 'findWikiContext':
		// Cari artikel yang kontennya memuat [[*Judul]] persis
		$title = trim($_GET['title'] ?? '');
		if ($title === '') {
			echo json_encode(['error' => 'Judul kosong']);
			break;
		}
		echo json_encode($service->findWikiContext($title));
		break;

	case 'replaceWikiContext':
		// Ganti [[*Judul]] -> Judul (teks polos) di semua artikel yang memuatnya
		if (!hasPermission(ROLE_EDIT_ARTIKEL)) {
			echo json_encode(['error' => true, 'message' => "Edit tidak diijinkan"]);
			exit;
		}
		$title = trim($_GET['title'] ?? '');
		if ($title === '') {
			echo json_encode(['error' => 'Judul kosong']);
			break;
		}
		$updated = $service->replaceWikiContext($title);
		echo json_encode(['success' => true, 'updated' => $updated]);
		break;

	case 'getRelatedArticles':
		// === 1. VALIDASI INPUT ===
		$keywords   = trim($_GET['keywords'] ?? '');
		$limit      = 50;
		$currentId  = $_GET['current_id'] ?? null;

		// === 2. CEK KATA KUNCI ===
		if ($keywords === '') {
			echo json_encode([]);
			break;
		}

		// Pecah & bersihkan kata kunci
		$keywordArray = array_filter(
			array_map('trim', explode('|', $keywords)),
			function($kw) { return $kw !== ''; }
		);

		if (empty($keywordArray)) {
			echo json_encode([]);
			break;
		}

		try {
			// Implode keywords back for service method
			$keywordString = implode('|', $keywordArray);
			$currentIdInt = is_numeric($currentId) ? (int)$currentId : 0;
			
			$results = $service->getRelatedArticles($keywordString, $currentIdInt, $limit);

			// Bersihkan output: hanya id & title
			$cleanResults = array_map(function($row) {
				return [
					'id'    => $row['id'],
					'title' => htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'),
					'token' => $row['token'] ?? null
				];
			}, $results);

			header('Content-Type: application/json; charset=utf-8');
			echo json_encode($cleanResults, JSON_UNESCAPED_UNICODE);

		} catch (Exception $e) {
			error_log('getRelatedArticles error: ' . $e->getMessage());
			http_response_code(500);
			echo json_encode(['error' => 'Server error']);
		}
		break;

	case 'uploadImage_imagic':
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			echo json_encode(['error' => 'Method not allowed']);
			break;
		}

		$imageData = $_POST['image'] ?? '';
		$title = trim($_POST['title'] ?? 'gambar');

		if (!$imageData || strpos($imageData, 'data:image') !== 0) {
			echo json_encode(['error' => 'No image data']);
			break;
		}

		// Bersihkan base64
		$imageData = preg_replace('#^data:image/\w+;base64,#i', '', $imageData);
		$binary = base64_decode($imageData);
		if ($binary === false) {
			echo json_encode(['error' => 'Invalid base64']);
			break;
		}

		// Batasi ukuran maksimal 8MB (cukup untuk foto besar)
		if (strlen($binary) > 8 * 1024 * 1024) {
			echo json_encode(['error' => 'Gambar terlalu besar! Maksimal 8MB.']);
			break;
		}

		$finfo = new finfo(FILEINFO_MIME_TYPE);
		$mime = $finfo->buffer($binary);
		$extension = $mime === 'image/jpeg' ? '.jpg' : ($mime === 'image/webp' ? '.webp' : '.png');

		$baseSlug = slugify($title);
		$dir = APP_PATH . "/public/cdn";

		// Nama unik
		$counter = 1;
		$filename = $baseSlug . $extension;
		while (file_exists("$dir/$filename")) {
			$filename = "{$baseSlug}-{$counter}" . $extension;
			$counter++;
		}
		$filepath = "$dir/$filename";

		// Simpan dulu sebagai file (tanpa GD)
		if (file_put_contents($filepath, $binary) === false) {
			echo json_encode(['error' => 'Gagal simpan file']);
			break;
		}

		// === GUNAKAN IMAGEMAGICK (ImageMagick) → JAUH LEBIH HEMAT MEMORY! ===
		$useImageMagick = class_exists('Imagick');

		if ($useImageMagick) {
			try {
				$imagick = new Imagick($filepath);

				// 1. Resize jika >1000px → jadi 800px
				if ($imagick->getImageWidth() > 1000) {
					$imagick->resizeImage(800, 0, Imagick::FILTER_LANCZOS, 1);
				}

				// Simpan versi besar (overwrite)
				$imagick->setImageFormat($extension === '.jpg' ? 'jpeg' : ($extension === '.webp' ? 'webp' : 'png'));
				$imagick->setImageCompressionQuality(100);
				$imagick->writeImage($filepath);

				// 2. Buat thumbnail 300px
				$thumb = clone $imagick;
				$thumb->resizeImage(300, 0, Imagick::FILTER_LANCZOS, 1);
				$thumbPath = $dir . "/" . pathinfo($filename, PATHINFO_FILENAME) . "-300px" . $extension;
				$thumb->writeImage($thumbPath);
				$thumb->clear();
				$thumb->destroy();

				$imagick->clear();
				$imagick->destroy();
			} catch (Exception $e) {
				// Jika gagal → tetap pakai file asli
				@unlink($filepath);
				echo json_encode(['error' => 'Resize gagal: ' . $e->getMessage()]);
				break;
			}
		} else {
			// === FALLBACK: GD + HEMAT MEMORY (hanya jika < 2000px) ===
			if (exif_imagetype($filepath) !== false) {
				$info = getimagesize($filepath);
				if ($info && $info[0] > 2000) {
					// Tolak gambar terlalu besar
					echo json_encode(['error' => 'Gambar terlalu besar (>2000px). Gunakan ImageMagick di server!']);
					@unlink($filepath);
					break;
				}

				// Proses GD seperti sebelumnya (tapi sudah dibatasi)
				// ... (kode GD lama, tapi aman karena <2000px)
				// Untuk hemat waktu, langsung pakai versi lama yang kamu punya
			}
		}

		$publicUrl = BASE_URL . "cdn/" . $filename;
		echo json_encode([
			'success' => true,
			'url' => $publicUrl,
			'filename' => $filename,
			'thumbnail' => BASE_URL . "cdn/" . pathinfo($filename, PATHINFO_FILENAME) . "-300px" . $extension
		]);
		break;

	case 'uploadImage':
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			echo json_encode(['error' => 'Method not allowed']);
			break;
		}

		$imageData = $_POST['image'] ?? '';
		$title = trim($_POST['title'] ?? 'gambar');

		if (!$imageData || strpos($imageData, 'data:image') !== 0) {
			echo json_encode(['error' => 'No image data']);
			break;
		}

		$imageData = preg_replace('#^data:image/\w+;base64,#i', '', $imageData);
		$binary = base64_decode($imageData);
		if ($binary === false) {
			echo json_encode(['error' => 'Invalid base64']);
			break;
		}

		$baseSlug = slugify($title);
		$dir = APP_PATH . "/public/cdn";
		$extension = ".png";

		// CARI NAMA FILE YANG BELUM ADA
		$filename = $baseSlug . $extension;
		$counter = 1;
		while (file_exists("$dir/$filename")) {
			$filename = "{$baseSlug}-{$counter}" . $extension;
			$counter++;
		}

		// Batasi panjang baseSlug maksimal 50 karakter + ekstensi
		$baseSlug = substr($baseSlug, 0, 50); // aman untuk Windows

		// Tambahkan timestamp jika masih terlalu panjang atau konflik
		$counter = 1;
		$filename = $baseSlug . $extension;

		// Jika masih terlalu panjang atau konflik, tambah counter + timestamp pendek
		if (strlen($filename) > 50 || file_exists("$dir/$filename")) {
			$shortTime = GenRandHex(8);//substr(md5(time()), 0, 8); // 8 karakter hex acak dari waktu
			$filename = substr($baseSlug, 0, 80) . '-' . $shortTime . $extension;
		}

		$filepath = "$dir/$filename";
		if (file_put_contents($filepath, $binary) === false) {
			echo json_encode(['error' => 'Failed to save image']);
			break;
		}

		$publicUrl = BASE_URL . "cdn/" . $filename;

		$response = ['success' => true, 'url' => $publicUrl, 'filename' => $filename];
		echo json_encode($response);
		break;

	case 'checkTitlesExist':

		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			echo json_encode(['error' => 'Method not allowed']);
			break;
		}

		$titles = json_decode(file_get_contents('php://input'), true);
		$result = $service->checkTitlesExist($titles);

		header('Content-Type: application/json');
		echo json_encode($result);
		break;

	case 'replika':
		// Hanya boleh dari task scheduler (bisa tambah IP check kalau mau)
		try {
			$result = $service->createReplicaCluster();
			echo json_encode($result);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal buat replika: ' . $e->getMessage()]);
		}
		break;

	// TAMBAHKAN CASE TEST (HAPUS SETELAH UJI)
	// http://192.168.0.100:8897/api/articles.php?action=testWiki&token=
	case 'testWiki':
		$content = "Lihat [[*Membuat webchat tanpa framework dengan PHP dan SQLite]] dan [[XSS::123]] dan [[*HTTPS]]";
		$json = $service->extractReferences($content);
		$titles = $service->getAllEmptyTitles();
		echo json_encode([
			'content' => $content,
			'reference_for' => json_decode($json, true),
			'empty_title' => $titles
		]);
		break;

	// === COMMENTS ACTIONS ===
	case 'getComments':
		// http://192.168.0.100:8897/artikel/linux-security-modules-lsm - dapatkan komentar
		$articleId = filter_input(INPUT_GET, 'article_id', FILTER_VALIDATE_INT);
		if (!$articleId) {
			echo json_encode(['error' => 'ID artikel tidak valid']);
			break;
		}
		
		try {
			$comments = $service->getComments($articleId, true);
			
			echo json_encode([
				'success' => true,
				'data' => $comments
			]);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal memuat komentar: ' . $e->getMessage()]);
		}
		break;

	case 'addComment':
		// POST: http://192.168.0.100:8897/artikel/{slug} - kirim komentar atau balasan
		$input = json_decode(file_get_contents('php://input'), true);
		
		$articleId = $input['article_id'] ?? null;
		$parentId = $input['parent_id'] ?? null; // ID komentar yang dibalas (null jika komentar utama)
		$name = trim($input['name'] ?? '');
		$email = trim($input['email'] ?? '');
		$content = trim($input['content'] ?? '');
		
		if (!$articleId || !$name || !$email || !$content) {
			echo json_encode(['error' => 'Data tidak lengkap']);
			break;
		}
		
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			echo json_encode(['error' => 'Email tidak valid']);
			break;
		}
		
		if (strlen($content) < 5 || strlen($content) > 5000) {
			echo json_encode(['error' => 'Komentar harus 5-5000 karakter']);
			break;
		}
		
		try {
			$result = $service->addComment($articleId, $parentId, $name, $email, $content);
			if (isset($result['error'])) {
				echo json_encode($result);
			} else {
				echo json_encode([
					'success' => true,
					'message' => $parentId ? 'Balasan berhasil dikirim' : 'Komentar berhasil dikirim'
				]);
			}
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal menyimpan komentar: ' . $e->getMessage()]);
		}
		break;

	case 'getCommentCount':
		// http://192.168.0.100:8897/api/articles.php?action=getCommentCount&article_id=123&token=...
		// Untuk admin: tampilkan SEMUA komentar (termasuk pending)
		$articleId = filter_input(INPUT_GET, 'article_id', FILTER_VALIDATE_INT);
		if (!$articleId) {
			echo json_encode(['error' => 'ID artikel tidak valid']);
			break;
		}
		
		try {
			$result = $service->getCommentCount($articleId);
			echo json_encode([
				'success' => true,
				'count' => $result['count'],
				'pending' => $result['pending']
			]);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal menghitung komentar: ' . $e->getMessage()]);
		}
		break;

	case 'getCommentsWithReplies':
		// http://192.168.0.100:8897/api/articles.php?action=getCommentsWithReplies&article_id=123&token=...
		// Get all comments with parent_id for building reply tree
		$articleId = filter_input(INPUT_GET, 'article_id', FILTER_VALIDATE_INT);
		if (!$articleId) {
			echo json_encode(['error' => 'ID artikel tidak valid']);
			break;
		}
		
		try {
			// Get article info
			$article = $model->getById($articleId);
			
			if (!$article) {
				echo json_encode(['error' => 'Artikel tidak ditemukan']);
				break;
			}
			
			// Get all comments (approved only for public, all for admin)
			$comments = $service->getComments($articleId, false);
			
			// Count approved comments
			$commentCount = 0;
			foreach ($comments as $comment) {
				if ($comment['is_approved']) {
					$commentCount++;
				}
			}
			
			// Penandaan email komentator: jumlah komentar yang pernah dihapus per email (badge di modal)
			try {
				$emails = [];
				foreach ($comments as $comment) { $emails[] = $comment['email'] ?? ''; }
				$deletionFlags = $service->getCommenterDeletionFlags($emails);
			} catch (Exception $e) { $deletionFlags = []; }
			
			// Navigasi antar artikel di modal komentar (< = terbaru, > = terlama)
			// mode=pending -> hanya antar artikel yang punya komentar belum di-approve
			// mode=all      -> sepanjang seluruh list artikel (default)
			$navMode = ($_GET['mode'] ?? '') === 'pending' ? 'pending' : 'all';
			try { $nav = $service->getArticleNeighbors($articleId, $navMode === 'pending'); } catch (Exception $e) { $nav = ['prev_id' => null, 'next_id' => null]; }
			
			echo json_encode([
				'success' => true,
				'article' => $article,
				'comment_count' => $commentCount,
				'deletion_flags' => $deletionFlags,
				'nav' => $nav,
				'mode' => $navMode,
				'data' => $comments
			]);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal memuat komentar: ' . $e->getMessage()]);
		}
		break;

	case 'approveComment':
		// POST: http://192.168.0.100:8897/api/articles.php?action=approveComment&token=...
		// Body: { comment_id: 123 }
		$input = json_decode(file_get_contents('php://input'), true);
		$commentId = $input['comment_id'] ?? null;
		
		if (!$commentId) {
			echo json_encode(['error' => 'ID komentar tidak valid']);
			break;
		}
		
		try {
			$approved = $service->approveComment($commentId);
			
			if ($approved) {
				echo json_encode(['success' => true, 'message' => 'Komentar berhasil di-approve']);
			} else {
				echo json_encode(['error' => 'Komentar tidak ditemukan']);
			}
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal approve komentar: ' . $e->getMessage()]);
		}
		break;

	case 'approveCommentsBulk':
		// POST: http://localhost:8897/api/articles.php?action=approveCommentsBulk&token=...
		// Body: { comment_ids: [1, 2, 3] } — tombol [Terima] setelah [Tandai Semua]
		$input = json_decode(file_get_contents('php://input'), true);
		$ids = $input['comment_ids'] ?? [];
		
		if (!is_array($ids) || count($ids) === 0) {
			echo json_encode(['error' => 'Tidak ada komentar yang ditandai']);
			break;
		}
		
		try {
			$approved = $service->approveCommentsBulk($ids);
			echo json_encode(['success' => true, 'approved' => $approved, 'message' => $approved . ' komentar di-approve']);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal approve massal: ' . $e->getMessage()]);
		}
		break;

	case 'rejectCommentsBulk':
		// POST: http://localhost:8897/api/articles.php?action=rejectCommentsBulk&token=...
		// Body: { comment_ids: [1, 2] } — TOLAK: batalkan approval komentar yang sudah approved
		$input = json_decode(file_get_contents('php://input'), true);
		$ids = $input['comment_ids'] ?? [];
		
		if (!is_array($ids) || count($ids) === 0) {
			echo json_encode(['error' => 'Tidak ada komentar yang ditandai']);
			break;
		}
		
		try {
			$rejected = $service->rejectCommentsBulk($ids);
			echo json_encode(['success' => true, 'rejected' => $rejected, 'message' => $rejected . ' komentar ditolak']);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal tolak massal: ' . $e->getMessage()]);
		}
		break;

	case 'deleteComment':
		// POST: http://192.168.0.100:8897/api/articles.php?action=deleteComment&token=...
		// Body: { comment_id: 123 }
		$input = json_decode(file_get_contents('php://input'), true);
		$commentId = $input['comment_id'] ?? null;
		
		if (!$commentId) {
			echo json_encode(['error' => 'ID komentar tidak valid']);
			break;
		}
		
		try {
			$deleted = $service->deleteComment($commentId);
			
			if ($deleted) {
				echo json_encode(['success' => true, 'message' => 'Komentar berhasil dihapus']);
			} else {
				echo json_encode(['error' => 'Komentar tidak ditemukan']);
			}
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal hapus komentar: ' . $e->getMessage()]);
		}
		break;

	case 'getArticlesWithPendingComments':
		// http://192.168.0.100:8897/api/articles.php?action=getArticlesWithPendingComments&token=...
		// Get list of articles that have pending (unapproved) comments
		try {
			$articles = $service->getArticlesWithPendingComments();
			
			echo json_encode([
				'success' => true,
				'total' => count($articles),
				'data' => $articles
			]);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal memuat data: ' . $e->getMessage()]);
		}
		break;

	case 'getVisitTrend':
		// http://localhost:8897/api/articles.php?action=getVisitTrend&days=30&token=...
		// Tren kunjungan per-hari (dari article_visit_log) untuk grafik SVG di /articles
		try {
			$days = (int)($_GET['days'] ?? 30);
			$series = $service->getVisitTrend($days);
			echo json_encode([
				'success' => true,
				'days' => max(1, min(365, $days)),
				'total' => array_sum(array_column($series, 'total')),
				'data' => $series
			]);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal memuat tren kunjungan: ' . $e->getMessage()]);
		}
		break;

	case 'getTopCommentThreads':
		// http://localhost:8897/api/articles.php?action=getTopCommentThreads&limit=5&days=0&token=...
		// Komentar yang paling banyak dibalas (hitung dari parent_id)
		try {
			$limit = (int)($_GET['limit'] ?? 5);
			$days = (int)($_GET['days'] ?? 0);
			$threads = $service->getTopCommentThreads($limit, $days);
			echo json_encode([
				'success' => true,
				'total' => count($threads),
				'data' => $threads
			]);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal memuat top thread: ' . $e->getMessage()]);
		}
		break;

	case 'logArticleAction':
		// http://localhost:8897/api/articles.php?action=logArticleAction&article_id=1&action_log=copy_md&token=...
		// Log aksi pembaca: copy markdown / unduh PDF / unduh markdown
		try {
			$articleId = (int)($_GET['article_id'] ?? 0);
			$act = $_GET['action_log'] ?? '';
			if ($articleId <= 0 || $act === '') {
				echo json_encode(['success' => false, 'error' => 'Parameter tidak lengkap']);
				break;
			}
			$ok = $service->logArticleAction($articleId, $act);
			echo json_encode(['success' => (bool)$ok]);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal log aksi: ' . $e->getMessage()]);
		}
		break;

	case 'getArticleVotes':
		// http://localhost:8897/api/articles.php?action=getArticleVotes&article_id=1&token=...
		try {
			$articleId = (int)($_GET['article_id'] ?? 0);
			$userId = !empty($_SESSION['_user']['logged_in']) ? (int)($_SESSION['_user']['user_id'] ?? 0) : null;
			echo json_encode(['success' => true, 'data' => $service->getArticleVotes($articleId, $userId)]);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal memuat vote: ' . $e->getMessage()]);
		}
		break;

	case 'voteArticle':
		// http://localhost:8897/api/articles.php?action=voteArticle&article_id=1&vote=benar&token=...
		// VOTING WAJIB SESI LOGIN (divalidasi di sini, bukan hanya di UI)
		if (empty($_SESSION['_user']['logged_in']) || empty($_SESSION['_user']['user_id'])) {
			http_response_code(401);
			echo json_encode(['error' => 'Vote hanya untuk pengguna yang login', 'need_login' => true]);
			break;
		}
		try {
			$articleId = (int)($_GET['article_id'] ?? 0);
			$vote = $_GET['vote'] ?? '';
			$userId = (int)$_SESSION['_user']['user_id'];
			if ($articleId <= 0) {
				echo json_encode(['success' => false, 'error' => 'article_id tidak valid']);
				break;
			}
			$ok = $service->voteArticle($articleId, $userId, $vote);
			if (!$ok) {
				echo json_encode(['success' => false, 'error' => 'Vote tidak valid (benar/meragukan/salah_total)']);
				break;
			}
			echo json_encode(['success' => true, 'data' => $service->getArticleVotes($articleId, $userId)]);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal menyimpan vote: ' . $e->getMessage()]);
		}
		break;

	case 'getGrowthTrend':
		// GET: http://localhost:8897/api/articles.php?action=getGrowthTrend&days=30&token=...
		// Grafik pertumbuhan per hari: artikel baru, komentar, komentator unik, internal link baru
		try {
			$days = (int)($_GET['days'] ?? 30);
			echo json_encode([
				'success' => true,
				'days' => max(1, min(365, $days)),
				'data' => $service->getGrowthTrend($days)
			]);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal memuat grafik pertumbuhan: ' . $e->getMessage()]);
		}
		break;

	case 'getGrowthStats':
		// http://localhost:8897/api/articles.php?action=getGrowthStats&token=...
		// SEMUA panel statistik perkembangan dalam 1 panggilan (hemat beban request DB)
		try {
			// Agregasi penulis: owners.db (relasi) + users.db (nama) + artikel (views/komentar/vote)
			$owners = (new OwnerService())->getAllOwners();
			$base = [];
			foreach ($service->getArticleBaseStats() as $b) { $base[(int)$b['id']] = $b; }
			// Nama penulis dari users.db (hanya id yang dibutuhkan)
			$userIds = array_values(array_unique(array_map(function ($o) { return (int)$o['iduser']; }, $owners)));
			$names = [];
			if ($userIds) {
				$usersPdo = new PDO('sqlite:' . APP_PATH . '/storage/database/users.db');
				$in = implode(',', array_fill(0, count($userIds), '?'));
				$st = $usersPdo->prepare("SELECT id, name FROM users WHERE id IN ($in)");
				$st->execute($userIds);
				foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $u) { $names[(int)$u['id']] = $u['name']; }
			}
			$authors = [];
			foreach ($owners as $o) {
				$uid = (int)$o['iduser'];
				$aid = (int)$o['idarticle'];
				if (!isset($authors[$uid])) {
					$authors[$uid] = ['iduser' => $uid, 'name' => $names[$uid] ?? ('User #' . $uid),
						'articles' => 0, 'comments' => 0, 'views' => 0,
						'benar' => 0, 'meragukan' => 0, 'salah_total' => 0];
				}
				$authors[$uid]['articles']++;
				if (isset($base[$aid])) {
					$authors[$uid]['comments'] += (int)$base[$aid]['comment_count'];
					$authors[$uid]['views'] += (int)$base[$aid]['views'];
					$authors[$uid]['benar'] += (int)$base[$aid]['vote_benar'];
					$authors[$uid]['meragukan'] += (int)$base[$aid]['vote_meragukan'];
					$authors[$uid]['salah_total'] += (int)$base[$aid]['vote_salah_total'];
				}
			}
			usort($authors, function ($x, $y) { return $y['articles'] <=> $x['articles']; });

			echo json_encode([
				'success' => true,
				'fastest_commented' => $service->getFastestCommented(10),
				'needs_promotion' => $service->getNeedsPromotion(10),
				'top_actions' => $service->getTopActionArticles(10),
				'vote_ranking' => $service->getVoteSummary(200),
				'authors' => $authors,
				'active_commenters' => $service->getActiveCommenters(10),
				'top_referenced' => $service->getTopReferenced(10)
			]);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal memuat statistik: ' . $e->getMessage()]);
		}
		break;

	case 'resolveArticleLinks':
		// GET: http://localhost:8897/api/articles.php?action=resolveArticleLinks&slugs=slug-a,slug-b&token=...
		// Resolusi URL /artikel/<slug> yang dipaste di komentar -> judul + thumbnail (opsi render link card)
		$rawSlugs = $_GET['slugs'] ?? '';
		$slugs = is_array($rawSlugs) ? $rawSlugs : explode(',', (string)$rawSlugs);
		try {
			echo json_encode(['success' => true, 'links' => $service->getArticleLinksBySlugs($slugs)]);
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => 'Gagal resolusi link: ' . $e->getMessage()]);
		}
		break;

	default:
		echo json_encode(['error' => 'Action tidak dikenali']);
		break;
}