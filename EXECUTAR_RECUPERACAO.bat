@echo off
setlocal EnableExtensions EnableDelayedExpansion
chcp 65001 >nul

REM ============================================================
REM  RECUPERACAO MARIADB - Localiza VIP
REM  - Backup completo ANTES de qualquer alteracao
REM  - Reparo Aria (aria_log + aria_chk) SEM tocar localiza_vip
REM  - NAO usa: mysql_install_db, DROP DATABASE, migrate:fresh
REM ============================================================

set "TS=%date:~-4%%date:~3,2%%date:~0,2%_%time:~0,2%%time:~3,2%%time:~6,2%"
set "TS=%TS: =0%"
set "BACKUP=C:\Users\FERNANDO\Desktop\BACKUP_LOCALIZA_VIP_%TS%"
set "LOG=%BACKUP%\RECOVERY_LOG.txt"
set "MYSQL_DATA=C:\xampp\mysql\data"
set "MYSQL_BIN=C:\xampp\mysql\bin"

echo [%date% %time%] Iniciando recuperacao > "%LOG%"
echo Backup: %BACKUP% >> "%LOG%"
mkdir "%BACKUP%" 2>nul
mkdir "%BACKUP%\projeto" 2>nul
mkdir "%BACKUP%\storage" 2>nul
mkdir "%BACKUP%\database" 2>nul
mkdir "%BACKUP%\dados_db" 2>nul
mkdir "%BACKUP%\mysql_data" 2>nul
mkdir "%BACKUP%\aria_logs_antes_reparo" 2>nul

echo.
echo === ETAPA 1: BACKUP (pode demorar) ===
echo.

echo [1/5] Projeto Laravel...
robocopy "C:\Users\FERNANDO\Desktop\localiza_vip" "%BACKUP%\projeto" /E /XD node_modules vendor .git /R:1 /W:1 /NFL /NDL /NJH /NJS >> "%LOG%" 2>&1

echo [2/5] storage...
robocopy "C:\Users\FERNANDO\Desktop\localiza_vip\storage" "%BACKUP%\storage" /E /R:1 /W:1 /NFL /NDL /NJH /NJS >> "%LOG%" 2>&1

echo [3/5] database...
robocopy "C:\Users\FERNANDO\Desktop\localiza_vip\database" "%BACKUP%\database" /E /R:1 /W:1 /NFL /NDL /NJH /NJS >> "%LOG%" 2>&1

echo [4/5] dados.db...
if exist "C:\Users\FERNANDO\Desktop\dados.db" (
    copy /Y "C:\Users\FERNANDO\Desktop\dados.db" "%BACKUP%\dados_db\dados.db" >> "%LOG%" 2>&1
) else (
    echo AVISO: dados.db nao encontrado no Desktop >> "%LOG%"
)

echo [5/5] mysql\data (CRITICO - aguarde)...
robocopy "%MYSQL_DATA%" "%BACKUP%\mysql_data" /E /R:1 /W:1 /NFL /NDL /NJH /NJS >> "%LOG%" 2>&1

if not exist "%BACKUP%\mysql_data\ibdata1" (
    echo ERRO: Backup mysql_data incompleto. Abortando.
    echo ERRO: Backup mysql_data incompleto >> "%LOG%"
    pause
    exit /b 1
)

echo Backup concluido: %BACKUP%
echo.

echo === ETAPA 2: DIAGNOSTICO ===
echo.
echo --- Arquivos criticos --- >> "%LOG%"
for %%F in (
    "%MYSQL_DATA%\localiza_vip\users.ibd"
    "%MYSQL_DATA%\localiza_vip\configuracoes.ibd"
    "%MYSQL_DATA%\localiza_vip\modulos.ibd"
    "%MYSQL_DATA%\localiza_vip\planos.ibd"
    "%MYSQL_DATA%\ibdata1"
    "%MYSQL_DATA%\mysql\plugin.MAD"
    "%MYSQL_DATA%\mysql\plugin.MAI"
) do (
    if exist %%F (
        dir %%F >> "%LOG%" 2>&1
        dir %%F
    ) else (
        echo AUSENTE: %%F >> "%LOG%"
        echo AUSENTE: %%F
    )
)

echo. >> "%LOG%"
echo --- Ultimas linhas mysql_error.log --- >> "%LOG%"
powershell -NoProfile -Command "Get-Content -Path '%MYSQL_DATA%\mysql_error.log' -Tail 30" >> "%LOG%" 2>&1

echo.
echo === ETAPA 3: REPARO ARIA (sem tocar localiza_vip) ===
echo.

echo Parando mysqld...
taskkill /F /IM mysqld.exe >> "%LOG%" 2>&1
timeout /t 3 /nobreak >nul

echo Backup e remocao dos aria_log...
for %%A in ("%MYSQL_DATA%\aria_log_control" "%MYSQL_DATA%\aria_log.*") do (
    if exist %%~A (
        copy /Y "%%~A" "%BACKUP%\aria_logs_antes_reparo\" >> "%LOG%" 2>&1
        del /F /Q "%%~A" >> "%LOG%" 2>&1
        echo Removido apos backup: %%~A >> "%LOG%"
    )
)

echo Executando aria_chk -r em tabelas Aria do mysql...
for %%M in ("%MYSQL_DATA%\mysql\*.MAD") do (
    echo aria_chk -r %%~M >> "%LOG%"
    "%MYSQL_BIN%\aria_chk.exe" -r "%%~M" >> "%LOG%" 2>&1
)

echo.
echo Iniciando MariaDB...
start "" /B "%MYSQL_BIN%\mysqld.exe" --defaults-file="%MYSQL_BIN%\my.ini" --standalone
echo Aguardando MySQL (ate 90s)...
set "READY=0"
for /L %%I in (1,1,45) do (
    timeout /t 2 /nobreak >nul
    "%MYSQL_BIN%\mysql.exe" -u root -N -e "SELECT 1" >nul 2>&1
    if !errorlevel! equ 0 (
        set "READY=1"
        goto :mysql_up
    )
)
:mysql_up

echo. >> "%LOG%"
if "%READY%"=="1" (
    echo MySQL ONLINE >> "%LOG%"
    echo.
    echo === ETAPA 4: VALIDACAO SQL ===
    echo.
    "%MYSQL_BIN%\mysql.exe" -u root -e "SHOW DATABASES;"
    "%MYSQL_BIN%\mysql.exe" -u root -e "USE localiza_vip; SHOW TABLES;"
    "%MYSQL_BIN%\mysql.exe" -u root -e "USE localiza_vip; SELECT COUNT(*) AS users FROM users;"
    "%MYSQL_BIN%\mysql.exe" -u root -e "USE localiza_vip; SELECT COUNT(*) AS configuracoes FROM configuracoes;"
    "%MYSQL_BIN%\mysql.exe" -u root -e "USE localiza_vip; SELECT COUNT(*) AS modulos FROM modulos;"
    "%MYSQL_BIN%\mysql.exe" -u root -e "USE localiza_vip; SELECT COUNT(*) AS planos FROM planos;"
) else (
    echo MySQL NAO SUBIU >> "%LOG%"
    echo ERRO: MySQL nao respondeu. Veja mysql_error.log
    powershell -NoProfile -Command "Get-Content -Path '%MYSQL_DATA%\mysql_error.log' -Tail 40"
)

echo.
echo Log completo: %LOG%
echo Backup em: %BACKUP%
echo.
pause
endlocal
