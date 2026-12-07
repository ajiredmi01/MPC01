<?php
// app/controllers/PublicArticleController.php
class PublicArticleController {
	private $service;
	private $db;

	public $articles;
	public $total;
	public $page;
	public $query;
	public $is_search;
	public $article;
	public $slug;
	public $breadcrumb;

	public function __construct() {
		$dbPath = APP_PATH . '/storage/database/articles.db';
		$this->db = new PDO("sqlite:$dbPath");
		$this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		require_once APP_PATH . '/app/services/ArticleService.php';
		$this->service = new ArticleService($this->db);
	}

	private function rateLimitPublic() {
		rateLimitFile($_SERVER['REMOTE_ADDR'], 250, 300); // 50 req / 5 menit
	}

	public function index() {
		$this->rateLimitPublic();
		$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
		$limit = 10;
		$offset = ($page - 1) * $limit;
		$result = $this->service->getAll($limit, $offset, '');
		$articles = $result['data'] ?? [];
		$total = $result['total'] ?? 0;

		// PASS DATA KE VIEW
		$this->articles = $articles;
		$this->total = $total;
		$this->page = $page;
		$this->query = ''; // kosong = daftar biasa
		$this->is_search = false;

		require_once APP_PATH . '/app/views/public/articles_list.php';
	}

	public function search() {
	    $this->rateLimitPublic();

	    $query = trim($_GET['search'] ?? '');
	    if (!$query) {
	        http_response_code(400);
	        echo "Query pencarian kosong";
	        return;
	    }

	    // FIX: GUNAKAN QUERY ASLI UNTUK PENCARIAN
	    $originalQuery = unslugify($query);

	    // TAPI UNTUK URL BERSIH → TETAP PAKAI SLUG (hanya untuk routing)
	    $slug = slugify($query);
	    $cleanUrl = BASE_URL . 'artikel/search/' . $slug;
	    $page = max(1, (int)($_GET['page'] ?? 1));
	    if ($page > 1) {
	        $cleanUrl .= "?page=$page";
	    }

	    // HANYA REDIRECT JIKA DATANG DARI ?search=
	    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
	    $isFromQueryString = strpos($requestUri, '?search=') !== false;

	    if ($isFromQueryString) {
	        header("Location: $cleanUrl", true, 301);
	        exit;
	    }

	    // SUDAH DI URL BERSIH → LANJUTKAN
	    $limit = 10;
	    $offset = ($page - 1) * $limit;

	    // GUNAKAN QUERY ASLI (BUKAN SLUG!) UNTUK PENCARIAN
	    $result = $this->service->search($originalQuery, $limit, $offset);

	    $this->articles = $result['data'] ?? [];
	    $this->total = $result['total'] ?? 0;
	    $this->page = $page;
	    $this->query = $originalQuery; // ← PAKAI ASLI!
	    $this->is_search = true;

	    require_once APP_PATH . '/app/views/public/articles_list.php';
	}

	public function view() {
		// Contoh URL artikel detail:
		// http://192.168.0.100:8897/artikel/linux-security-modules-lsm
		// http://192.168.0.100:8897/artikel/mandatory-access-control-mac
		$this->rateLimitPublic();
	   
		$slug = $_GET['slug'] ?? '';
		if (!$slug) {
			http_response_code(404);
			echo __LINE__ . ": Artikel tidak ditemukan";
			return;
		}
	   
		$article = $this->service->getBySlug($slug);
		if (!$article) {
			http_response_code(404);
			echo __LINE__ . ": Artikel tidak ditemukan";
			return;
		}

		$this->service->incrementViews($article['id']);
		$article['content'] = $this->renderWikiLinks($article['content'], $article['id']);

		// DETEKSI REFERER UNTUK BREADCRUMB
		$referer = $_SERVER['HTTP_REFERER'] ?? '';
		$breadcrumb = [];

		// 1. Selalu tambah "Artikel"
		$breadcrumb[] = [
			'text' => 'Artikel',
			'url'  => BASE_URL . 'artikel'
		];

		// 2. Cek apakah dari search
		if (strpos($referer, '/search/') !== false) {
			preg_match('#/search/([^/?]+)#', $referer, $matches);
			$searchTerm = urldecode($matches[1] ?? '');
			if ($searchTerm) {
				$breadcrumb[] = [
					'text' => 'Search: ' . htmlspecialchars($searchTerm),
					'url'  => BASE_URL . 'artikel/search/' . slugify($searchTerm)
				];
			}
		}

		// 3. Tambah judul artikel (tanpa link)
		$breadcrumb[] = [
			'text' => $article['title'],
			'url'  => null
		];

		// PASS KE VIEW
		$this->article = $article;
		$this->slug = $slug;
		$this->breadcrumb = $breadcrumb;
		$this->is_search = false;
		$this->query = '';

		require_once APP_PATH . '/app/views/public/article_view.php';
	}

	public function renderWikiLinks($content, $currentArticleId = null) {
		if (!$content) return $content;

		$base = rtrim(BASE_URL, '/') . '/artikel/';
		$searchBase = $base . 'search/';
		$excludeId = $currentArticleId; // ID artikel yang sedang dilihat (untuk dikecualikan)

		// 0. [artikel-terkait:text:query1|query2|...] → daftar artikel terkait
		// Contoh: [artikel-terkait:text:Model-Based Systems Engineering|MBSE]
		// Akan mencari artikel yang title/content mengandung "Model-Based Systems Engineering" ATAU "MBSE"
		$content = preg_replace_callback('/\[artikel-terkait:text:([^\]]+)\]/', function($m) use ($base, $excludeId) {
			$rawQuery = trim($m[1]);
			if (empty($rawQuery)) return '';

			// Split multiple search terms by |
			$terms = array_map('trim', explode('|', $rawQuery));
			$terms = array_filter($terms); // hapus yang kosong
			
			if (empty($terms)) return '';

			// Kumpulkan hasil dari semua terms (tanpa duplikat)
			$allArticles = [];
			$seenIds = [];
			
			// Tambahkan excludeId ke seenIds agar tidak muncul
			if ($excludeId) {
				$seenIds[$excludeId] = true;
			}
			
			foreach ($terms as $term) {
				$result = $this->service->search($term, 10, 0);
				$articles = $result['data'] ?? [];
				
				foreach ($articles as $art) {
					if (!isset($seenIds[$art['id']])) {
						$seenIds[$art['id']] = true;
						$allArticles[] = $art;
					}
				}
			}

			if (empty($allArticles)) return '';

			// Build list artikel terkait dalam format Markdown
			$list = "**ARTIKEL TERKAIT**\n\n";
			foreach ($allArticles as $art) {
				$url = $base . $art['slug'];
				$list .= "- [" . htmlspecialchars($art['title']) . "](" . $url . ")\n";
			}

			return $list;
		}, $content);

		// 1. [[*Title]] → link artikel by title (HANYA PUBLISHED untuk public)
		$content = preg_replace_callback('/\[\[\*([^\]]+)\]\]/', function($m) use ($base) {
			$title = trim($m[1]);
			$article = $this->service->getByTitle($title, true); // true = hanya published
			if ($article && !empty($article['slug'])) {
				$url = $base . $article['slug'];
				return '[' . htmlspecialchars($title) . '](' . $url . ')';
			}
			return '***' . htmlspecialchars($title) . '***';
		}, $content);

		// 2. [[Nama::token-xxxxx]] → link artikel by token (strip token for public display)
		// Token format: alphanumeric + dash (e.g., ngieeaeiou-efad4)
		$content = preg_replace_callback('/\[\[([^\]:]+)::([a-z0-9-]+)\]\]/', function($m) use ($base) {
			$display = trim($m[1]);
			$token = trim($m[2]);
			
			// Lookup artikel by token
			$stmt = $this->db->prepare("SELECT id, slug FROM articles WHERE token = ? LIMIT 1");
			$stmt->execute([$token]);
			$article = $stmt->fetch(PDO::FETCH_ASSOC);
			
			if ($article && !empty($article['slug'])) {
				$url = $base . $article['slug'];
				return '[' . htmlspecialchars($display) . '](' . $url . ')';
			}
			// Jika token tidak ditemukan, tampilkan display text tanpa link
			return htmlspecialchars($display);
		}, $content);

		// 3. [[framework]] → link pencarian
		$content = preg_replace_callback('/\[\[([^\*\]:][^\]]+)\]\]/', function($m) use ($searchBase) {
			$term = trim($m[1]);
			$slug = slugify($term); // dari helpers.php
			$url = $searchBase . $slug;
			return '[' . htmlspecialchars($term) . '](' . $url . ')';
		}, $content);

		return $content;
	}


}