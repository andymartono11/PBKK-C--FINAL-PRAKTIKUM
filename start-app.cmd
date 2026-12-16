@echo off
cd /d "%~dp0"
if not exist .env copy .env.example .env
if not exist writable\cache mkdir writable\cache
if not exist writable\logs mkdir writable\logs
if not exist writable\session mkdir writable\session
if not exist writable\debugbar mkdir writable\debugbar
if not exist writable\uploads mkdir writable\uploads
if not exist img mkdir img
"C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -P 3314 -u root < schema.sql
if errorlevel 1 exit /b 1
"C:\xampp\php\php.exe" -d extension=intl spark migrate
if errorlevel 1 exit /b 1
"C:\xampp\php\php.exe" -d extension=intl spark db:seed DemoSeeder
if errorlevel 1 exit /b 1
"C:\xampp\php\php.exe" -d extension=intl -S 127.0.0.1:8094 -t public vendor/codeigniter4/framework/system/rewrite.php
