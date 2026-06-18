@echo off
setlocal
cd /d "%~dp0.."
set PHP=C:\xampp\php\php.exe
if not exist "%PHP%" set PHP=php

echo === DataCube validation === > storage\app\datacube-test-output.txt
echo PHP: %PHP% >> storage\app\datacube-test-output.txt
"%PHP%" -v >> storage\app\datacube-test-output.txt 2>&1

"%PHP%" artisan config:clear >> storage\app\datacube-test-output.txt 2>&1
echo config:clear exit %ERRORLEVEL% >> storage\app\datacube-test-output.txt

"%PHP%" artisan cache:clear >> storage\app\datacube-test-output.txt 2>&1
echo cache:clear exit %ERRORLEVEL% >> storage\app\datacube-test-output.txt

"%PHP%" scripts\test-datacube-integracao.php MHW8G85 >> storage\app\datacube-test-output.txt 2>&1
echo test exit %ERRORLEVEL% >> storage\app\datacube-test-output.txt

type storage\app\datacube-test-output.txt
