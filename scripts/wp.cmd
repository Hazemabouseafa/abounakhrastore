@echo off
set "PHPRC=%~dp0..\runtime\php"
php -c "%~dp0..\runtime\php\php.ini" "%~dp0..\runtime\bin\wp-cli.phar" --path="%~dp0..\app" %*
