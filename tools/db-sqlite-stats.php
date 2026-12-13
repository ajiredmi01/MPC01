<?php
// tools/db-sqlite-stats.php
// =====================================================================
// STATISTIK DATABASE SQLITE (database LIVE yang dipakai aplikasi web!)
//
// Latar belakang: public/api/articles.php & public/api/users.php TIDAK
// memakai MySQL — keduanya memakai file SQLite di storage/database/.
// Angka di dashboard (mis. "Artikel: 1158") berasal dari file SQLite ini,
// bukan dari MySQL (mpc1_db / mpc1) yang dilihat tools/db-debug.ps1.
//
// Cara jalankan (PowerShell, dari root proyek MPC1):
//   $php = (Get-ChildItem "D:\_titip_pa_kaji\UwAmp\bin\php" -Recurse -Filter php.exe |
//           Select-Object -First 1).FullName
//   & $php tools\db-sqlite-stats.php
// =====================================================================

if (PHP_SAPI !== 'cli') {
	echo "Script ini hanya untuk CLI. Jalankan:\n  php tools/db-sqlite-stats.php\n";
	exit(1);
}

echo "=== STATISTIK DATABASE SQLITE (database LIVE aplikasi web) ===\n";
echo "PHP    : " . PHP_VERSION . "\n";

// hindari warning date.timezone pada PHP CLI lama
date_default_timezone_set('Asia/Jakarta');

// cek driver SQLite sebelum mencoba koneksi
if (!extension_loaded('pdo_sqlite')) {
	echo "[X] Ekstensi pdo_sqlite TIDAK aktif pada PHP ini.\n";
	echo "    Jalankan lewat pembungkus PowerShell yang memuat driver otomatis:\n";
	echo "      powershell -ExecutionPolicy Bypass -File tools\\db-sqlite-stats.ps1\n";
	exit(1);
}

$dir = dirname(__DIR__) . '/storage/database';
if (!is_dir($dir)) {
	echo "[X] Folder tidak ditemukan: $dir\n";
	exit(1);
}
echo "Folder : $dir\n\n";

$dbFiles = glob($dir . '/*.db');
if (!$dbFiles) {
	echo "(tidak ada file .db di folder tersebut)\n";
	exit(0);
}

foreach ($dbFiles as $dbFile) {
	$name = basename($dbFile);
	$size = round(filesize($dbFile) / 1024, 1);
	$mtime = date('Y-m-d H:i:s', filemtime($dbFile));

	echo "--------------------------------------------------------------\n";
	echo "FILE : $name  ($size KB, terakhir berubah: $mtime)\n";

	try {
		$pdo = new PDO('sqlite:' . $dbFile, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
		$tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
			->fetchAll(PDO::FETCH_COLUMN);

		printf("%-32s %12s\n", "  TABEL", "BARIS");
		foreach ($tables as $t) {
			$c = $pdo->query("SELECT COUNT(*) FROM \"" . str_replace('"', '""', $t) . "\"")->fetchColumn();
			printf("  %-30s %12s\n", $t, $c);
		}

		// timestamp terakhir dari kolom date_add/date_update bila ada
		foreach ($tables as $t) {
			$safeT = str_replace('"', '""', $t);
			$cols = $pdo->query("PRAGMA table_info(\"" . $safeT . "\")")->fetchAll(PDO::FETCH_ASSOC);
			$tsCols = array_filter(array_column($cols, 'name'), function ($c) {
				return stripos($c, 'date') !== false || stripos($c, 'time') !== false || stripos($c, '_at') !== false;
			});
			if ($tsCols) {
				$col = reset($tsCols);
				$last = $pdo->query("SELECT MAX(\"" . str_replace('"', '""', $col) . "\") FROM \"" . str_replace('"', '""', $t) . "\"")->fetchColumn();
				if ($last) {
					printf("  (terakhir %s = %s)\n", $col, $last);
				}
			}
		}
	} catch (Exception $e) {
		echo "  [X] Gagal membaca: " . $e->getMessage() . "\n";
	}
	echo "\n";
}

echo "Catatan: inilah angka yang tampil di dashboard web (bukan MySQL).\n";
echo "MySQL (mpc1_db / mpc1) hanya dipakai script migrasi di folder migration/.\n";
