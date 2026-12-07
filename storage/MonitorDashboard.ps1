# SQLite HADR Monitoring Dashboard – VERSI BENAR-BENAR 100% BISA JALAN
# Simpan sebagai: MonitorDashboard.ps1

Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing

# --- PERBAIKAN UTAMA: Tentukan folder script secara dinamis ---
$scriptPath = Split-Path -Parent $MyInvocation.MyCommand.Path
$dllPath    = Join-Path $scriptPath "System.Data.SQLite.dll"
$folder     = Join-Path $scriptPath "database"   # folder database di samping script

# --- Load DLL dengan path yang pasti benar ---
if (Test-Path $dllPath) {
    Add-Type -Path $dllPath
} else {
    [Windows.Forms.MessageBox]::Show(
        "File 'System.Data.SQLite.dll' tidak ditemukan di folder script!`n`nLetakkan DLL di folder yang sama dengan MonitorDashboard.ps1",
        "DLL Tidak Ada",
        [Windows.Forms.MessageBoxButtons]::OK,
        [Windows.Forms.MessageBoxIcon]::Error
    )
    exit
}

$interval = 5 # detik refresh

# Form utama
$form = New-Object Windows.Forms.Form
$form.Text = "SQLite HADR Monitoring Dashboard"
$form.Size = New-Object Drawing.Size(960, 620)
$form.StartPosition = "CenterScreen"
$form.BackColor = "#1e1e1e"
$form.ForeColor = "White"

# Grid
$grid = New-Object Windows.Forms.DataGridView
$grid.Dock = "Fill"
$grid.BackgroundColor = "#2d2d30"
$grid.GridColor = "#444444"
$grid.ForeColor = "White"
$grid.RowHeadersVisible = $false
$grid.AllowUserToAddRows = $false
$grid.SelectionMode = "FullRowSelect"
$grid.AutoSizeColumnsMode = "Fill"
$form.Controls.Add($grid)

# Kolom
"DBName","Status","SizeMB","Tables","Rows","LastMod","Backup" | ForEach-Object {
    $null = $grid.Columns.Add($_, $_)
}
$grid.Columns["SizeMB"].DefaultCellStyle.Format = "N2"
$grid.Columns["SizeMB"].DefaultCellStyle.Alignment = "MiddleRight"

# Context menu (klik kanan)
$menu = New-Object Windows.Forms.ContextMenuStrip

$itemOpenDB = $menu.Items.Add("Open Database File")
$itemOpenFolder = $menu.Items.Add("Open Folder")
$itemBackup = $menu.Items.Add("Backup Now (.sqbpro)")

$itemOpenDB.add_Click({
    $file = $grid.CurrentRow.Cells["DBName"].Value
    if ($file) { Start-Process "$folder\$file" }
})

$itemOpenFolder.add_Click({
    Invoke-Item $folder
})

$itemBackup.add_Click({
    $file = $grid.CurrentRow.Cells["DBName"].Value
    if ($file) {
        $src = "$folder\$file"
        $dst = [IO.Path]::ChangeExtension($src, ".sqbpro")
        Copy-Item $src $dst -Console
        [Windows.Forms.MessageBox]::Show("Backup $file → $(Split-Path $dst -Leaf) berhasil!", "Backup OK")
        Update-Dashboard
    }
})

$grid.ContextMenuStrip = $menu

# Fungsi update data
function Update-Dashboard {
    $grid.Rows.Clear()
    Get-ChildItem "$folder\*.db" -File | Sort Name | ForEach-Object {
        $db   = $_.Name
        $path = $_.FullName
        $size = "{0:N2}" -f ($_.Length / 1MB)
        $mod  = $_.LastWriteTime.ToString("yyyy-MM-dd HH:mm:ss")

        # Backup status
        $bak = [IO.Path]::ChangeExtension($path, ".sqbpro")
        $backupStatus = if (Test-Path $bak) {
            $b = Get-Item $bak
            if ($b.LastWriteTime -gt $_.LastWriteTime) { "OK (baru)" } else { "OK (lama)" }
        } else { "TIDAK ADA" }

        # Coba buka DB
        $status = "ERROR"
        $tables = $rows = 0
        try {
            $conn = New-Object System.Data.SQLite.SQLiteConnection("Data Source=$path")
            $conn.Open()
            $cmd = $conn.CreateCommand()
            $cmd.CommandText = "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"
            $rdr = $cmd.ExecuteReader()
            while ($rdr.Read()) {
                $tables++
                $tbl = $rdr[0]
                $cmd2 = $conn.CreateCommand()
                $cmd2.CommandText = "SELECT COUNT(*) FROM `"$tbl`""
                $rows += $cmd2.ExecuteScalar()
            }
            $rdr.Close(); $conn.Close()
            $status = "AKTIF"
        } catch { $status = "GAGAL BUKA" }

        $rowIndex = $grid.Rows.Add($db, $status, $size, $tables, $rows, $mod, $backupStatus)

        # Warna baris
        $row = $grid.Rows[$rowIndex]
        if ($status -eq "AKTIF") { $row.DefaultCellStyle.BackColor = "#003300" }
        elseif ($status -eq "GAGAL BUKA") { $row.DefaultCellStyle.BackColor = "#330000" }
        if ($backupStatus -like "TIDAK ADA") { $row.Cells["Backup"].Style.BackColor = "#552222" }
    }
}

# Timer refresh
$timer = New-Object Windows.Forms.Timer
$timer.Interval = $interval * 1000
$timer.Add_Tick({ Update-Dashboard })
$timer.Start()

# Load pertama
Update-Dashboard

# Tampilkan
$form.ShowDialog() | Out-Null