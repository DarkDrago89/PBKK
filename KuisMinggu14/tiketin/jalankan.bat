@echo off
REM ==========================================================
REM  Menjalankan TIKETIN (CodeIgniter 4) di http://localhost:8080
REM ==========================================================
cd /d "%~dp0"
where php >nul 2>nul || (echo [ERROR] PHP tidak ditemukan di PATH. & pause & exit /b 1)
if not exist vendor\autoload.php (
    echo [INFO] Menjalankan composer install...
    call composer install --no-interaction || (echo [ERROR] composer install gagal. & pause & exit /b 1)
)
if not exist .env (
    echo [INFO] Membuat .env...
    echo CI_ENVIRONMENT = development> .env
    echo app.baseURL = 'http://localhost:8080/'>> .env
)
if not exist writable\tiketin.db (
    echo [INFO] Membuat database, akun demo, event, dan transaksi contoh...
    php spark migrate --all
    php spark db:seed DatabaseSeeder
) else (
    php spark migrate --all
)
echo.
echo  TIKETIN berjalan di http://localhost:8080  (tekan Ctrl+C untuk berhenti)
echo  Akun demo: agil@tiketin.test / customer123  ^|  admin@tiketin.test / admin123
echo.
start "" http://localhost:8080
php spark serve --port 8080
