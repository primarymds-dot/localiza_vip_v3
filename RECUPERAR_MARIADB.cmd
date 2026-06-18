@echo off
chcp 65001 >nul
title Recuperar MariaDB - sem apagar nada

cd /d "C:\Users\FERNANDO\Desktop\localiza_vip"

echo ============================================================
echo  RECUPERAR MARIADB
echo  - Nao apaga localiza_vip, ibdata1, .ibd, dados.db
echo  - Nao altera codigo Laravel, rotas, .env
echo  - Nao executa artisan / migrate
echo ============================================================
echo.

if exist "C:\xampp\php\php.exe" (
    C:\xampp\php\php.exe scripts\recuperar-mariadb-sistema.php
) else (
    php scripts\recuperar-mariadb-sistema.php
)

set RC=%ERRORLEVEL%
echo.
if %RC%==0 (
    echo SUCESSO - MariaDB recuperado. Veja storage\logs\RECOVERY_MARIADB_REPORT.txt
) else (
    echo FALHA codigo %RC% - veja storage\logs\recuperar-mariadb-*.log
)
pause
exit /b %RC%
