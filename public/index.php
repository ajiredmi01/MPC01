<?php
// public/index.php
define('APP_PATH', dirname(__DIR__));
require_once APP_PATH . '/config/config.php';

$link = ''; // atau nilai default yang sesuai
$_SESSION['debug_link'] = $link;

$request = $_GET['url'] ?? 'login';
// public/index.php (sementara) 
try {
	switch ($request) {
		case 'login':
			require_once APP_PATH . '/app/controllers/LoginController.php';
			$controller = new LoginController();

			if ($_SERVER['REQUEST_METHOD'] === 'POST') {
				$_SESSION['post_login'] = $_POST; // Simpan semua POST
				$controller->request();
			} else {
				$controller->index();
			}
			break;

		case 'login/verify':
			require_once APP_PATH . '/app/controllers/LoginController.php';
			$controller = new LoginController();
			$controller->verify();
			break;

		case 'logout':
			require_once APP_PATH . '/app/controllers/LoginController.php';
			$controller = new LoginController();
			$controller->logout();
			break;

		case 'dashboard':
			require_once APP_PATH . '/app/controllers/DashboardController.php';
			$controller = new DashboardController();
			$controller->index();
			break;

		case 'users':
			require_once APP_PATH . '/app/controllers/UserController.php';
			$controller = new UserController();
			$controller->index();
			break;

		case 'articles':
			require_once APP_PATH . '/app/controllers/ArticleController.php';
			$controller = new ArticleController();
			$controller->index();
			break;

		case 'profile':
		    require_once APP_PATH . '/app/controllers/ProfileController.php';
		    $controller = new ProfileController();
		    $controller->index();
		    break;

		case 'preferensi':
		    require_once APP_PATH . '/app/controllers/PreferenceController.php';
		    $controller = new PreferenceController();
		    $controller->index();
		    break;

// ---- API ROUTES (dengan token auth) -------------------------------------------------------
		case 'apitoken':
			// Route: /apitoken/?action=...&token=...
			require_once APP_PATH . '/public/api/users.php';
			break;

		case 'articletoken':
			// Route: /articletoken/?action=...&token=...
			require_once APP_PATH . '/public/api/articles.php';
			break;

// ---- ATAS ADMIN -------------------------------------------------------
// ---- BAWAH PUBLIC -----------------------------------------------------

		case 'artikel':
		case 'artikel/search':
		    require_once APP_PATH . '/app/controllers/PublicArticleController.php';
		    $controller = new PublicArticleController();
			if (isset($_GET['search'])) {
		        $controller->search();
		    } else {
		        $controller->index();
		    }
		    break;

		case 'artikel/view':
		    // Contoh URL untuk melihat artikel detail:
		    // http://192.168.0.100:8897/artikel/linux-security-modules-lsm
		    // Akan diarahkan ke controller PublicArticleController->view()
		    require_once APP_PATH . '/app/controllers/PublicArticleController.php';
		    $controller = new PublicArticleController();
		    $controller->view();
		    break;

// ---- TOOLS/DEBUG (akses via web, dengan pengaman login di masing-masing file) ----
		// URL panjang : /tools/debug/debug_db.php  -> tools/debug/debug_db.php
		// URL pendek  : /tools/debug_db.php        -> tools/debug/debug_db.php
		// Hanya folder tools/debug/ yang dilayani (semua file-nya sudah ada pengaman login).
		// File lain di root tools/ TIDAK dilayani via web.
		$debugFile = null;
		if (preg_match('#^tools/debug/([a-z0-9_-]+)\.php$#', $request, $m)) {
			if (is_file(APP_PATH . '/tools/debug/' . $m[1] . '.php')) {
				$debugFile = APP_PATH . '/tools/debug/' . $m[1] . '.php';
			}
		} elseif (preg_match('#^tools/([a-z0-9_-]+)\.php$#', $request, $m)) {
			if (is_file(APP_PATH . '/tools/debug/' . $m[1] . '.php')) {
				$debugFile = APP_PATH . '/tools/debug/' . $m[1] . '.php';
			}
		}
		if ($debugFile !== null) {
			require $debugFile; // pengaman login (ROLE_DETAIL_USER) ada di dalam file-nya
			break;
		}

// ---- ATAS PUBLIC -----------------------------------------------------

		default:
			http_response_code(404);
			// DIAGNOSTIK 404: tampilkan info untuk mempermudah pelacakan
			// (url yang diterima front controller, APP_PATH, dan ketersediaan file debug)
			$__url = htmlspecialchars($request, ENT_QUOTES, 'UTF-8');
			$__app = htmlspecialchars(APP_PATH, ENT_QUOTES, 'UTF-8');
			$__dbg = APP_PATH . '/tools/debug/' . basename($request);
			$__dbgStatus = is_file($__dbg) ? 'ADA' : 'tidak ada';
			echo "<div style=\"font-family:monospace;padding:2rem;line-height:1.7\">"
				. "Request tidak sah.<h1>404</h1>"
				. "<hr>"
				. "<b>url diterima</b> : <code>{$__url}</code><br>"
				. "<b>APP_PATH</b> : <code>{$__app}</code><br>"
				. "<b>file tools/debug/</b> : <code>{$__dbgStatus}</code><br>"
				. "<hr><small>Jika url diterima kosong / bukan tools/debug_db.php, berarti rewrite belum mengirim url dengan benar. "
				. "Jika pesan ini tampil tanpa baris diagnostik, berarti kode lokal belum ter-update (jalankan: git pull origin main).</small>"
				. "</div>";
			break;
	}
} catch (Throwable $e) {
	http_response_code(500);
	echo "<pre>ERROR 500\nFile: " . $e->getFile() . "\nLine: " . $e->getLine() . "\nMessage: " . $e->getMessage() . "</pre>";
}


// var_dump($_SESSION['_user']);