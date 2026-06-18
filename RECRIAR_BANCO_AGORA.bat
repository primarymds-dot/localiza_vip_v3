@echo off
setlocal EnableExtensions
chcp 65001 >nul
title Recriar banco localiza_vip

cd /d "C:\Users\FERNANDO\Desktop\localiza_vip"
set "LOG=storage\logs\EXECUCAO_RECRIAR_BANCO.log"

echo [%date% %time%] Inicio > "%LOG%"
echo. >> "%LOG%"

if exist "C:\xampp\php\php.exe" (
    C:\xampp\php\php.exe scripts\recriar-banco-localiza-vip.php >> "%LOG%" 2>&1
) else (
    php scripts\recriar-banco-localiza-vip.php >> "%LOG%" 2>&1
)

set RC=%ERRORLEVEL%
echo. >> "%LOG%"
echo EXIT_CODE=%RC% >> "%LOG%"

type "%LOG%"
echo.
if %RC%==0 (
    echo SUCESSO - veja storage\logs\RECREATE_RESULT.json
) else (
    echo FALHA codigo %RC% - veja %LOG%
)
pause
exit /b %RC%
