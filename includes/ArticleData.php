<?php
// includes/ArticleData.php

class ArticleData {
	// Daftar topik utama
	private static $topics = [
		'Belajar PHP dari Nol', 'Tips Menulis Artikel SEO', 'MVC Pattern dalam PHP',
		'Keamanan Aplikasi Web', 'Optimasi Database SQLite', 'Bootstrap 5 untuk Pemula',
		'AJAX dengan jQuery', 'REST API dengan PHP', 'Deploy Aplikasi Lokal ke Server',
		'Debugging Error 500', 'Pemrograman Fungsional', 'Design Pattern Singleton',
		'Autentikasi JWT di PHP', 'Caching dengan Redis', 'Unit Testing PHPUnit',
		'Framework Laravel Dasar', 'Composer Dependency Manager', 'Error Handling PHP 8',
		'Asynchronous Programming', 'Microservices Architecture', 'Docker untuk PHP Dev',
		'WebSocket Real-time', 'GraphQL vs REST', 'PHP 8.2 New Features'
	];

	private static $openers = [
		'{topic} merupakan fondasi penting bagi pengembang web modern yang ingin membangun aplikasi dinamis.',
		'Dalam dunia pengembangan perangkat lunak, {topic} sering menjadi pilihan utama karena fleksibilitasnya.',
		'Memahami {topic} secara mendalam dapat meningkatkan produktivitas dan kualitas kode secara signifikan.',
		'Banyak developer pemula memulai perjalanan mereka dengan mempelajari {topic} sebagai langkah awal.',
		'Konsep {topic} telah berevolusi seiring perkembangan teknologi web selama dua dekade terakhir.'
	];

	private static $bodies = [
		'Salah satu keunggulan utama adalah kemampuannya untuk berintegrasi dengan berbagai database relasional.',
		'Penggunaan prepared statements sangat direkomendasikan untuk mencegah serangan injeksi SQL.',
		'Pattern ini memisahkan tanggung jawab antara model, view, dan controller secara jelas.',
		'Optimasi query dengan indeks yang tepat dapat mempercepat waktu eksekusi hingga 80 persen.',
		'Framework CSS seperti ini menyediakan grid system responsif yang kompatibel dengan semua peramban modern.',
		'Teknik asynchronous memungkinkan pemanggul beban tanpa menghambat proses utama aplikasi.',
		'Standar RESTful memastikan komunikasi yang stateless dan mudah diskalakan di lingkungan cloud.',
		'Containerization mempermudah replikasi lingkungan development ke production tanpa konfigurasi ulang.',
		'Pemantauan log error secara real-time membantu identifikasi bug sebelum memengaruhi pengguna.',
		'Fungsi pure tidak bergantung pada state eksternal sehingga lebih mudah untuk diuji dan diprediksi.',
		'Mekanisme singleton berguna untuk mengelola koneksi database atau konfigurasi global aplikasi.',
		'Token-based authentication menghilangkan kebutuhan session server-side yang berat.',
		'Sistem caching in-memory seperti Redis dapat mengurangi latensi akses data hingga milidetik.',
		'Pengujian unit memastikan setiap komponen berfungsi sesuai spesifikasi sebelum integrasi.',
		'Dependency injection container memudahkan pengelolaan ketergantungan antar kelas.',
		'Atribut PHP 8 memperkenankan metadata pada properti dan metode dengan sintaks ringkas.',
		'Event-driven architecture mendukung skalabilitas horizontal pada aplikasi berskala besar.',
		'WebSocket memungkinkan komunikasi dua arah real-time antara client dan server tanpa polling.',
		'Query language GraphQL memberikan fleksibilitas client dalam menentukan data yang dibutuhkan.',
		'Fitur union types dan match expression meningkatkan keamanan tipe dan keterbacaan kode.',
		'Pipeline CI/CD otomatis memastikan setiap commit diuji dan dideploy dengan konsisten.',
		'Rate limiting pada API melindungi server dari serangan denial-of-service yang masif.',
		'Sanitasi input dan output merupakan lapisan pertahanan pertama terhadap XSS dan CSRF.',
		'Pemantauan performa dengan APM tools membantu deteksi bottleneck pada produksi.',
		'Refactoring kode legacy ke modular meningkatkan maintainability jangka panjang proyek.'
	];

	private static $closers = [
		'Dengan menguasai {topic}, Anda siap menghadapi tantangan pengembangan aplikasi modern.',
		'Implementasi terbaik {topic} memerlukan praktik berkelanjutan dan pembaruan pengetahuan.',
		'Kesimpulannya, {topic} tetap relevan dan terus berkembang di ekosistem PHP.',
		'Mulailah menerapkan {topic} pada proyek kecil untuk membangun kepercayaan diri.',
		'Komunitas open-source menyediakan sumber daya melimpah untuk mendalami {topic}.'
	];

	/**
	 * Menghasilkan artikel dengan judul unik berdasarkan data yang sudah ada
	 * @param int $count Jumlah artikel yang diinginkan
	 * @param PDO|array $existingSource Sumber data existing: PDO untuk DB, atau array judul
	 * @return array
	 */
	public static function generateArticles($count = 10, $existingSource = []) {
		$articles = [];
		$topicCount = count(self::$topics);
		$bodyCount = count(self::$bodies);

		// Normalisasi sumber data existing
		$existingTitles = self::getExistingTitles($existingSource);

		// Cache untuk melacak edisi per topik
		$editionTracker = [];

		for ($i = 0; $i < $count; $i++) {
			$topicIndex = $i % $topicCount;
			$topic = self::$topics[$topicIndex];

			// Hitung edisi berikutnya untuk topik ini
			$baseTitle = $topic;
			$edition = 1;

			if (isset($editionTracker[$baseTitle])) {
				$edition = $editionTracker[$baseTitle] + 1;
			}
			$editionTracker[$baseTitle] = $edition;

			// Format judul dengan edisi
			$title = $baseTitle . ' – Edisi ' . $edition;

			// Pastikan tidak ada duplikat persis (meski seharusnya aman karena edisi unik)
			while (in_array($title, $existingTitles)) {
				$edition++;
				$title = $baseTitle . ' – Edisi ' . $edition;
				$editionTracker[$baseTitle] = $edition;
			}

			// Tambahkan ke daftar existing untuk artikel berikutnya
			$existingTitles[] = $title;

			// === Bangun konten (minimal 20 kalimat) ===
			$sentences = [];

			// 1. Pembuka
			$opener = str_replace('{topic}', $topic, self::$openers[array_rand(self::$openers)]);
			$sentences[] = $opener;

			// 2. Isi (18 kalimat)
			$selectedBodies = [];
			$offset = ($i * 5) % $bodyCount;
			for ($j = 0; $j < 18; $j++) {
				$idx = ($offset + $j) % $bodyCount;
				$body = str_replace('{topic}', $topic, self::$bodies[$idx]);
				$selectedBodies[] = $body;
			}
			shuffle($selectedBodies);
			$sentences = array_merge($sentences, $selectedBodies);

			// 3. Penutup
			$closer = str_replace('{topic}', $topic, self::$closers[array_rand(self::$closers)]);
			$sentences[] = $closer;

			// Format paragraf
			$paragraphs = '';
			$chunks = array_chunk($sentences, mt_rand(4, 6));
			foreach ($chunks as $chunk) {
				$paragraphs .= implode(' ', $chunk) . "\n\n";
			}

			$articles[] = [
				'title' => $title,
				'content' => trim($paragraphs)
			];
		}

		return $articles;
	}

	/**
	 * Ambil daftar judul yang sudah ada dari database atau array
	 * @param PDO|array $source
	 * @return array
	 */
	private static function getExistingTitles($source) {
		$titles = [];

		if ($source instanceof PDO) {
			try {
				$stmt = $source->query("SELECT title FROM articles ORDER BY id");
				$titles = $stmt->fetchAll(PDO::FETCH_COLUMN);
			} catch (Exception $e) {
				// Fallback ke array kosong jika query gagal
				$titles = [];
			}
		} elseif (is_array($source)) {
			foreach ($source as $item) {
				if (isset($item['title'])) {
					$titles[] = $item['title'];
				} elseif (is_string($item)) {
					$titles[] = $item;
				}
			}
		}

		return $titles;
	}
}
?>