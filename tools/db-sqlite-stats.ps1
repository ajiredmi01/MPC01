# tools/db-sqlite-stats.ps1
# =====================================================================
# PEMANTIK (runner) untuk tools/db-sqlite-stats.php
#
# Masalah: php.exe CLI bawaan UwAmp (PHP 5.4) sering tidak memuat
# ekstensi pdo_sqlite karena php.ini CLI berbeda / extension_dir relatif.
#
# Solusi script ini:
#   1. Mencari SEMUA php.exe (UwAmp, wamp64-2, wamp64, xampp) di drive C: & D:
#   2. Memilih yang punya php_pdo_sqlite.dll di folder ext/
#   3. Menjalankan PHP dengan -n (abaikan php.ini) + memuat driver
#      langsung via -d extension_dir / -d extension, plus timezone
#      Asia/Jakarta — jadi tidak tergantung konfigurasi php.ini.
#
# Cara pakai (PowerShell, dari root proyek MPC1):
#   powershell -ExecutionPolicy Bypass -File .\tools\db-sqlite-stats.ps1
#   # atau paksa php tertentu:
#   powershell -ExecutionPolicy Bypass -File .\tools\db-sqlite-stats.ps1 -PhpPath "D:\...\php.exe"
# =====================================================================

param(
    [string]$PhpPath = ""
)

$ErrorActionPreference = 'Continue'
try { [Console]::OutputEncoding = [System.Text.Encoding]::UTF8 } catch {}

$root   = Split-Path -Parent $PSScriptRoot
$script = Join-Path $PSScriptRoot 'db-sqlite-stats.php'

if (-not (Test-Path $script)) {
    Write-Host "[X] File tidak ditemukan: $script" -ForegroundColor Red
    exit 1
}

# --- kumpulkan kandidat php.exe ---
$phps = @()
if ($PhpPath -and (Test-Path $PhpPath)) {
    $phps += Get-Item $PhpPath
}
$searchRoots = @(
    "D:\_titip_pa_kaji\wamp64-2\bin\php",
    "D:\_titip_pa_kaji\UwAmp\bin\php",
    "D:\wamp64\bin\php", "D:\wamp\bin\php",
    "C:\wamp64\bin\php", "C:\wamp\bin\php",
    "C:\UwAmp\bin\php",
    "C:\xampp\php"
)
foreach ($r in $searchRoots) {
    if (Test-Path $r) {
        $phps += Get-ChildItem -Path $r -Filter "php.exe" -Recurse -ErrorAction SilentlyContinue
    }
}
# fallback: php di PATH
$cmd = Get-Command php.exe -ErrorAction SilentlyContinue
if ($cmd) { $phps += Get-Item $cmd.Source }

if ($phps.Count -eq 0) {
    Write-Host "[X] Tidak ada php.exe ditemukan. Gunakan parameter -PhpPath." -ForegroundColor Red
    exit 1
}

# --- coba satu per satu: harus punya php_pdo_sqlite.dll ---
foreach ($p in $phps) {
    $php    = $p.FullName
    $extDir = Join-Path (Split-Path -Parent $php) 'ext'

    if (-not (Test-Path (Join-Path $extDir 'php_pdo_sqlite.dll'))) {
        Write-Host "[skip] $php  (php_pdo_sqlite.dll tidak ada di $extDir)" -ForegroundColor DarkGray
        continue
    }

    Write-Host ""
    Write-Host "[coba] $php" -ForegroundColor Cyan

    & $php -n `
        -d "extension_dir=$extDir" `
        -d "extension=php_pdo.dll" `
        -d "extension=php_pdo_sqlite.dll" `
        -d "date.timezone=Asia/Jakarta" `
        $script

    if ($LASTEXITCODE -eq 0) {
        Write-Host ""
        Write-Host "[OK] Berhasil dengan: $php" -ForegroundColor Green
        exit 0
    }
    Write-Host "[gagal] $php keluar dengan kode $LASTEXITCODE — mencoba kandidat berikutnya..." -ForegroundColor Yellow
}

Write-Host ""
Write-Host "[X] Tidak ada php.exe yang bisa memuat pdo_sqlite." -ForegroundColor Red
Write-Host "    Alternatif: periksa folder ext/ php Anda, atau jalankan dengan -PhpPath." -ForegroundColor Yellow
exit 1
