@echo off
setlocal EnableExtensions
chcp 65001 >nul
title Recriar banco localiza_vip - Localiza VIP

echo ============================================================
echo  RECRIACAO DO BANCO localiza_vip
echo  Preserva: codigo, .env, storage, dados.db
echo ============================================================
echo.

cd /d "C:\Users\FERNANDO\Desktop\localiza_vip"

where php >nul 2>&1
if errorlevel 1 (
    echo ERRO: PHP nao encontrado no PATH.
    echo Adicione C:\xampp\php ao PATH ou execute pelo XAMPP Shell.
    pause
    exit /b 1
)

php scripts\recriar-banco-localiza-vip.php
set "RC=%ERRORLEVEL%"

echo.
if "%RC%"=="0" (
    echo SUCESSO. Veja storage\logs\RECREATE_RESULT.json
) else (
    echo FALHA codigo %RC%. Veja o log em storage\logs\recriar-banco-*.log
)

echo.
pause
exit /b %RC%
