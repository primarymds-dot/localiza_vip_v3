@echo off
chcp 65001 >nul
title Restaurar MariaDB do backup XAMPP

cd /d "C:\Users\FERNANDO\Desktop\localiza_vip"

echo ============================================================
echo  BACKUP do estado atual + RESTAURAR mysql do XAMPP
echo  Nao apaga localiza_vip, ibdata1, dados.db nem codigo
echo ============================================================
echo.

if exist "C:\xampp\php\php.exe" (
    C:\xampp\php\php.exe scripts\restaurar-mariadb-do-backup.php
) else (
    php scripts\restaurar-mariadb-do-backup.php
)

set RC=%ERRORLEVEL%
echo.
if %RC%==0 (
    echo OK - MariaDB restaurado. Rode: php artisan serve
) else (
    echo FALHA %RC% - veja storage\logs\RESTAURAR_MARIADB_REPORT.txt
)
pause
exit /b %RC%
