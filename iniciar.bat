@echo off
cd /d "%~dp0"

echo Localiza VIP - Iniciando projeto...
echo.

where php >nul 2>&1
if errorlevel 1 (
    echo [ERRO] PHP nao encontrado. Instale PHP 8.1+ e adicione ao PATH.
    pause
    exit /b 1
)

if not exist vendor (
    echo Instalando dependencias...
    composer install --no-interaction
)

if not exist .env (
    copy /Y .env.example .env >nul
    powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0setup-local-env.ps1"
    php artisan key:generate --force
)

where mysql >nul 2>&1
if not errorlevel 1 (
    mysql -u root -e "CREATE DATABASE IF NOT EXISTS localiza_vip CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>nul
)

php artisan app:setup-local 2>nul
if errorlevel 1 (
    echo.
    echo [AVISO] Setup do banco falhou. Verifique se MySQL esta rodando.
    echo Execute manualmente: php artisan app:setup-local
    echo.
)

php artisan app:fix-master-roles 2>nul

php artisan optimize:clear >nul 2>&1

echo.
echo Servidor: http://127.0.0.1:8000
echo Login: master@gmail.com / 102030
echo.
php artisan serve --host=127.0.0.1 --port=8000
