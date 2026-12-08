$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$env:PHPRC = "$root\runtime\php"
& php -c "$root\runtime\php\php.ini" "$root\runtime\bin\wp-cli.phar" --path="$root\app" @args
