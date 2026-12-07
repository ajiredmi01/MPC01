:: ReplikaCluster.bat

@echo off
setlocal enabledelayedexpansion

echo ============================================================
echo              MODE AMAN TOTAL - DEBUG AKTIF
echo ============================================================
echo CMD TIDAK AKAN MENUTUP OTOMATIS
echo Semua error akan ditampilkan.
echo.

:: --------------------------------------------------------------
:: KONFIGURASI
:: --------------------------------------------------------------
set HOST=192.168.0.100
set PORT=8897
set TOKEN=d9ba8022b039c6f356e64c97f28b46df7b6c094897dd4fc4b05eaff53ff56788e38e7b1f172edaa47ae224c70823a7cb

set LOW_LATENCY=20
set HIGH_LATENCY=100

:: --------------------------------------------------------------
:: LOOP UTAMA
:: --------------------------------------------------------------
:LOOP

echo .
echo .
echo .
echo .
echo .
echo .
echo ---------------------------------------------------------
echo Mengecek latensi ke %HOST%:%PORT%
echo ---------------------------------------------------------

set RAW_LAT=

for /f "tokens=4 delims== " %%A in ('ping -n 1 %HOST% ^| findstr /i "Average Rata"') do (
    set RAW_LAT=%%A
)

:: Jika kosong --- ping gagal total
if "!RAW_LAT!"=="" (
    echo [ERROR] Ping gagal total! Tidak ada nilai latensi.
    timeout /t 5 >nul
    goto LOOP
)

:: Buang karakter "ms" dan koma
set LATENCY=!RAW_LAT:ms=!
set LATENCY=!LATENCY:,=!

echo Latensi terukur: !LATENCY! ms

:: Validasi angka
echo !LATENCY!| findstr /r "^[0-9][0-9]*$" >nul
if errorlevel 1 (
    echo [ERROR] Nilai latensi tidak valid: "!LATENCY!"
    timeout /t 5 >nul
    goto LOOP
)

:: ---------------------------------------------------------
:: MODE REPLIKA BERDASARKAN LATENSI
:: ---------------------------------------------------------
if !LATENCY! LSS %LOW_LATENCY% (
    set ITER=1
    set COUNT=10
    echo Mode: Latensi rendah --- "!ITER!" iterasi x "!COUNT!" artikel
) else if !LATENCY! LEQ %HIGH_LATENCY% (
    set ITER=1
    set COUNT=1
    echo Mode: Latensi tinggi --- "!ITER!" iterasi x "!COUNT!" artikel
) else (
    echo [WARNING] Latensi terlalu tinggi --- tunggu 1 menit
    timeout /t 60 >nul
    goto LOOP
)

echo.
echo ---------------------------------------------------------
echo Mulai replika...
echo ---------------------------------------------------------

set URL=http://%HOST%:%PORT%/articletoken/%TOKEN%?action=replika

:: ---------------------------------------------------------
:: PROSES REPLIKA
:: ---------------------------------------------------------
for /L %%I in (1,1,!ITER!) do (
    echo [Iterasi %%I] Meminta !COUNT! artikel...

    set APIRESP=

    for /f "usebackq delims=" %%R in (`curl -s "!URL!&count=!COUNT!" 2^>nul`) do (
        set APIRESP=%%R
        echo [RESPON] %%R
    )

    :: Curl gagal
    if errorlevel 1 (
        echo [ERROR] CURL gagal menghubungi API.
        timeout /t 5 >nul
        goto LOOP
    )

    :: Token salah
    if "!APIRESP!"=="" goto FIXTOKEN

    echo !APIRESP! | find /i "INVALID" >nul
    if not errorlevel 1 goto FIXTOKEN

    echo !APIRESP! | find /i "UNAUTHORIZED" >nul
    if not errorlevel 1 goto FIXTOKEN

    echo !APIRESP! | find /i "TOKEN_ERROR" >nul
    if not errorlevel 1 goto FIXTOKEN

    echo [OK] Iterasi %%I selesai.
    echo.
)

:: ---------------------------------------------------------
:: HITUNG TOTAL DATA DARI SEMUA FILE CLUSTER BERDASARKAN "id"
:: ---------------------------------------------------------

:: rencanakan hitung data di replika

set "progress="

for /l %%i in (1,1,30) do (
    set "progress=...%%i"
    <nul set /p "=!progress!"
    timeout /t 1 >nul
)

echo.



goto LOOP

:: ---------------------------------------------------------
:: TOKEN SALAH
:: ---------------------------------------------------------
:FIXTOKEN
echo ---------------------------------------------------------
echo [ERROR] TOKEN API TIDAK VALID / EXPIRED
echo ---------------------------------------------------------
echo Respon API di atas menunjukkan error token.
echo.

:INPUTTOKEN
set /p NEWTOKEN=Masukkan token baru: 
if "!NEWTOKEN!"=="" (
    echo Token tidak boleh kosong!
    goto INPUTTOKEN
)

set TOKEN=!NEWTOKEN!
echo Token berhasil diganti.
timeout /t 2 >nul
goto LOOP
