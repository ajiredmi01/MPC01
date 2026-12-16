<?php
// public/api/users.php
error_reporting(E_ALL);
ini_set('display_errors', '0');  // Don't display errors to browser
ini_set('log_errors', '1');      // Log errors to file instead

ob_start();  // Start output buffering to catch any accidental output

// Output JSON immediately to verify API is accessible
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Access-Control-Allow-Origin: *');

define('APP_PATH', 'D:/_titip_pa_kaji/UwAmp/www/MPC1');

try {
	require_once APP_PATH .'/config/config.php';
	ob_clean();  // Clear any output from requires before setting headers
	require_once APP_PATH .'/includes/UserData.php';  // generateProfile()
	require_once APP_PATH .'/app/services/UserService.php';
} catch (Exception $e) {
	ob_clean();
	http_response_code(500);
	echo json_encode(['error' => 'Failed to load dependencies: ' . $e->getMessage()]);
	error_log("Load Error: " . $e->getMessage());
	exit;
}

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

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

// === Ambil parameter ===
$token   = $_GET['token'] ?? '';
$action  = $_GET['action'] ?? '';
$ngen    = max(10, (int)($_GET['ngen'] ?? 0));
$limit   = max(1, (int)($_GET['limit'] ?? 10));
$offset  = max(0, (int)($_GET['offset'] ?? 0));
$search  = trim($_GET['search'] ?? '');

// === Edit: ambil dari POST ===
$id = 0;
$name = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit') {
	$id = (int)($_POST['id'] ?? 0);
	$name = trim($_POST['name'] ?? '');
	$description = trim($_POST['description'] ?? '');
} else {
	$id = (int)($_GET['id'] ?? 0);
}

// === Autentikasi ===
if (empty($token)) {
	http_response_code(401);
	echo json_encode(['error' => 'Missing API token']);
	error_log("API accessed without token");
	exit;
}


$allowedActions = ['getAll', 'detail', 'edit', 'generate', 'delete', 'reset', 'create', 'getUsers', 'getArticlesByUser', 'trackOnline', 'getOnlineCount', 'updateRole', 'generatorAllowlistGet', 'generatorAllowlistSave'];

if (!in_array($action, $allowedActions)) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid action']);
	exit;
}

// === Koneksi DB ===
try {
	$dbPath = realpath(APP_PATH . '/storage/database/users.db');
	if (!$dbPath) {
		// File doesn't exist yet, create the path
		$dbPath = APP_PATH . '/storage/database/users.db';
	}
	$createDb = !file_exists($dbPath);

	$pdo = new PDO("sqlite:" . $dbPath);
	$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

	$service = new UserService($pdo);

	// Inisialisasi DB jika belum ada
	if ($createDb) {
		$service->initializeDatabase();
	}

	// === VALIDATE API TOKEN ===
	// Check if session has user data and token matches
	if (!isset($_SESSION['_user']) || empty($_SESSION['_user'])) {
		// Session not available - deny access
		http_response_code(401);
		echo json_encode(['error' => 'Invalid or expired session']);
		error_log("API token validation failed - no session data for token: " . substr($token, 0, 10) . "...");
		exit;
	}

	// Verify token matches the session token
	$sessionToken = $_SESSION['_user']['token_api'] ?? '';
	if (empty($sessionToken) || $token !== $sessionToken) {
		http_response_code(401);
		echo json_encode(['error' => 'Invalid API token']);
		error_log("API token mismatch - expected session token");
		exit;
	}

	// Ensure user has roles defined
	if (!isset($_SESSION['_user']['roles'])) {
		http_response_code(403);
		echo json_encode(['error' => 'User has no permissions']);
		exit;
	}

	// ------------------------------------------------------------------------------
	// === TRACK USER ONLINE (SETELAH CEK TOKEN) ===
	$sessionId = session_id();
	$userId = $_SESSION['_user']['user_id'] ?? 0;
	$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

	if ($userId > 0) {
		$service->trackOnline($sessionId, $userId, $ip);
	}

	// HAPUS YANG LAMA (> 15 menit)
	$service->cleanupOldSessions();

	// ------------------------------------------------------------------------------

	// var_dump($action); die;
	// === Routing Aksi ===
	switch ($action) {
		case 'getAll':

			// --------------------------------------------
			if (!hasPermission(ROLE_DETAIL_USER)) {
				echo json_encode(['error' => "Melihat User tidak diijinkan"]);
				exit;
			}
			// --------------------------------------------

			$result = $service->getAll($limit, $offset, $search);
			echo json_encode($result);
			break;

		case 'detail':

			// --------------------------------------------
			if (!hasPermission(ROLE_DETAIL_USER)) {
				echo json_encode(['error' => "Melihat User tidak diijinkan"]);
				exit;
			}
			// --------------------------------------------

			$user = $service->getById($id);
			if ($user) {
				echo json_encode($user);
			} else {
				http_response_code(404);
				$message = 'User not found...' . $id .' | '. $user;
				logError($message);
				echo json_encode(['error' => $message]);
			}
			break;

		case 'create':

			// --------------------------------------------
			if (!hasPermission(ROLE_CREATE_USER)) {
				echo json_encode(['error' => true, 'message' => "Melihat User tidak diijinkan"]);
				exit;
			}
			// --------------------------------------------

			if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
				echo json_encode(['error' => 'Method not allowed']);
				exit;
			}

			$name = trim($_POST['name'] ?? '');
			$description = trim($_POST['description'] ?? '');
			$email = trim($_POST['email'] ?? '');

			$result = $service->create($name, $description, $email);
			echo json_encode($result);
			break;

		case 'edit':

			// --------------------------------------------
			if (!hasPermission(ROLE_EDIT_USER)) {
				echo json_encode(['error' => "Edit User tidak diijinkan"]);
				exit;
			}
			// --------------------------------------------

			if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
				echo json_encode(['error' => 'Method not allowed']);
				exit;
			}

			$id = $_POST['id'] ?? null;
			$name = trim($_POST['name'] ?? '');
			$description = trim($_POST['description'] ?? '');
			$email = trim($_POST['email'] ?? '');

		    $rolesArray = $_POST['roles'] ?? [];
		    $rolesBitmask = 0;
		    foreach ($rolesArray as $role) {
		        $rolesBitmask |= (int)$role;
		    }

			$result = $service->updateUser((int)$id, $name, $description, $email, $rolesBitmask);
			echo json_encode($result);
			break;

		case 'generate':
			$result = $service->generateRandom($ngen);
			echo json_encode($result);
			break;

		case 'delete':

			// --------------------------------------------
			if (!hasPermission(ROLE_DELETE_USER)) {
				echo json_encode(['error' => true, 'message' => "Melihat User tidak diijinkan"]);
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

			// CEK APAKAH USER PUNYA ARTIKEL
			$ownersDb = APP_PATH . '/storage/database/owners.db';
			if (file_exists($ownersDb)) {
				$pdoOwners = new PDO("sqlite:$ownersDb");
				$pdoOwners->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

				$count = $service->getUserArticleCount($pdoOwners, $id);

				if ($count > 0) {
					echo json_encode([
						'error' => 'User tidak bisa dihapus karena memiliki ' . $count . ' artikel.'
					]);
					break;
				}
			}

			// JIKA TIDAK ADA ARTIKEL → LANJUT HAPUS
			$deleted = $service->deleteById($id);
			echo json_encode(
				$deleted 
					? ['success' => true, 'message' => 'User dihapus'] 
					: ['error' => 'Gagal hapus user']
			);
			break;

		case 'reset':
			if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
				echo json_encode(['error' => 'Method not allowed']);
				break;
			}
			$ngen = max(1, min(100, (int)($_GET['ngen'] ?? 10)));
			$service->resetDatabase($ngen);
			echo json_encode(['success' => true, 'message' => "Database direset & diisi $ngen user"]);
			break;
 
		case 'getUsers':
			$limit = (int)($_GET['limit'] ?? 100);
			$users = $service->getAll($limit, 0, '');
			echo json_encode($users['data'] ?? []);
			break;

		case 'getArticlesByUser':
			$iduser = (int)($_GET['iduser'] ?? 0);
			if ($iduser <= 0) {
				echo json_encode(['error' => 'ID user tidak valid']);
				break;
			}

			// Buka owners.db
			$ownersDb = APP_PATH . '/storage/database/owners.db';
			if (!file_exists($ownersDb)) {
				echo json_encode(['data' => []]);
				break;
			}
			$pdoOwners = new PDO("sqlite:$ownersDb");
			$pdoOwners->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

			// Buka articles.db
			$articlesDb = APP_PATH . '/storage/database/articles.db';
			$pdoArticles = new PDO("sqlite:$articlesDb");
			$pdoArticles->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

			$result = $service->getArticlesByUser($iduser, $pdoOwners, $pdoArticles);
			echo json_encode($result);
			break;

		case 'trackOnline':
			break;

		case 'getOnlineCount':
			$count = $service->getOnlineCount();
			echo json_encode(['online' => $count]);
			break;

		case 'updateRole':
			if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
				echo json_encode(['error' => 'Method not allowed']);
				break;
			}
			$id = (int)($_POST['id'] ?? 0);
			$role = (int)($_POST['roles'] ?? 1);

			if ($id <= 0) {
				echo json_encode(['error' => 'ID tidak valid']);
				break;
			}

			// Cegah user mengubah role dirinya sendiri jadi lebih rendah (opsional)
			if ($id == $_SESSION['_user']['user_id'] && $role < 127) {
				echo json_encode(['error' => 'Tidak boleh menurunkan role sendiri']);
				break;
			}

			$result = $service->updateRole($id, $role);
			echo json_encode($result);
			break;
 
		case 'generatorAllowlistGet':
			// GET: users.php?action=generatorAllowlistGet&token=...
			// Daftar akun yang boleh memakai generator komentar (DEV ONLY).
			// Hanya akun yang ADA di allowlist yang boleh melihat/mengubah.
			$genSelf = strtolower(trim((string)($_SESSION['_user']['user_email'] ?? '')));
			if ($genSelf === '' || !in_array($genSelf, generatorAllowlistRead(), true)) {
				http_response_code(403);
				echo json_encode(['error' => 'Hanya akun yang terdaftar di allowlist generator.']);
				break;
			}
			echo json_encode(['success' => true, 'emails' => generatorAllowlistRead()]);
			break;

		case 'generatorAllowlistSave':
			// POST: users.php?action=generatorAllowlistSave&token=...  body: emails[] / JSON
			if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
				echo json_encode(['error' => 'Method not allowed']);
				break;
			}
			$genSelf = strtolower(trim((string)($_SESSION['_user']['user_email'] ?? '')));
			if ($genSelf === '' || !in_array($genSelf, generatorAllowlistRead(), true)) {
				http_response_code(403);
				echo json_encode(['error' => 'Hanya akun yang terdaftar di allowlist generator.']);
				break;
			}
			$rawEmails = $_POST['emails'] ?? [];
			if (is_string($rawEmails)) {
				$decoded = json_decode($rawEmails, true);
				$rawEmails = is_array($decoded) ? $decoded : [$rawEmails];
			}
			$clean = [];
			foreach ((array)$rawEmails as $em) {
				$em = strtolower(trim((string)$em));
				if ($em === '' || !filter_var($em, FILTER_VALIDATE_EMAIL)) continue;
				if (!in_array($em, $clean, true)) $clean[] = $em;
			}
			if (!$clean) {
				echo json_encode(['error' => 'Minimal satu email valid diperlukan (agar tidak terkunci dari generator).']);
				break;
			}
			if (count($clean) > 50) $clean = array_slice($clean, 0, 50);
			if (!in_array($genSelf, $clean, true)) {
				echo json_encode(['error' => 'Email Anda sendiri (' . $genSelf . ') harus tetap ada di daftar.']);
				break;
			}
			if (!generatorAllowlistWrite($clean)) {
				http_response_code(500);
				echo json_encode(['error' => 'Gagal menulis file allowlist. Periksa izin tulis folder config/.']);
				break;
			}
			echo json_encode(['success' => true, 'emails' => $clean]);
			break;

		default:
			http_response_code(400);
			$message = 'Invalid action';
			logError($message);
			echo json_encode(['error' => $message]);
			break;
	}

} catch (PDOException $e) {
	http_response_code(500);
	echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
	error_log("DB Error: " . $e->getMessage());
}

logApi($token, $action, $_SERVER['REMOTE_ADDR']);

// ============================================================================
// GENERATOR KOMENTAR (DEV ONLY): baca/tulis allowlist
// File: config/comment_generator_allowlist.php (return array email)
// ============================================================================

function generatorAllowlistRead(): array {
	$list = @include APP_PATH . '/config/comment_generator_allowlist.php';
	if (!is_array($list) || !$list) {
		// Fallback aman bila file hilang/tidak valid (sama dengan article_view.php)
		$list = ['admin@mpc1.local'];
	}
	return array_values(array_map(function ($e) { return strtolower(trim((string)$e)); }, $list));
}

function generatorAllowlistWrite(array $emails): bool {
	$path = APP_PATH . '/config/comment_generator_allowlist.php';
	$export = var_export(array_values($emails), true);
	$content = "<?php\n"
		. "// config/comment_generator_allowlist.php\n"
		. "// ALLOWLIST GENERATOR KOMENTAR (FITUR KHUSUS DEVELOPMENT)\n"
		. "// Dikelola dari halaman Preferensi (action generatorAllowlistGet/Save).\n"
		. "// Satu email per baris, huruf kecil.\n"
		. "// Fallback bila file hilang/tidak valid: admin@mpc1.local\n"
		. "\n"
		. "return " . $export . ";\n";
	return file_put_contents($path, $content, LOCK_EX) !== false;
}
