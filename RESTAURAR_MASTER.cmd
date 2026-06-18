@echo off
title Restaurar acesso Master - Localiza VIP
cd /d "%~dp0"

echo [1/4] Migrations pendentes...
php artisan migrate --force
if errorlevel 1 goto falha

echo.
echo [2/4] Limpar cache de config...
php artisan config:clear

echo.
echo [3/4] Recuperar conta Master...
php artisan app:recover-master --force
if errorlevel 1 goto falha

echo.
echo [4/4] Verificar e gerar relatorio...
php artisan app:verify-master-email
php scripts\restaurar-master-apenas.php
if errorlevel 1 goto falha

echo.
echo Concluido. Relatorio: storage\logs\restauracao-master-report.json
echo ANOTE a senha temporaria exibida acima (ambiente local).
pause
exit /b 0

:falha
echo.
echo FALHA na restauracao. Verifique MySQL e tente novamente.
pause
exit /b 1
