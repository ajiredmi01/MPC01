# ================================
# ReplikaCluster.ps1 – AUTO AMBIL TOKEN DARI SERVER (TIDAK BISA SALAH LAGI!)
# ================================

$baseUrl = "http://192.168.0.100:8897"

# === FUNGSI: Ambil token otomatis dari file config.php di server ===
function Get-ApiToken {
    try {
        $configUrl = "$baseUrl/config/config.php"
        $content   = Invoke-WebRequest -Uri $configUrl -UseBasicParsing -TimeoutSec 30
        if ($content.StatusCode -eq 200) {
            $raw = $content.Content
            if ($raw -match "define\s*\(\s*'API_TOKEN'\s*,\s*'([a-f0-9]{96})'\s*\)") {
                return $matches[1]
            }
        }
    } catch {
        Write-Host "Gagal ambil token otomatis: $($_.Exception.Message)" -ForegroundColor Red
    }
    return $null
}

# Ambil token otomatis
$token = Get-ApiToken
if (-not $token) {
    Clear-Host
    Write-Host "GAGAL AMBIL TOKEN OTOMATIS!" -ForegroundColor Red
    Write-Host "Pastikan file config/config.php bisa diakses via browser:" -ForegroundColor Yellow
    Write-Host "$baseUrl/config/config.php" -ForegroundColor White
    Write-Host "Atau masukkan token manual (96 karakter):" -ForegroundColor Cyan
    $token = Read-Host "Token"
    if ($token.Length -ne 96 -or $token -notmatch '^[a-f0-9]+$') {
        Write-Host "Token tidak valid!" -ForegroundColor Red
        pause
        exit
    }
}

$apiUrl = "$baseUrl/api/articles.php?action=replika&token=$token"

$ThresholdLow  = 50
$ThresholdHigh = 200
$ThresholdMax  = 800
$PingCount     = 4
$scriptStart   = Get-Date

function Measure-Latency {
    try {
        $ping = Test-Connection -ComputerName 192.168.0.100 -Count $PingCount -ErrorAction Stop
        return [math]::Round(($ping | Measure-Object ResponseTime -Average).Average, 2)
    } catch { return 9999 }
}

function Invoke-Replika {
    try {
        Write-Host "   → Mengirim replika..." -ForegroundColor Cyan
        $response = Invoke-RestMethod -Uri $apiUrl -Method Get -TimeoutSec 180 -ErrorAction Stop

        $pesan = if ($response.articles_replicated -eq 0) { "TIDAK ADA artikel baru" } else { "$($response.articles_replicated) artikel" }
        Write-Host "   REPLIKA BERHASIL! → $pesan dalam $($response.clusters_created) cluster" -ForegroundColor Green
        return $true
    } catch {
        if ($_.Exception.Response) {
            $status = $_.Exception.Response.StatusCode.value__
        } else { $status = "Unknown" }

        if ($status -eq 401) {
            Write-Host "401! Token masih salah. Coba refresh halaman config.php di browser." -ForegroundColor Red
        } elseif ($status -eq 404) {
            Write-Host "404! File api/articles.php tidak ada." -ForegroundColor Red
        } else {
            Write-Host "Error $status - $($_.Exception.Message)" -ForegroundColor Red
        }
        return $false
    }
}

Clear-Host
Write-Host "════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host "   SMART REPLIKA CLUSTER 24/7 (AUTO TOKEN)      " -ForegroundColor Cyan
Write-Host "════════════════════════════════════════════════`n" -ForegroundColor Cyan
Write-Host "Token otomatis: $($token.Substring(0,12))...$($token.Substring(84))" -ForegroundColor Green
Write-Host "URL: $apiUrl`n" -ForegroundColor DarkGray

while ($true) {
    $latency = Measure-Latency
    Write-Host "=== $(Get-Date -Format 'HH:mm:ss') | Latensi: $latency ms ===" -ForegroundColor Cyan

    if ($latency -ge $ThresholdMax) {
        Write-Host "Latensi tinggi → Ditunda 1 menit`n" -ForegroundColor Red
    }
    elseif ($latency -le $ThresholdLow) {
        Write-Host "Mode CEPAT → 3 iterasi`n" -ForegroundColor Green
        1..3 | ForEach-Object {
            Write-Host "   [Iterasi $_/3] " -NoNewline
            Invoke-Replika
            Start-Sleep -Seconds 3
        }
    }
    else {
        Write-Host "Mode NORMAL → 1 iterasi`n" -ForegroundColor Yellow
        Invoke-Replika
    }

    $wait = 60 - (((Get-Date) - $scriptStart).TotalSeconds % 60)
    if ($wait -le 0) { $wait = 60 }
    Write-Host "Menunggu $wait detik...`n" -ForegroundColor DarkGray
    Start-Sleep -Seconds $wait
    $scriptStart = Get-Date
}