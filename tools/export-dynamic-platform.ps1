param(
    [string]$Output = "",
    [string]$MysqlBin = ""
)

$ErrorActionPreference = "Stop"

$root = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $root ".env"
if (-not (Test-Path $envFile)) { throw ".env tidak ditemukan di $root" }

$cfg = @{}
foreach ($line in Get-Content $envFile) {
    if ($line -match '^\s*([A-Z0-9_]+)\s*=\s*(.*?)\s*$') {
        $v = $Matches[2]
        if ($v.Length -ge 2 -and (($v.StartsWith('"') -and $v.EndsWith('"')) -or ($v.StartsWith("'") -and $v.EndsWith("'")))) {
            $v = $v.Substring(1, $v.Length - 2)
        }
        $cfg[$Matches[1]] = $v
    }
}

$dbHost = "127.0.0.1"; if ($cfg["DB_HOST"]) { $dbHost = $cfg["DB_HOST"] }
$dbPort = "3306";      if ($cfg["DB_PORT"]) { $dbPort = $cfg["DB_PORT"] }
$dbName = $cfg["DB_DATABASE"]
$dbUser = "root";      if ($cfg["DB_USERNAME"]) { $dbUser = $cfg["DB_USERNAME"] }
$dbPass = "";          if ($cfg["DB_PASSWORD"]) { $dbPass = $cfg["DB_PASSWORD"] }
if (-not $dbName) { throw "DB_DATABASE kosong di .env" }

function Find-Bin([string]$name) {
    if ($MysqlBin) {
        $p = Join-Path $MysqlBin "$name.exe"
        if (Test-Path $p) { return $p }
    }
    $cmd = Get-Command $name -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }
    $patterns = @(
        "C:\xampp\mysql\bin\$name.exe",
        "C:\laragon\bin\mysql\*\bin\$name.exe",
        "C:\wamp64\bin\mysql\*\bin\$name.exe",
        "C:\wamp64\bin\mariadb\*\bin\$name.exe",
        "C:\Program Files\MySQL\*\bin\$name.exe",
        "C:\Program Files\MariaDB*\bin\$name.exe"
    )
    foreach ($pat in $patterns) {
        $hit = Get-ChildItem -Path $pat -ErrorAction SilentlyContinue | Select-Object -First 1
        if ($hit) { return $hit.FullName }
    }
    return $null
}

$dump  = Find-Bin "mysqldump"
$mysql = Find-Bin "mysql"
if (-not $dump) { throw "mysqldump tidak ditemukan. Jalankan ulang dengan -MysqlBin 'C:\path\ke\mysql\bin'" }

$tables = @(
    "applications",
    "app_assets",
    "app_brandings",
    "app_component_definitions",
    "app_data_sources",
    "app_themes",
    "app_theme_versions",
    "app_templates",
    "app_template_versions",
    "app_layouts",
    "app_layout_versions",
    "app_navigation_menus",
    "app_platform_configs",
    "app_config_publications"
)

if (-not $Output) { $Output = Join-Path $root "storage\app\dp-export.sql" }

Write-Host "Database lokal : $dbName ($dbUser@${dbHost}:$dbPort)" -ForegroundColor Cyan
Write-Host "mysqldump      : $dump" -ForegroundColor Cyan

$env:MYSQL_PWD = $dbPass
try {
    if ($mysql) {
        $parts = $tables | ForEach-Object { "SELECT '$_' AS t, COUNT(*) AS n FROM ``$_``" }
        $sql = ($parts -join " UNION ALL ") + ";"
        Write-Host ""
        Write-Host "Jumlah baris di lokal:" -ForegroundColor Cyan
        & $mysql "--host=$dbHost" "--port=$dbPort" "--user=$dbUser" -N -e $sql $dbName
        if ($LASTEXITCODE -ne 0) { throw "Gagal membaca jumlah baris (cek nama tabel / koneksi)." }
    }

    $dumpArgs = @(
        "--host=$dbHost",
        "--port=$dbPort",
        "--user=$dbUser",
        "--no-create-info",
        "--complete-insert",
        "--skip-triggers",
        "--hex-blob",
        "--single-transaction",
        "--default-character-set=utf8mb4",
        "--result-file=$Output"
    )
    $ver = (& $dump --version) -join " "
    if ($ver -notmatch "MariaDB" -and $ver -match "Ver 8") { $dumpArgs += "--column-statistics=0" }
    $dumpArgs += $dbName
    $dumpArgs += $tables

    & $dump @dumpArgs
    if ($LASTEXITCODE -ne 0) { throw "mysqldump gagal (exit $LASTEXITCODE)." }
}
finally {
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
}

$size = [math]::Round((Get-Item $Output).Length / 1KB, 1)
Write-Host ""
Write-Host "Selesai: $Output ($size KB)" -ForegroundColor Green
Write-Host "Kirim ke server:" -ForegroundColor Yellow
Write-Host "  scp `"$Output`" kodingin@kodinginyuk.my.id:/home/kodingin/dp-export.sql"