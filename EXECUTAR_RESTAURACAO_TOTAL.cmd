@echo off
title Restauracao TOTAL - Localiza VIP + Cursor
echo ========================================
echo  RESTAURACAO TOTAL AUTORIZADA
echo  Localiza VIP + Correcao Cursor
echo ========================================
echo.
echo Opcao 1 - Com elevacao Admin (recomendado):
echo   Duplo clique em EXECUTAR_RESTAURACAO_TOTAL.vbs
echo.
echo Opcao 2 - PowerShell Admin manual:
echo   powershell -ExecutionPolicy Bypass -File "%~dp0EXECUTAR_RESTAURACAO_TOTAL.ps1"
echo.
choice /C 12 /M "Escolha 1=VBS Admin ou 2=PowerShell aqui"
if errorlevel 2 goto ps
if errorlevel 1 goto vbs
:vbs
wscript "%~dp0EXECUTAR_RESTAURACAO_TOTAL.vbs"
goto end
:ps
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0EXECUTAR_RESTAURACAO_TOTAL.ps1"
:end
