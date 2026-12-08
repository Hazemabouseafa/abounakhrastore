$ErrorActionPreference = 'SilentlyContinue'
$root = Split-Path -Parent $PSScriptRoot

$httpdPidFile = "$root\runtime\logs\httpd.pid"
if (Test-Path $httpdPidFile) {
  $httpdPid = (Get-Content $httpdPidFile -Raw).Trim()
  if ($httpdPid) {
    Stop-Process -Id ([int]$httpdPid) -Force -ErrorAction SilentlyContinue
  }
}
Get-Process httpd -ErrorAction SilentlyContinue | Where-Object { $_.Path -like "$root*" } | Stop-Process -Force

$dbPidFile = "$root\runtime\logs\mariadb.pid"
if (Test-Path $dbPidFile) {
  & "$root\runtime\mariadb\bin\mariadb-admin.exe" -h 127.0.0.1 -P 3306 -u root shutdown 2>$null
  Start-Sleep -Seconds 2
}
Get-Process mariadbd -ErrorAction SilentlyContinue | Where-Object { $_.Path -like "$root*" } | Stop-Process -Force

Write-Output "Abou Nakhra Store local services stopped."
