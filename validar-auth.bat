@echo off
cd /d "%~dp0"

echo ============================================
echo  Validacao de autenticacao - Localiza VIP
echo  master@gmail.com / 102030
echo ============================================
echo.

where php >nul 2>&1
if errorlevel 1 (
    echo [ERRO] PHP nao encontrado no PATH.
    pause
    exit /b 1
)

echo [1/3] Criando roles, permissoes e usuario master...
php artisan app:fix-master-roles
if errorlevel 1 (
    echo [ERRO] Falha ao garantir usuario master.
    pause
    exit /b 1
)

echo.
echo [2/3] Testando fluxo de autenticacao...
php scripts\test-auth-flow.php
if errorlevel 1 (
    echo [ERRO] Falha no fluxo de autenticacao.
    pause
    exit /b 1
)

echo.
echo [3/3] Executando testes PHPUnit...
php artisan test --filter=MasterAuthenticationTest
if errorlevel 1 (
    echo [ERRO] Testes PHPUnit falharam.
    pause
    exit /b 1
)

echo.
echo ============================================
echo  TODOS OS TESTES PASSARAM
echo  Login: master@gmail.com / 102030
echo ============================================
pause
