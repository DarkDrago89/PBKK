@echo off
REM Menjalankan Laravel Hello World di http://localhost:8000
cd /d "%~dp0"
where php >nul 2>nul || (echo [ERROR] PHP tidak ditemukan di PATH. & pause & exit /b 1)
where composer >nul 2>nul || (echo [ERROR] Composer tidak ditemukan di PATH. & pause & exit /b 1)

if not exist vendor\autoload.php (
    echo [INFO] Menjalankan composer install...
    call composer install --no-interaction || (echo [ERROR] composer install gagal. & pause & exit /b 1)
)
if not exist .env (
    echo [INFO] Membuat .env dan APP_KEY...
    copy .env.example .env >nul
    php artisan key:generate --ansi
)
if not exist database\database.sqlite (
    echo [INFO] Membuat database SQLite dan menjalankan migrasi...
    type nul > database\database.sqlite
    php artisan migrate --force --ansi
)

echo.
echo  Aplikasi berjalan di http://localhost:8000  (tekan Ctrl+C untuk berhenti)
echo    - http://localhost:8000/hello
echo    - http://localhost:8000/hello-world
echo    - http://localhost:8000/hello/Agil
echo.
start "" http://localhost:8000/hello-world
php artisan serve --port=8000
