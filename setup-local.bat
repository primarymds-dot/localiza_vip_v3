@echo off
setlocal enabledelayedexpansion

cd /d "%~dp0"

echo ========================================
echo  Localiza VIP - Setup Ambiente Local
echo ========================================
echo.

where php >nul 2>&1
if errorlevel 1 (
    echo [ERRO] PHP nao encontrado no PATH. Instale PHP 8.1+ ou adicione ao PATH.
    exit /b 1
)

where composer >nul 2>&1
if errorlevel 1 (
    echo [AVISO] Composer nao encontrado no PATH. Tentando continuar...
) else (
    echo [1/10] Instalando dependencias PHP...
    composer install --no-interaction
)

if not exist .env (
    echo [2/10] Criando .env a partir de .env.example...
    copy /Y .env.example .env >nul
)

echo [3/10] Configurando .env para desenvolvimento local...
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0setup-local-env.ps1"

echo [4/10] Gerando APP_KEY...
php artisan key:generate --force

echo [5/10] Criando banco de dados localiza_vip...
where mysql >nul 2>&1
if not errorlevel 1 (
    mysql -u root -e "CREATE DATABASE IF NOT EXISTS localiza_vip CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
) else (
    echo [AVISO] MySQL CLI nao encontrado. Crie o banco 'localiza_vip' manualmente se necessario.
)

echo [6/10] Executando migrations e configuracao local...
php artisan app:setup-local

echo [7/10] Instalando dependencias Node e build frontend...
where npm >nul 2>&1
if not errorlevel 1 (
    call npm install
    call npm run build
) else (
    echo [AVISO] npm nao encontrado. Pule esta etapa ou instale Node.js.
)

echo [8/10] Verificando pastas storage e bootstrap/cache...
if not exist storage\framework\cache\data mkdir storage\framework\cache\data
if not exist storage\framework\sessions mkdir storage\framework\sessions
if not exist storage\framework\views mkdir storage\framework\views
if not exist storage\logs mkdir storage\logs
if not exist bootstrap\cache mkdir bootstrap\cache

echo [9/10] Limpando caches finais...
php artisan optimize:clear
php artisan config:clear
php artisan route:clear
php artisan cache:clear
php artisan view:clear

echo [10/10] Diagnostico final...
php artisan app:doctor

echo.
echo ========================================
echo  Setup concluido!
echo ========================================
echo  URL:      http://127.0.0.1:8000
echo  E-mail:   master@gmail.com
echo  Senha:    102030
echo  Role:     Master
echo.
echo  Para iniciar o servidor execute:
echo    php artisan serve --host=127.0.0.1 --port=8000
echo ========================================
echo.

endlocal
