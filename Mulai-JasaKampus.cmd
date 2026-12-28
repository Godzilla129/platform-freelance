@echo off
setlocal
cd /d "%~dp0"
where php.exe >nul 2>nul || (echo Pasang PHP 8.2 atau lebih baru dan tambahkan ke PATH. & pause & exit /b 1)
if not exist var mkdir var
if not exist var\runtime mkdir var\runtime
set "APP_ENV=local"
set "DB_DSN="
set "DB_USER="
set "DB_PASSWORD="
if not exist var\kampus.sqlite (
  php bin\manage.php demo || (pause & exit /b 1)
) else (
  php bin\manage.php init || (pause & exit /b 1)
)
echo Buka http://127.0.0.1:8173 di browser. Tekan Ctrl+C untuk berhenti.
php -d "sys_temp_dir=%CD%\var\runtime" -d "session.save_path=%CD%\var\runtime" -d "upload_tmp_dir=%CD%\var\runtime" -S 127.0.0.1:8173 -t public public/index.php
if errorlevel 1 pause
