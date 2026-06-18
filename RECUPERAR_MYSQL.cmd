@echo off
title Recuperar MySQL XAMPP - Localiza VIP
cd /d "%~dp0"

echo.
echo ============================================================
echo  RECUPERACAO MySQL (Aria recovery failed)
echo ============================================================
echo.
echo 1. Abra o XAMPP Control Panel
echo 2. Clique em STOP no MySQL
echo 3. Aguarde parar completamente
echo.
pause

echo.
echo Executando script de recuperacao (PowerShell)...
echo.

powershell -ExecutionPolicy Bypass -File "%~dp0scripts\recuperar-mysql-aria.ps1"
if errorlevel 1 goto falha

echo.
echo Recuperacao concluida. Teste: php artisan serve
pause
exit /b 0

:falha
echo.
echo FALHA na recuperacao. Veja o log em storage\logs\recuperacao-mysql-*.log
pause
exit /b 1
