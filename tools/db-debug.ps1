# tools/db-debug.ps1
# =====================================================================
# DIAGNOSTIKA DATABASE MySQL - MPC01
# Dieksekusi di PowerShell pada mesin WAMP/UwAmp (Windows).
#
# Fitur:
#   1. Tampilkan konfigurasi database (dari .env + fallback config_mysql.php)
#   2. Struktur tabel database (daftar tabel, DESCRIBE, SHOW CREATE TABLE)
#   3. Telusuri isi tabel database (SELECT * LIMIT n, pencarian)
#   4. Optimasi database (OPTIMIZE TABLE)
#   5. Repair database (REPAIR TABLE) + CHECK TABLE
#   6. Baris & data terakhir insert/update per tabel (COUNT(*) + MAX timestamp)
#
# Cara pakai (PowerShell):
#   cd D:\_titip_pa_kaji\UwAmp\www\MPC1\tools
#   powershell -ExecutionPolicy Bypass -File .\db-debug.ps1
#
# Opsi parameter (opsional):
#   -MysqlPath "D:\_titip_pa_kaji\wamp64-2\bin\mysql\mysql8.4.7\bin\mysql.exe"
#   -EnvFile   "D:\path\ke\.env"
#   -DbName    "mpc1_db"        # override nama database
# =====================================================================

param(
    [string]$MysqlPath = "",
    [string]$EnvFile = "",
    [string]$DbName = ""
)

$ErrorActionPreference = 'Stop'

# ---------------------------------------------------------------------
# Encoding agar output tidak kacau
# ---------------------------------------------------------------------
try { [Console]::OutputEncoding = [System.Text.Encoding]::UTF8 } catch {}

# ---------------------------------------------------------------------
# LOKASI .env (bawaan: root proyek, satu tingkat di atas folder tools)
# ---------------------------------------------------------------------
if (-not $EnvFile) {
    $EnvFile = Join-Path (Split-Path -Parent $PSScriptRoot) '.env'
}

# ---------------------------------------------------------------------
# PARSER .env sederhana (sama perilakunya dengan config_mysql.php)
# ---------------------------------------------------------------------
function Read-EnvFile {
    param([string]$Path)
    $map = @{}
    if (Test-Path $Path) {
        foreach ($line in Get-Content -Path $Path -ErrorAction SilentlyContinue) {
            $t = $line.Trim()
            if ($t -eq '' -or $t.StartsWith('#')) { continue }
            $idx = $t.IndexOf('=')
            if ($idx -lt 1) { continue }
            $k = $t.Substring(0, $idx).Trim()
            $v = $t.Substring($idx + 1).Trim().Trim('"').Trim("'")
            if ($k -ne '') { $map[$k] = $v }
        }
    }
    return $map
}

$envMap = Read-EnvFile -Path $EnvFile
function Cfg([string]$Key, $Default) {
    # urutan: parameter CLI > environment proses > .env > fallback bawaan
    $procVal = [System.Environment]::GetEnvironmentVariable($Key)
    if ($procVal) { return $procVal }
    if ($envMap.ContainsKey($Key) -and $envMap[$Key] -ne '') { return $envMap[$Key] }
    return $Default
}

$script:DbHost = Cfg 'DB_HOST' 'localhost'
$script:DbPort = Cfg 'DB_PORT' '3306'
$script:DbUser = Cfg 'DB_USER' 'root'
$script:DbPass = Cfg 'DB_PASS' ''
$script:DbName = if ($DbName) { $DbName } else { Cfg 'DB_NAME' 'mpc1_db' }

# ---------------------------------------------------------------------
# LOKASI mysql.exe
# ---------------------------------------------------------------------
function Find-Mysql {
    param([string]$Explicit)
    if ($Explicit -and (Test-Path $Explicit)) { return $Explicit }

    $candidates = @()
    # WAMP64-2 di drive D (lokasi khusus mesin ini)
    $candidates += Get-ChildItem -Path "D:\_titip_pa_kaji\wamp64-2\bin\mysql" -Filter "mysql.exe" -Recurse -ErrorAction SilentlyContinue
    # UwAmp
    $candidates += Get-ChildItem -Path "C:\UwAmp\bin\mysql", "D:\_titip_pa_kaji\UwAmp\bin\mysql" -Filter "mysql.exe" -Recurse -ErrorAction SilentlyContinue
    # WAMP / WAMP64 (drive C dan D)
    $candidates += Get-ChildItem -Path "C:\wamp64\bin\mysql", "C:\wamp\bin\mysql", "D:\wamp64\bin\mysql", "D:\wamp\bin\mysql" -Filter "mysql.exe" -Recurse -ErrorAction SilentlyContinue
    # MySQL installer standar
    $candidates += Get-ChildItem -Path "C:\Program Files\MySQL" -Filter "mysql.exe" -Recurse -ErrorAction SilentlyContinue
    # XAMPP (kalau ada)
    $candidates += Get-ChildItem -Path "C:\xampp\mysql\bin" -Filter "mysql.exe" -ErrorAction SilentlyContinue

    foreach ($c in $candidates) { if ($c -and $c.FullName) { return $c.FullName } }

    # fallback: mysql di PATH
    $cmd = Get-Command mysql.exe -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }

    return $null
}

$script:Mysql = Find-Mysql -Explicit $MysqlPath
if (-not $script:Mysql) {
    Write-Host ""
    Write-Host "[X] mysql.exe TIDAK ditemukan!" -ForegroundColor Red
    Write-Host "    Jalankan ulang dengan parameter lokasi, contoh:" -ForegroundColor Yellow
    Write-Host '    powershell -ExecutionPolicy Bypass -File .\db-debug.ps1 -MysqlPath "C:\UwAmp\bin\mysql\mysql<versi>\bin\mysql.exe"' -ForegroundColor Yellow
    exit 1
}

# ---------------------------------------------------------------------
# EKSEKUTOR QUERY (password lewat env var supaya tidak tampak di cmdline)
# ---------------------------------------------------------------------
function Invoke-MySql {
    param(
        [Parameter(Mandatory=$true)][string]$Query,
        [switch]$NoDb          # jalankan tanpa memilih database
    )
    $prev = $env:MYSQL_PWD
    $env:MYSQL_PWD = $script:DbPass
    try {
        $args_ = @(
            "--host=$script:DbHost",
            "--port=$script:DbPort",
            "--user=$script:DbUser",
            '--batch', '--skip-column-names', '--default-character-set=utf8mb4'
        )
        if (-not $NoDb) { $args_ += $script:DbName }
        $args_ += "-e", $Query
        $out = & $script:Mysql @args_ 2>&1
        if ($LASTEXITCODE -ne 0) {
            throw ($out | Out-String)
        }
        return ($out | Out-String).TrimEnd()
    }
    finally {
        if ($null -ne $prev) { $env:MYSQL_PWD = $prev } else { Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue }
    }
}

function Test-Connection {
    try {
        $null = Invoke-MySql -Query "SELECT 1;" -NoDb
        return $true
    } catch {
        Write-Host ""
        Write-Host "[X] Gagal terhubung ke MySQL:" -ForegroundColor Red
        Write-Host $_.Exception.Message -ForegroundColor Red
        return $false
    }
}

# ---------------------------------------------------------------------
# VALIDASI NAMA TABEL (cegah typo/injection pada query dinamis)
# ---------------------------------------------------------------------
function Get-TableList {
    $raw = Invoke-MySql -Query "SHOW TABLES;"
    if ([string]::IsNullOrWhiteSpace($raw)) { return @() }
    return @($raw -split "`r?`n" | ForEach-Object { $_.Trim() } | Where-Object { $_ -ne '' })
}

function Resolve-TableName {
    param([string]$InputName)
    $tables = Get-TableList
    if ($tables -contains $InputName) { return $InputName }
    # kecocokan tidak peka huruf besar/kecil
    $match = $tables | Where-Object { $_ -ieq $InputName } | Select-Object -First 1
    if ($match) { return $match }
    Write-Host "[!] Tabel '$InputName' tidak ditemukan." -ForegroundColor Yellow
    Write-Host    "    Tabel tersedia: $($tables -join ', ')" -ForegroundColor DarkGray
    return $null
}

function Show-TableSizes {
    Write-Host ""
    Write-Host ("{0,-40} {1,10} {2,12} {3,12} {4,20}" -f "TABEL", "BARIS*", "DATA (MB)", "INDEKS (MB)", "UPDATE_TIME") -ForegroundColor Cyan
    Write-Host ("-" * 100) -ForegroundColor DarkGray
    $sql = "SELECT table_name, table_rows, ROUND(data_length/1024/1024, 2), ROUND(index_length/1024/1024, 2), IFNULL(update_time, '-') FROM information_schema.tables WHERE table_schema = '$script:DbName' ORDER BY data_length DESC;"
    $raw = Invoke-MySql -Query $sql
    if ($raw) {
        foreach ($line in ($raw -split "`r?`n")) {
            $p = $line -split "`t"
            if ($p.Count -ge 5) {
                Write-Host ("{0,-40} {1,10} {2,12} {3,12} {4,20}" -f $p[0], $p[1], $p[2], $p[3], $p[4])
            }
        }
    }
    Write-Host ""
    Write-Host "* table_rows adalah estimasi InnoDB; untuk hitungan pasti gunakan menu 7 (SELECT COUNT(*))." -ForegroundColor DarkGray
    Write-Host "* UPDATE_TIME dari information_schema sering NULL pada InnoDB; gunakan menu 7 untuk deteksi via kolom timestamp." -ForegroundColor DarkGray
}

# ---------------------------------------------------------------------
# MENU 7: BARIS & DATA TERAKHIR DIUBAH PER TABEL
# COUNT(*) persis + MAX(kolom datetime/timestamp pertama) per tabel.
# ---------------------------------------------------------------------
function Show-RowActivity {
    $tables = Get-TableList
    if ($tables.Count -eq 0) { Write-Host "(tidak ada tabel)" -ForegroundColor Yellow; return }

    Write-Host ""
    Write-Host "Menghitung COUNT(*) persis per tabel (bisa agak lama pada tabel besar)..." -ForegroundColor DarkGray
    Write-Host ""
    Write-Host ("{0,-32} {1,10} {2,19} {3,19} {4,22}" -f "TABEL", "BARIS", "TERAKHIR INSERT/UPD*", "UPDATE_TIME (mesin)", "KOLOM TIMESTAMP") -ForegroundColor Cyan
    Write-Host ("-" * 110) -ForegroundColor DarkGray

    foreach ($t in $tables) {
        $safeTable = $t.Replace("'", "''")
        $count = Invoke-MySql -Query "SELECT COUNT(*) FROM ``$t``;"

        # kolom datetime/timestamp pertama di tabel ini
        $dtCol = Invoke-MySql -Query "SELECT column_name FROM information_schema.columns WHERE table_schema = '$script:DbName' AND table_name = '$safeTable' AND data_type IN ('datetime','timestamp') ORDER BY ordinal_position LIMIT 1;"
        $last = '-'
        $colName = '-'
        if ($dtCol) {
            $colName = $dtCol
            $last = Invoke-MySql -Query "SELECT IFNULL(CAST(MAX(``$dtCol``) AS CHAR), '-') FROM ``$t``;"
            if ([string]::IsNullOrWhiteSpace($last)) { $last = '-' }
        }

        $ut = Invoke-MySql -Query "SELECT IFNULL(update_time, '-') FROM information_schema.tables WHERE table_schema = '$script:DbName' AND table_name = '$safeTable';"
        if ([string]::IsNullOrWhiteSpace($ut)) { $ut = '-' }

        Write-Host ("{0,-32} {1,10} {2,19} {3,19} {4,22}" -f $t, $count, $last, $ut, $colName)
    }

    Write-Host ""
    Write-Host "* TERAKHIR INSERT/UPD = MAX(kolom datetime/timestamp pertama di tabel) — nilai baris terbaru menurut data itu sendiri." -ForegroundColor DarkGray
    Write-Host "  UPDATE_TIME = update_time information_schema (sering NULL untuk tabel InnoDB)." -ForegroundColor DarkGray
}

# ---------------------------------------------------------------------
# MENU 8: BANDINGKAN DATABASE DI SERVER INI
# Deteksi 'beda database': tampilkan COUNT(*) tabel utama di SEMUA
# database pada server yang dihubungi script ini.
# ---------------------------------------------------------------------
function Compare-Databases {
    Write-Host ""
    Write-Host "Database yang dihubungi script ini: $script:DbUser@$($script:DbHost):$($script:DbPort) / '$script:DbName'" -ForegroundColor Green
    Write-Host ""

    $raw = Invoke-MySql -NoDb -Query "SELECT table_schema FROM information_schema.tables WHERE table_name = 'articles' AND table_schema NOT IN ('information_schema','mysql','performance_schema','sys');"
    if ([string]::IsNullOrWhiteSpace($raw)) {
        Write-Host "(tidak ada database yang memiliki tabel 'articles' di server ini)" -ForegroundColor Yellow
        return
    }

    Write-Host ("{0,-36} {1,12} {2,12} {3,10}" -f "DATABASE", "articles", "users", "FLAG") -ForegroundColor Cyan
    Write-Host ("-" * 74) -ForegroundColor DarkGray
    foreach ($db in ($raw -split "`r?`n")) {
        $db = $db.Trim()
        if (-not $db) { continue }
        $safeDb = $db.Replace("'", "''")
        $cArt = Invoke-MySql -NoDb -Query "SELECT COUNT(*) FROM ``$db``.``articles``;"
        $hasUsers = Invoke-MySql -NoDb -Query "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$safeDb' AND table_name = 'users';"
        $cUsrCount = '-'
        if ($hasUsers -gt 0) { $cUsrCount = Invoke-MySql -NoDb -Query "SELECT COUNT(*) FROM ``$db``.``users``;" }
        $flag = if ($db -ieq $script:DbName) { '<== dipakai script ini' } else { '' }
        Write-Host ("{0,-36} {1,12} {2,12} {3,10}" -f $db, $cArt, $cUsrCount, $flag)
    }

    Write-Host ""
    Write-Host "CARA BACA:" -ForegroundColor Green
    Write-Host " - Jika angka 'articles' di database LAIN sama dengan angka dashboard (mis. 1158)," -ForegroundColor DarkGray
    Write-Host "   berarti aplikasi web terhubung ke database itu, bukan ke '$script:DbName'." -ForegroundColor DarkGray
    Write-Host " - Cek kecocokan DB_NAME/DB_HOST/DB_PORT pada .env di folder web aplikasi" -ForegroundColor DarkGray
    Write-Host "   (mis. D:\_titip_pa_kaji\UwAmp\www\MPC1\.env) dengan koneksi script ini." -ForegroundColor DarkGray
    Write-Host " - Jika semua database di server ini TIDAK ada yang cocok dengan dashboard," -ForegroundColor DarkGray
    Write-Host "   kemungkinan web terhubung ke SERVER MySQL lain (port berbeda). Cek dengan:" -ForegroundColor DarkGray
    Write-Host "   netstat -ano | findstr LISTENING | findstr 3306" -ForegroundColor Yellow
}

# ---------------------------------------------------------------------
# MENU 1: KONFIGURASI
# ---------------------------------------------------------------------
function Show-Config {
    Write-Host ""
    Write-Host "===== KONFIGURASI DATABASE =====" -ForegroundColor Green
    Write-Host ("Sumber .env      : {0} {1}" -f $EnvFile, ($(if (Test-Path $EnvFile) {'(ditemukan)'} else {'(TIDAK ADA - memakai fallback bawaan)'})))
    Write-Host ("mysql.exe        : $script:Mysql")
    Write-Host ("DB_TYPE          : mysql (sesuai config/config_mysql.php)")
    Write-Host ("DB_HOST          : $script:DbHost")
    Write-Host ("DB_PORT          : $script:DbPort")
    Write-Host ("DB_NAME          : $script:DbName")
    $masked = if ($script:DbPass) { ($script:DbPass.Substring(0, [Math]::Min(2, $script:DbPass.Length)) + ('*' * 8)) } else { '(kosong)' }
    Write-Host ("DB_PASS          : $masked   (disamarkan)")
    Write-Host ("DB_USER          : $script:DbUser")
    Write-Host ("DB_CHARSET       : utf8mb4")
    Write-Host ""
    Write-Host "--- INFO SERVER ---" -ForegroundColor Green
    Invoke-MySql -NoDb -Query "SELECT CONCAT('MySQL version : ', VERSION());" | Write-Host
    Invoke-MySql -NoDb -Query "SELECT CONCAT('Host server    : ', @@hostname);" | Write-Host
    Invoke-MySql -NoDb -Query "SELECT CONCAT('Port listen    : ', @@port);" | Write-Host
    Invoke-MySql -NoDb -Query "SELECT CONCAT('Default storage: ', @@default_storage_engine);" | Write-Host
    Invoke-MySql -NoDb -Query "SELECT CONCAT('character_set  : ', @@character_set_server, ' / collation: ', @@collation_server);" | Write-Host
    Write-Host ""
    Write-Host "--- DAFTAR DATABASE DI SERVER ---" -ForegroundColor Green
    Invoke-MySql -NoDb -Query "SHOW DATABASES;" | Write-Host
    Show-TableSizes
}

# ---------------------------------------------------------------------
# MENU 2: STRUKTUR TABEL
# ---------------------------------------------------------------------
function Show-Structure {
    $tables = Get-TableList
    Write-Host ""
    Write-Host "===== STRUKTUR TABEL (database: $script:DbName) =====" -ForegroundColor Green
    if ($tables.Count -eq 0) {
        Write-Host "(tidak ada tabel)" -ForegroundColor Yellow
        return
    }
    Write-Host ("Total tabel: {0}" -f $tables.Count)
    $i = 0
    foreach ($t in $tables) { $i++; Write-Host ("  {0,3}. {1}" -f $i, $t) }
    Write-Host ""
    $t = Read-Host "Nama tabel untuk melihat struktur (ENTER = kembali)"
    if (-not $t) { return }
    $t = Resolve-TableName $t
    if (-not $t) { return }

    Write-Host ""
    Write-Host "--- DESCRIBE $t ---" -ForegroundColor Cyan
    Invoke-MySql -Query "DESCRIBE ``$t``;" | Write-Host
    Write-Host ""
    Write-Host "--- INDEKS $t ---" -ForegroundColor Cyan
    Invoke-MySql -Query "SHOW INDEX FROM ``$t``;" | Write-Host
    Write-Host ""
    Write-Host "--- SHOW CREATE TABLE $t ---" -ForegroundColor Cyan
    Invoke-MySql -Query "SHOW CREATE TABLE ``$t``;" | Write-Host
}

# ---------------------------------------------------------------------
# MENU 3: TELUSURI ISI TABEL
# ---------------------------------------------------------------------
function Browse-Table {
    $t = Read-Host "Nama tabel (ENTER = kembali)"
    if (-not $t) { return }
    $t = Resolve-TableName $t
    if (-not $t) { return }

    $count = Invoke-MySql -Query "SELECT COUNT(*) FROM ``$t``;"
    Write-Host ""
    Write-Host ("Total baris: {0}" -f $count) -ForegroundColor Cyan

    $limit = Read-Host "Berapa baris ditampilkan? (bawaan 20)"
    if (-not $limit) { $limit = 20 }
    $n = 0
    if (-not [int]::TryParse($limit, [ref]$n) -or $n -lt 1) { $n = 20 }
    if ($n -gt 500) { $n = 500; Write-Host "[!] Dibatasi maksimum 500 baris per tampilan." -ForegroundColor Yellow }

    $orderBy = Read-Host "Urutkan berdasarkan kolom (ENTER = tanpa urutan)"
    $orderSql = ""
    if ($orderBy) {
        $dir = (Read-Host "Arah urutan: A=ASC / D=DESC (bawaan A)")
        $direction = if ($dir -ieq 'D') { 'DESC' } else { 'ASC' }
        $orderSql = " ORDER BY ``$orderBy`` $direction"
    }

    Write-Host ""
    Write-Host "--- SELECT * FROM $t LIMIT $n ---" -ForegroundColor Cyan
    try {
        # tampilkan dengan header kolom
        $prev = $env:MYSQL_PWD; $env:MYSQL_PWD = $script:DbPass
        try {
            & $script:Mysql "--host=$script:DbHost" "--port=$script:DbPort" "--user=$script:DbUser" `
                --table --default-character-set=utf8mb4 $script:DbName `
                -e "SELECT * FROM ``$t``$orderSql LIMIT $n;"
        } finally {
            if ($null -ne $prev) { $env:MYSQL_PWD = $prev } else { Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue }
        }
    } catch {
        Write-Host "[X] Query gagal: $($_.Exception.Message)" -ForegroundColor Red
    }

    $search = Read-Host "Cari teks di seluruh kolom tabel ini? (kosongkan untuk lewati)"
    if ($search) {
        $cols = @()
        $raw = Invoke-MySql -Query "SHOW COLUMNS FROM ``$t``;"
        foreach ($line in ($raw -split "`r?`n")) {
            $c = ($line -split "`t")[0]
            if ($c) { $cols += $c }
        }
        if ($cols.Count -gt 0) {
            $safe = $search.Replace("'", "''")
            $conds = ($cols | ForEach-Object { "COALESCE(``$_``,'') LIKE '%$safe%'" }) -join " OR "
            Write-Host ""
            Write-Host "--- HASIL PENCARIAN '$search' ---" -ForegroundColor Cyan
            $prev = $env:MYSQL_PWD; $env:MYSQL_PWD = $script:DbPass
            try {
                & $script:Mysql "--host=$script:DbHost" "--port=$script:DbPort" "--user=$script:DbUser" `
                    --table --default-character-set=utf8mb4 $script:DbName `
                    -e "SELECT * FROM ``$t`` WHERE $conds LIMIT 100;"
            } finally {
                if ($null -ne $prev) { $env:MYSQL_PWD = $prev } else { Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue }
            }
            Write-Host "(maksimum 100 baris hasil pencarian)" -ForegroundColor DarkGray
        }
    }
}

# ---------------------------------------------------------------------
# MENU 4 & 5: OPTIMIZE / REPAIR / CHECK
# ---------------------------------------------------------------------
function Pick-Tables {
    param([string]$Action)
    $tables = Get-TableList
    if ($tables.Count -eq 0) { Write-Host "(tidak ada tabel)" -ForegroundColor Yellow; return $null }
    Write-Host ""
    Write-Host "Tabel tersedia:" -ForegroundColor Cyan
    foreach ($t in $tables) { Write-Host "  - $t" }
    Write-Host ""
    $pick = Read-Host "$Action tabel mana? (nama tabel / 'all' untuk semua / ENTER = batal)"
    if (-not $pick) { return $null }
    if ($pick -ieq 'all') { return $tables }
    $one = Resolve-TableName $pick
    if (-not $one) { return $null }
    return $one
}

function Run-TableMaintenance {
    param([string]$Statement, [string]$Label)
    $picked = Pick-Tables -Action $Label
    if (-not $picked) { return }

    Write-Host ""
    Write-Host "PERHATIAN: $Label akan mengunci tabel sejenak. Disarankan backup dulu:" -ForegroundColor Yellow
    Write-Host ("  mysqldump --host={0} --port={1} --user={2} -p {3} > backup_{3}.sql" -f $script:DbHost, $script:DbPort, $script:DbUser, $script:DbName) -ForegroundColor DarkGray
    $ok = Read-Host "Lanjutkan $Label? (y/N)"
    if ($ok -ine 'y') { Write-Host "Dibatalkan." -ForegroundColor Yellow; return }

    foreach ($t in $picked) {
        Write-Host ""
        Write-Host "--- $Label ``$t`` ---" -ForegroundColor Cyan
        try {
            Invoke-MySql -Query "$Statement ``$t``;" | Write-Host
        } catch {
            Write-Host "[X] Gagal: $($_.Exception.Message)" -ForegroundColor Red
        }
    }
    Show-TableSizes
}

# ---------------------------------------------------------------------
# LOOP UTAMA
# ---------------------------------------------------------------------
Write-Host ""
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host "  DIAGNOSTIKA DATABASE - MPC01 (MySQL)"                -ForegroundColor Cyan
Write-Host "=====================================================" -ForegroundColor Cyan

if (-not (Test-Connection)) {
    Write-Host ""
    Write-Host "Periksa: MySQL (WAMP/UwAmp) sudah jalan? DB_USER/DB_PASS di .env sudah benar?" -ForegroundColor Yellow
    exit 1
}

Write-Host "[OK] Terhubung: $($script:DbUser)@$($script:DbHost):$($script:DbPort) / database '$($script:DbName)'" -ForegroundColor Green

while ($true) {
    Write-Host ""
    Write-Host "---------------- MENU ----------------" -ForegroundColor Cyan
    Write-Host " 1. Konfigurasi database (+info server & ukuran tabel)"
    Write-Host " 2. Struktur tabel (DESCRIBE / indeks / CREATE TABLE)"
    Write-Host " 3. Telusuri isi tabel (SELECT / cari teks)"
    Write-Host " 4. Optimasi database (OPTIMIZE TABLE)"
    Write-Host " 5. Repair database  (REPAIR TABLE)"
    Write-Host " 6. Cek kondisi tabel (CHECK TABLE - aman, tanpa perubahan)"
    Write-Host " 7. Baris & data terakhir diubah per tabel (COUNT(*) + MAX timestamp)"
    Write-Host " 8. Bandingkan database di server ini (deteksi 'beda database')"
    Write-Host " 0. Keluar"
    $choice = Read-Host "Pilih menu"
    switch ($choice) {
        '1' { Show-Config }
        '2' { Show-Structure }
        '3' { Browse-Table }
        '4' { Run-TableMaintenance -Statement 'OPTIMIZE TABLE' -Label 'OPTIMIZE' }
        '5' { Run-TableMaintenance -Statement 'REPAIR TABLE' -Label 'REPAIR' }
        '6' { Run-TableMaintenance -Statement 'CHECK TABLE' -Label 'CHECK' }
        '7' { Show-RowActivity }
        '8' { Compare-Databases }
        '0' { Write-Host "Selesai." -ForegroundColor Green; exit 0 }
        default { Write-Host "Pilihan tidak dikenal." -ForegroundColor Yellow }
    }
}
