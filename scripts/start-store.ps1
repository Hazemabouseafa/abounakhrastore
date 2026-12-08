$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot

$dbUp = Test-NetConnection -ComputerName 127.0.0.1 -Port 3306 -InformationLevel Quiet -WarningAction SilentlyContinue
if (-not $dbUp) {
  Write-Output "Starting MariaDB on 127.0.0.1:3306..."
  Start-Process -FilePath "$root\runtime\mariadb\bin\mariadbd.exe" `
    -ArgumentList "--defaults-file=`"$root\runtime\mariadb\my.ini`"" `
    -WindowStyle Hidden
  for ($i = 0; $i -lt 30; $i++) {
    Start-Sleep -Milliseconds 500
    if (Test-NetConnection -ComputerName 127.0.0.1 -Port 3306 -InformationLevel Quiet -WarningAction SilentlyContinue) { break }
  }
}

$httpUp = Test-NetConnection -ComputerName 127.0.0.1 -Port 8080 -InformationLevel Quiet -WarningAction SilentlyContinue
if (-not $httpUp) {
  Write-Output "Starting Apache on http://localhost:8080 ..."
  Start-Process -FilePath "$root\runtime\apache\bin\httpd.exe" `
    -ArgumentList "-f `"$root\runtime\apache\conf\httpd-abou-nakhra.conf`"" `
    -WindowStyle Hidden
  for ($i = 0; $i -lt 20; $i++) {
    Start-Sleep -Milliseconds 500
    if (Test-NetConnection -ComputerName 127.0.0.1 -Port 8080 -InformationLevel Quiet -WarningAction SilentlyContinue) { break }
  }
}

Write-Output "Store server status:"
Write-Output "  MariaDB (3306): $(Test-NetConnection -ComputerName 127.0.0.1 -Port 3306 -InformationLevel Quiet -WarningAction SilentlyContinue)"
Write-Output "  Apache  (8080): $(Test-NetConnection -ComputerName 127.0.0.1 -Port 8080 -InformationLevel Quiet -WarningAction SilentlyContinue)"
Write-Output "  URL: http://localhost:8080"
