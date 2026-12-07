<?php
// app/helpers.php



// === ROLES BITMASK ===
// === ROLES BITMASK (TAMBAHKAN INI DI ATAS SEMUA FUNGSI) ===
define('ROLE_BACA_ARTIKEL',       1);     // 2^0
define('ROLE_EDIT_ARTIKEL',       2);     // 2^1
define('ROLE_PUBLISH_ARTIKEL',    4);
define('ROLE_TAMBAH_ARTIKEL',     8);
define('ROLE_HAPUS_ARTIKEL',      16);
define('ROLE_DETAIL_USER',        32);    // <-- INI YANG DIPAKAI UNTUK VIEW DETAIL
define('ROLE_EDIT_USER',          64);
define('ROLE_AKTIFKAN_USER',      128);
define('ROLE_TAMBAH_USER',        256);
define('ROLE_HAPUS_USER',         512);
define('ROLE_ATUR_ROLE',          1024);
define('ROLE_SEMUA',              2047);  // semua role aktif



if (!function_exists('validateEmailRegex')) {
	/**
	 * Validasi email mirip FILTER_VALIDATE_EMAIL (tanpa PHP filter)
	 * @param string $email
	 * @return bool
	 */
	function validateEmailRegex($email) {
		$regex = '/^(?!\.)(?!.*\.$)(?!.*?\.\.)[a-zA-Z0-9.!#$%&\'*+\/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)*\.[a-zA-Z]{2,}$/';
		return preg_match($regex, trim($email)) === 1;
	}
}

if (!function_exists('e')) {
	/**
	 * Escape HTML (shortcut)
	 */
	function e($string) {
		return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
	}
}

function parseCustomMarkdown($text) {
	// [[Wikipedia::234]]
	return preg_replace_callback(
		'/\[\[Wikipedia::(\d+)\]\]/',
		function ($matches) {
			$id = (int)$matches[1];
			$article = getArticleById($id); // Fungsi Anda (misal dari DB)

			if ($article) {
				$title = htmlspecialchars($article['title'] ?? 'Artikel');
				$content = htmlspecialchars($article['content'] ?? '');
				return "<a href='#' class='wiki-link' data-id='$id' data-title='$title' data-content='$content'>Wikipedia::$id</a>";
			} else {
				return "<a href='#' class='wiki-link create' data-id='$id'>Wikipedia::$id</a>";
			}
		},
		$text
	);
}

function logError($message) {
	error_log(date('[Y-m-d H:i:s] ') . $message . PHP_EOL, 3, APP_PATH . '/logs/api.log');
}

function logApi($token, $action, $ip) {
	$log = [
		'time' => date('Y-m-d H:i:s'),
		'ip' => $ip,
		'token' => substr($token, 0, 8) . '...',
		'action' => $action,
		'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
	];
	error_log(json_encode($log) . PHP_EOL, 3, APP_PATH . '/logs/api_access.log');
}


/**
 * Ambil parameter GET dengan sanitasi aman
 *
 * @param string $key     Nama parameter (misal: 'title', 'id')
 * @param int    $max_len Panjang maksimum (default: 255)
 * @return string         Nilai yang sudah dibersihkan, atau string kosong
 */
function safe_get_param($key, $max_len = 255) {
	return filter_input(INPUT_GET, $key, FILTER_CALLBACK, array(
		'options' => function($v) use ($max_len) {
			if (!is_string($v)) {
				return '';
			}
			$v = trim($v);
			// Blokir null byte (\0) → cegah path traversal
			if (strpos($v, "\0") !== false) {
				return '';
			}
			// Batasi panjang
			return strlen($v) <= $max_len ? $v : substr($v, 0, $max_len);
		}
	)) ?: '';
}

if (!function_exists('slugify')) {
	/**
	 * Slugify teks (global function)
	 */
	function slugify($text) {
		$text = preg_replace('~[^\pL\d]+~u', '-', $text);
		$text = iconv('UTF-8', 'ASCII//TRANSLIT', $text);
		$text = strtolower(trim($text, '-'));
		$text = preg_replace('~[^-\w]+~', '', $text);
		return $text ?: 'artikel';
	}
}

if (!function_exists('unslugify')) {
	/**
	 * Ubah slug kembali ke query asli (untuk pencarian)
	 * dari-nol → dari Nol
	 */
	function unslugify($slug) {
		$text = str_replace('-', ' ', $slug);
		return ucwords($text); // dari nol → Dari Nol
	}
}

if (!function_exists('cleanMarkdown')) {
	// FUNGSI: HILANGKAN MARKDOWN → TINGGAL TEKS BERSIH
	function cleanMarkdown($text) {
		// 1. Hapus heading (#, ##, ###)
		$text = preg_replace('/^#{1,6}\s*/m', '', $text);

		// 2. Hapus bold & italic (*, _)
		$text = preg_replace('/(\*\*|__)(.*?)\1/', '$2', $text); // **bold**
		$text = preg_replace('/(\*|_)(.*?)\1/', '$2', $text);   // *italic*

		// 3. Hapus link [text](url)
		$text = preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', $text);

		// 4. Hapus inline code `
		$text = preg_replace('/`([^`]+)`/', '$1', $text);

		// 5. Hapus code block ```
		$text = preg_replace('/```[\s\S]*?```/', '', $text);

		// 6. Hapus list (-, *, +) dan numbering
		$text = preg_replace('/^\s*[-*+]\s+/m', '', $text);
		$text = preg_replace('/^\s*\d+\.\s+/m', '', $text);

		// 7. Hapus blockquote >
		$text = preg_replace('/^\s*>\s*/m', '', $text);

		// 8. Hapus horizontal rule ---
		$text = preg_replace('/^\s*[-*_]{3,}\s*$/m', '', $text);

		// 9. Hapus ekstra spasi & baris kosong
		$text = preg_replace('/\n{3,}/', "\n\n", $text);
		$text = trim($text);

		return $text;
	}
}

/**
 * Menghilangkan konten tersembunyi antara [[hide::: dan ]]
 *
 * @param string $html Input HTML atau teks
 * @return string HTML yang telah dibersihkan dari konten tersembunyi
 */
function remove_hidden_content($html)
{
	// Pola regex:
	// - \[\[hide:::[^\]]*?\]\] 
	//   - \[\[hide:::  -> pencocokan literal pembuka
	//   - [^\]]*?      -> ambil semua karakter kecuali ']' secara lazy
	//   - \]\]         -> penutup literal
	// - 's' modifier: titik (.) juga mencocok newline
	// - 'i' modifier: case-insensitive (opsional, tapi aman)
	$pattern = '/\[\-hide\-\-\-[^\]]*?\]/is';
	
	// Gantikan seluruh blok dengan string kosong
	return preg_replace($pattern, '', $html);
}


/**
 * generateTokenName()
 * ---------------------
 * Membuat nama proyek deterministik (bagian depan) + 5 digit heksadesimal acak.
 *
 * Contoh output:
 *   syatekbadi-a3f9c
 *
 * Bagian kiri: hasil deterministik dari judul.
 * Bagian kanan: 5 karakter acak berbasis mt_rand().
 */

function generateTokenName($title) {
	// --- 1. Normalisasi teks ---
	$text = strtolower(trim($title));
	$text = preg_replace('/[^a-z0-9 ]+/', '', $text);

	// --- 2. Pecah jadi kata ---
	$words = preg_split('/\s+/', $text);

	// --- 3. Kata umum (stopwords) ---
	$stopwords = array(
		'dan', 'dengan', 'yang', 'untuk', 'dari', 'pada', 'ke',
		'oleh', 'di', 'dalam', 'serta', 'atau', 'agar', 'sebagai',
		'memiliki', 'memanfaatkan', 'dapat', 'juga', 'adalah'
	);

	$keywords = array();
	foreach ($words as $w) {
		if ($w && !in_array($w, $stopwords) && strlen($w) > 3) {
			$keywords[] = $w;
		}
	}
	if (empty($keywords)) {
		$keywords = $words;
	}

	// --- 4. Bentuk dasar dari 2–3 kata pertama ---
	$base = '';
	foreach (array_slice($keywords, 0, 3) as $w) {
		$base .= substr($w, 0, 3);
	}

	// --- 5. Tambahkan hash deterministik (2 huruf) ---
	$hash = substr(md5($text), 0, 2);

	// --- 6. Gabungkan & pastikan terbaca ---
	$result = preg_replace('/[^a-z]/', '', $base . $hash);

	// --- 7. Tambah vokal jika terlalu pendek ---
	$vowels = array('a','e','i','o','u');
	while (strlen($result) < 10) {
		$result .= $vowels[strlen($result) % 5];
	}

	// --- 8. Potong jadi 10 karakter ---
	$main = substr($result, 0, 10);

	// --- 9. Tambahkan 5 digit hex acak (tidak deterministik) ---
	$randHex = GenRandHex(); //substr(sha1(uniqid(mt_rand(), true)), 0, 5); // 
	//Itu akan menambah acakannya hingga 160 bit → tabrakan hampir nol tanpa mengubah panjang output.

	// --- 10. Gabungkan jadi output akhir ---
	return $main . '-' . $randHex;
}

// --- Demo penggunaan ---
// $title = "Syarat Teknis untuk Badan dengan Website Resmi Memanfaatkan Satu Data Indonesia (SDI)";
// echo generateTokenName($title);

function GenRandHex($len = 5) {
	$randHex = substr(sha1(uniqid(time(), true)), 0, $len);
	return $randHex;
}



function processGetIdParameter_1() {
	$id = $_GET['id'];
	$output = [];
	if (strpos($id, '-') === false) {
		$output['value'] = (int)$id;
		$output['type'] = 'id';
	} else {
		$output['value'] = $id;
		$output['type'] = 'token';
	}
	return $output;
}

function processGetIdParameter() {
	// https://chatgpt.com/s/t_69158d119e3c81919cf34da71a2c7779
	// Cegah error notice jika parameter tidak ada
	if (!isset($_GET['id'])) {
		return [
			'value' => null,
			'type'  => 'none',
			'error' => 'Parameter "id" tidak ditemukan.'
		];
	}

	// Ambil nilai mentah dan lakukan sanitasi dasar
	$raw = trim($_GET['id']);
	$id  = filter_var($raw, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW | FILTER_FLAG_STRIP_HIGH);

	// Jika kosong setelah sanitasi
	if ($id === '') {
		return [
			'value' => null,
			'type'  => 'invalid',
			'error' => 'Parameter "id" kosong atau tidak valid.'
		];
	}

	$output = [];

	// 🔹 CASE 1: Hanya angka → tipe ID numerik
	if (ctype_digit($id)) {
		$intVal = (int)$id;

		// Validasi rentang (misal: 1 sampai 2^31-1)
		if ($intVal <= 0 || $intVal > 2147483647) {
			return [
				'value' => null,
				'type'  => 'invalid',
				'error' => 'Nilai ID di luar rentang yang diizinkan.'
			];
		}

		$output['value'] = $intVal;
		$output['type']  = 'id';
		return $output;
	}

	// 🔹 CASE 2: Pola token (mis. syakalombo-12af4)
	// Format valid: 10 huruf kecil, tanda "-", lalu 5 digit heksadesimal
	if (preg_match('/^[a-z]{10}-[a-f0-9]{5}$/', $id)) {
		$output['value'] = $id;
		$output['type']  = 'token';
		return $output;
	}

	// 🔹 CASE 3: Tidak cocok pola apa pun
	return [
		'value' => null,
		'type'  => 'invalid',
		'error' => 'Format parameter "id" tidak dikenal.'
	];
}

/**
 * Ambil beberapa kata dari kalimat
 *
 * @param string $kalimat Kalimat sumber
 * @param int    $jumlah Kata yang ingin diambil
 * @return string Hasil gabungan kata yang diambil
 */
function ambilBeberapaKata_1($kalimat, $jumlah = 5) {
	// Bersihkan spasi berlebih di awal/akhir
	$kalimat = trim($kalimat);

	// Pecah kalimat menjadi array kata
	$kata = explode(' ', $kalimat);

	// Ambil kata sesuai jumlah yang diminta
	$kataDiambil = array_slice($kata, 0, $jumlah);

	// Gabungkan kembali menjadi string
	return implode(' ', $kataDiambil);
}

function ambilBeberapaKata($kalimat, $jumlah = 5) {
	// Bersihkan spasi berlebih di awal/akhir
	$kalimat = trim($kalimat);

	// Pecah kalimat menjadi array kata
	$kata = explode(' ', $kalimat);

	// Ambil kata sesuai jumlah yang diminta dengan memperhatikan singkatan
	$kataDiambil = [];
	$count = 0;
	$i = 0;
	
	while ($count < $jumlah && $i < count($kata)) {
		$kataSekarang = $kata[$i];
		
		// Cek jika kata saat ini adalah singkatan dalam kurung
		if (preg_match('/^\([A-Za-z0-9]+\)$/', $kataSekarang)) {
			// Jika ini singkatan dan akan melebihi jumlah, hentikan
			if ($count >= $jumlah) {
				break;
			}
			$kataDiambil[] = $kataSekarang;
			$count++;
		}
		// Cek jika kata saat ini adalah singkatan tanpa kurung (seperti CNN)
		elseif (preg_match('/^[A-Z]{2,}$/', $kataSekarang)) {
			// Jika ini singkatan dan akan melebihi jumlah, hentikan
			if ($count >= $jumlah) {
				break;
			}
			$kataDiambil[] = $kataSekarang;
			$count++;
		}
		// Cek jika kata berikutnya kemungkinan adalah singkatan dalam kurung
		elseif ($i + 1 < count($kata) && preg_match('/^\([A-Za-z0-9]+\)$/', $kata[$i + 1])) {
			// Jika mengambil kata ini + singkatan akan melebihi jumlah, hentikan
			if ($count + 2 > $jumlah) {
				break;
			}
			$kataDiambil[] = $kataSekarang;
			$kataDiambil[] = $kata[$i + 1];
			$count += 2;
			$i++; // Lewati kata singkatan yang sudah diambil
		}
		else {
			// Kata biasa
			$kataDiambil[] = $kataSekarang;
			$count++;
		}
		
		$i++;
	}

	// Gabungkan kembali menjadi string
	return implode(' ', $kataDiambil);
}



/**
 * Menghapus semua tanda baca dari kalimat
 *
 * @param string $kalimat Kalimat sumber
 * @return string Kalimat tanpa tanda baca
 */
function hapusTandaBaca($kalimat) {
	// Bersihkan spasi berlebih di awal/akhir
	$kalimat = trim($kalimat);

	// Regex: hapus semua karakter selain huruf, angka, spasi, dan tanda - di tengah kata
	// Penjelasan:
	// (?<=\w)-(?=\w)  → hanya hapus '-' yang **tidak berada di tengah kata**
	$bersih = preg_replace_callback('/./u', function($match) {
		$char = $match[0];
		return preg_match('/[^\w\s-]/u', $char) ? '' : $char;
	}, $kalimat);

	// Hapus spasi berlebih
	$bersih = trim(preg_replace('/\s+/', ' ', $bersih));

	return $bersih;
}

/**
 * Pisahkan kalimat menjadi array kata secara komprehensif.
 *
 * - Menghapus tanda baca umum: . , ; : ! ? ( ) [ ] { } " '
 * - Mendukung UTF-8 (termasuk huruf beraksen)
 * - Mengubah banyak spasi jadi satu
 * - Menghasilkan array kata yang bersih dan rapi
 *
 * @param string $kalimat
 * @return array


* https://chatgpt.com/c/69190290-4c30-8322-a8eb-7cf7a4d078e8
 */
function pisahkanKata($kalimat)
{
	// Pastikan string UTF-8
	$kalimat = trim($kalimat);

	// 1. Ubah semua tanda baca menjadi spasi
	//    Catatan: \p{P} = punctuation (tanda baca) Unicode
	//    Dikecualikan: huruf, angka, underscore, dash dalam kata gabungan
	$bersih = preg_replace('/[^\p{L}\p{N}\-]+/u', ' ', $kalimat);

	// 2. Hilangkan dash berlebih jika berada di awal/akhir kata
	$bersih = preg_replace('/\s*-\s*/u', '-', $bersih);

	// 3. Hilangkan spasi berlebih
	$bersih = preg_replace('/\s+/u', ' ', $bersih);

	// 4. Trim akhir
	$bersih = trim($bersih);

	// 5. Pisahkan menjadi array
	if ($bersih === '') {
		return [];
	}

	return explode(' ', $bersih);
}

/*
	 pisahkan judul/kalimat menjadi 2 kata perbaris
*/

function bersihkanJudul($judul) {
	$clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $judul);
	return trim(preg_replace('/\s+/', ' ', $clean));
}

function splitWords($judul) {
	$clean = bersihkanJudul($judul);
	return explode(' ', $clean);
}

function splitPer2Kata($judul) {
	$w = splitWords($judul);
	$out = [];
	for ($i = 0; $i < count($w); $i += 2) {
		$chunk = $w[$i];
		if (isset($w[$i+1])) $chunk .= " " . $w[$i+1];
		$out[] = $chunk;
	}
	return $out;
}

/*
Pisah Per 3 Kata (Trigram)
*/
function splitPer3Kata($judul) {
	$w = splitWords($judul);
	$out = [];
	for ($i = 0; $i < count($w); $i += 3) {
		$chunk = $w[$i];
		if (isset($w[$i+1])) $chunk .= " " . $w[$i+1];
		if (isset($w[$i+2])) $chunk .= " " . $w[$i+2];
		$out[] = $chunk;
	}
	return $out;
}

/*
Pisah Per Kalimat Logis (berdasarkan stopword)
Stopword bisa Anda tambah sendiri.
*/

function splitLogis($judul, $stopwords = ['di','yang','dan',':','(',')']) {
	$w = splitWords($judul);
	$out = [];
	$tmp = [];

	foreach ($w as $word) {
		$lw = mb_strtolower($word);

		if (in_array($lw, $stopwords)) {
			if ($tmp) {
				$out[] = implode(' ', $tmp);
				$tmp = [];
			}
		} else {
			$tmp[] = $word;
		}
	}

	if ($tmp) $out[] = implode(' ', $tmp);
	return $out;
}

/*
mode :
2kata
3kata
logis
solid
*/
function splitJudul($judul, $mode = 'logis', $stopwords = ['di','yang','dan']) {

	// --- Mode Solid: Ambil teks dalam kurung sebagai 1 kata ---
	$solidTokens = [];
	if ($mode === 'solid') {

		// Tangkap semua yang berada di dalam ( ... )
		preg_match_all('/\(([^)]*)\)/u', $judul, $matches);

		foreach ($matches[1] as $i => $val) {
			// gunakan placeholder aman (hanya huruf/angka)
			$key = "SOLIDTOKEN" . $i;
			$solidTokens[$key] = trim($val);

			// ganti (DARPA) → SOLIDTOKEN0
			$judul = str_replace("(" . $val . ")", $key, $judul);
		}
	}


	// --- Pembersihan dasar ---
	$clean = preg_replace(
		'/(?<![A-Za-z0-9])[:-](?![A-Za-z0-9])|[^\p{L}\p{N}\s:\-]+/u',
		' ',
		$judul
	);

	$clean = trim(preg_replace('/\s+/', ' ', $clean));
	$words = explode(' ', $clean);

	// Setelah dibersihkan, kembalikan placeholder solid ke teks asli
	if ($mode === 'solid') {
		foreach ($words as &$w) {
			if (isset($solidTokens[$w])) {
				$w = $solidTokens[$w];  // Replace kembali jadi teks asli
			}
		}
	}

	$out = [];

	// --- Mode 2 kata ---
	if ($mode === '2kata') {
		for ($i = 0; $i < count($words); $i += 2) {
			$chunk = $words[$i];
			if (isset($words[$i+1])) $chunk .= " " . $words[$i+1];
			$out[] = $chunk;
		}
		return $out;
	}

	// --- Mode 3 kata ---
	if ($mode === '3kata') {
		for ($i = 0; $i < count($words); $i += 3) {
			$chunk = $words[$i];
			if (isset($words[$i+1])) $chunk .= " " . $words[$i+1];
			if (isset($words[$i+2])) $chunk .= " " . $words[$i+2];
			$out[] = $chunk;
		}
		return $out;
	}

	// --- Mode logis ---
	if ($mode === 'logis') {
		$tmp = [];
		foreach ($words as $w) {
			$lw = mb_strtolower($w);
			if (in_array($lw, $stopwords)) {
				if ($tmp) {
					$out[] = implode(' ', $tmp);
					$tmp = [];
				}
			} else {
				$tmp[] = $w;
			}
		}
		if ($tmp) $out[] = implode(' ', $tmp);
		return $out;
	}

	// --- Mode solid (langsung return daftar kata) ---
	if ($mode === 'solid') {
		return $words; // sudah termasuk solid tokens yang jadi 1 kata
	}

	return $words;
}


function runCdnCleanup($pdoArticles, $cdn_Dir, $counterFile) {
	if (!is_dir($cdn_Dir)) return "Folder cdn tidak ada.";
	
	// Baca counter
	$counter = (int)@file_get_contents($counterFile);
	if ($counter >= 3) return "Cleanup CDN sudah dijalankan 3x. Lewati.";

	// Ambil semua artikel
	$stmt = $pdoArticles->query("SELECT slug, content FROM articles WHERE slug IS NOT NULL AND slug != ''");
	$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

	$usedFiles = [];
	foreach ($articles as $art) {
		$slug = $art['slug'];
		$content = $art['content'];

		// Tambahkan file yang mirip slug
		$pattern = '/\b' . preg_quote($slug, '/') . '(-[0-9]+)?(\.(png|jpg|jpeg|webp|gif))\b/i';
		if (preg_match_all($pattern, $content . ' ' . $slug, $matches)) {
			foreach ($matches[0] as $file) {
				$usedFiles[strtolower($file)] = true;
			}
		}

		// Tambahkan semua gambar yang ada di konten (markdown image)
		if (preg_match_all('/!\[[^\]]*\]\(([^)]+)\)/i', $content, $imgMatches)) {
			foreach ($imgMatches[1] as $url) {
				$filename = basename(parse_url($url, PHP_URL_PATH));
				if ($filename) {
					$usedFiles[strtolower($filename)] = true;
				}
			}
		}
	}

	// Daftar semua file di cdn
	$allFiles = glob($cdn_Dir . '/*.{png,jpg,jpeg,webp,gif}', GLOB_BRACE);
	$deleted = 0;
	$log = [];

	foreach ($allFiles as $filePath) {
		$filename = strtolower(basename($filePath));
		if (!isset($usedFiles[$filename])) {
			if (@unlink($filePath)) {
				$deleted++;
				$log[] = "Hapus: $filename";
			}
		}
	}

	// Simpan counter +1
	file_put_contents($counterFile, $counter + 1);

	return "Selesai! Hapus $deleted file tidak terpakai.";
}

function run_____Clean($pdoArticles)
{
	// === JALANKAN CLEANUP DI SETIAP REQUEST (MAX 3x) ===
	$cleanupStatus = "Belum dijalankan.";
	if (is_writable(dirname(cdn_CleanupCounterFile)) || !file_exists(cdn_CleanupCounterFile)) {
		@mkdir(dirname(cdn_CleanupCounterFile), 0755, true);
		$cleanupStatus = runCdnCleanup($pdoArticles, cdn_Dir, cdn_CleanupCounterFile);
	} else {
		$cleanupStatus = "Folder temp tidak bisa ditulis.";
	}
}

// Tambahkan ke semua respons JSON
function addCleanupNotice(&$response) {
	global $cleanupStatus;
	$response['cdn_cleanup'] = $cleanupStatus;
}




// Tambahkan fungsi helper di paling atas file (setelah require)
function calculateByteSize($text) {
	return strlen($text ?? '');   // UTF-8 byte length
}



// Tambahkan ini di helpers.php
function getMonthClusterName($dateString) {
	$date = new DateTime($dateString);
	return $date->format('m-Y'); // contoh: 01-2025
}

function rowToBinary($row, $pdo) {
	// Ambil semua gambar dari content
	preg_match_all('/!\[[^\]]*\]\(([^)]+)\)/', $row['content'], $matches);
	$images = [];
	foreach ($matches[1] as $url) {
		$path = APP_PATH . '/public' . parse_url($url, PHP_URL_PATH);
		if (file_exists($path)) {
			$images[] = [
				'url' => $url,
				'data' => base64_encode(file_get_contents($path))
			];
		}
	}

	// Gabung row + gambar
	$row['images'] = $images;
	unset($row['content']); // hapus content mentah (sudah ada di images)
	return $row;
}


// === FUNGSI: HAPUS REFERENCE LINKS GAYA MARKDOWN [1]: url "title" ===
/*
CONTOH :

[1]: https://www.digitaltwinconsortium.org/?utm_source=chatgpt.com "Digital Twin Consortium Home"
[2]: https://www.digitaltwinconsortium.org/about-us/?utm_source=chatgpt.com "About Us"
[3]: https://www.digitaltwinconsortium.org/press-room/06-25-25/?utm_source=chatgpt.com "Digital Twin Consortium Signs Liaison with Geospatial World"
[4]: https://www.globenewswire.com/news-release/2025/05/22/3086718/0/en/Digital-Twin-Consortium-Announces-Digital-Twin-Testbed-Program.html?utm_source=chatgpt.com "Digital Twin Consortium Announces Digital Twin Testbed"
[5]: https://www.digitaltwinconsortium.org/press-room/09-10-24/?utm_source=chatgpt.com "Digital Twin Consortium Expands Scope by Encompassing Digital Engineering Methodologies"
[6]: https://www.digitaltwinconsortium.org/pdf/DTC-Charter.pdf?utm_source=chatgpt.com "Digital Twin Consortium Charter"

*/


function removeMarkdownReferences($content) {
    // Pattern: [1]: https://example.com "Title" (dengan atau tanpa title)
    $pattern = '/^\[(\d+)\]:\s*https?:\/\/[^\s"]+\s*(?:"[^"]*")?\s*$/m';
    return preg_replace($pattern, '', $content);
}



/**
 * HAPUS POLA LINK GAYA OBSIDIAN / MARKDOWN LAMA:
 * ([Judul Artikel][123])
 * ([Digital Twin Consortium][1])
 * ([abc123][7])
 */
function removeObsidianStyleLinks($content) {
    // Pattern: ([teks bebas][angka])
    $pattern = '/\([^()]*\[\s*[^\[\]]+\s*\]\s*\[\s*\d+\s*\][^()]*\)/';
    // Atau versi lebih ketat (lebih aman):
    // $pattern = '/\(\[\s*[A-Za-z0-9][A-Za-z0-9 ]*\s*\]\s*\[\s*\d+\s*\]\)/';
    
    return preg_replace($pattern, '', $content);
}


function hasPermission(int $requiredPermission): bool {
    if (!isset($_SESSION['_user']['roles'])) {
        return false;
    }
    $userRoles = (int)$_SESSION['_user']['roles']; // pastikan key session adalah 'roles'
    return ($userRoles & $requiredPermission) === $requiredPermission;
}

// Contoh penggunaan:
// if (!hasPermission(ROLE_CREATE_ARTICLE)) {
//     die("Akses ditolak!");
// }