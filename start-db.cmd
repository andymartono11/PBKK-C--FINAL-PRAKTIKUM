@echo off
cd /d "%~dp0"
if not exist writable\mysql\mysql (
  "C:\xampp\mysql\bin\mysql_install_db.exe" --datadir="%CD%\writable\mysql" --port=3314
  if errorlevel 1 exit /b 1
)
"C:\xampp\mysql\bin\mysqld.exe" --no-defaults --datadir="%CD%\writable\mysql" --port=3314 --bind-address=127.0.0.1 --console
