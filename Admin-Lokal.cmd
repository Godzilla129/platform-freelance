@echo off
setlocal
cd /d "%~dp0"
set "APP_ENV=local"
set "DB_DSN="
set "DB_USER="
set "DB_PASSWORD="
echo Khusus database lokal. Pastikan akun tersebut milik kamu.
if not exist var\kampus.sqlite (echo Jalankan Mulai-JasaKampus.cmd terlebih dahulu. & pause & exit /b 1)
php bin\manage.php admin
pause
