$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$stamp = Get-Date -Format "yyyyMMdd-HHmmss"
$backupDir = "$root\data\backups\$stamp"
New-Item -ItemType Directory -Force -Path $backupDir | Out-Null

# Read DB credentials from wp-config.php without hardcoding secrets
$wpConfig = Get-Content "$root\app\wp-config.php" -Raw
$dbName = [regex]::Match($wpConfig, "define\(\s*'DB_NAME'\s*,\s*'([^']+)'").Groups[1].Value
$dbUser = [regex]::Match($wpConfig, "define\(\s*'DB_USER'\s*,\s*'([^']+)'").Groups[1].Value
$dbPass = [regex]::Match($wpConfig, "define\(\s*'DB_PASSWORD'\s*,\s*'([^']+)'").Groups[1].Value

$sqlPath = "$backupDir\database.sql"
$env:MYSQL_PWD = $dbPass
try {
  & "$root\runtime\mariadb\bin\mariadb-dump.exe" -h 127.0.0.1 -P 3306 -u $dbUser --single-transaction --routines --triggers $dbName | Out-File -FilePath $sqlPath -Encoding utf8
} finally {
  Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
}

if (-not (Test-Path $sqlPath) -or (Get-Item $sqlPath).Length -lt 1024) {
  throw "Database backup verification failed: SQL dump missing or unexpectedly small."
}

$uploadsDir = "$root\app\wp-content\uploads"
$uploadsZip = "$backupDir\uploads.zip"
if (Test-Path $uploadsDir) {
  Compress-Archive -Path "$uploadsDir\*" -DestinationPath $uploadsZip -Force -ErrorAction SilentlyContinue
}

$uploadsZipOut = $null
$uploadsBytes = 0
if (Test-Path $uploadsZip) {
  $uploadsZipOut = $uploadsZip
  $uploadsBytes = (Get-Item $uploadsZip).Length
}

$meta = @{
  timestamp = $stamp
  database_file = $sqlPath
  database_bytes = (Get-Item $sqlPath).Length
  uploads_zip = $uploadsZipOut
  uploads_bytes = $uploadsBytes
}
$meta | ConvertTo-Json | Set-Content "$backupDir\manifest.json" -Encoding utf8
Write-Output "Backup created & verified: $backupDir (DB bytes: $((Get-Item $sqlPath).Length))"
