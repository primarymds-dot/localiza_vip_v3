@echo off
setlocal EnableExtensions EnableDelayedExpansion
chcp 65001 >nul

REM =============================================================================
REM  RECUPERAR SISTEMA MARIADB APENAS
REM  - NAO executa artisan, migrate, seeders, DROP DATABASE
REM  - Preserva: localiza_vip\, ibdata1, .ibd, dados.db, projeto Laravel
REM =============================================================================

set "TS=%date:~-4%%date:~3,2%%date:~0,2%_%time:~0,2%%time:~3,2%%time:~6,2%"
set "TS=%TS: =0%"
set "BACKUP=C:\Users\FERNANDO\Desktop\BACKUP_MARIADB_SISTEMA_%TS%"
set "LOG=%BACKUP%\RECOVERY_MARIADB_LOG.txt"
set "REPORT=%BACKUP%\RECOVERY_MARIADB_REPORT.txt"

set "MYSQL_DATA=C:\xampp\mysql\data"
set "MYSQL_BIN=C:\xampp\mysql\bin"
set "LOCALIZA_VIP_DB=%MYSQL_DATA%\localiza_vip"
set "DADOS_DB=C:\Users\FERNANDO\Desktop\dados.db"

set "INSTALL_DB=%MYSQL_BIN%\mysql_install_db.exe"
set "MYSQL=%MYSQL_BIN%\mysql.exe"
set "MYSQLD=%MYSQL_BIN%\mysqld.exe"
set "MYINI=%MYSQL_BIN%\my.ini"

mkdir "%BACKUP%" 2>nul
echo [%date% %time%] Inicio recuperacao sistema MariaDB > "%LOG%"
echo Backup: %BACKUP% >> "%LOG%"

echo.
echo ============================================================
echo  RECUPERACAO SISTEMA MARIADB (sem artisan / sem migrate)
echo ============================================================
echo.

if not exist "%MYSQL_DATA%" ( echo ERRO: %MYSQL_DATA% nao encontrado. & exit /b 1 )
if not exist "%MYSQL_DATA%\ibdata1" ( echo ERRO: ibdata1 nao encontrado. & exit /b 1 )
if not exist "%INSTALL_DB%" ( echo ERRO: mysql_install_db.exe nao encontrado. & exit /b 1 )

echo === ETAPA 1: BACKUP COMPLETO ===
echo.

echo [1/3] C:\xampp\mysql\data ...
robocopy "%MYSQL_DATA%" "%BACKUP%\mysql_data" /E /R:1 /W:1 /NFL /NDL /NJH /NJS >> "%LOG%" 2>&1

echo [2/3] localiza_vip (pasta do banco) ...
if exist "%LOCALIZA_VIP_DB%" (
    robocopy "%LOCALIZA_VIP_DB%" "%BACKUP%\localiza_vip" /E /R:1 /W:1 /NFL /NDL /NJH /NJS >> "%LOG%" 2>&1
) else (
    echo AVISO: %LOCALIZA_VIP_DB% nao encontrado >> "%LOG%"
)

echo [3/3] dados.db ...
if exist "%DADOS_DB%" (
    mkdir "%BACKUP%\dados_db" 2>nul
    copy /Y "%DADOS_DB%" "%BACKUP%\dados_db\dados.db" >> "%LOG%" 2>&1
) else (
    echo AVISO: dados.db nao encontrado no Desktop >> "%LOG%"
)

if not exist "%BACKUP%\mysql_data\ibdata1" (
    echo ERRO: backup mysql_data falhou.
    exit /b 1
)
echo Backup OK: %BACKUP%
echo.

echo === ETAPA 2: PARAR MARIADB ===
taskkill /F /IM mysqld.exe >> "%LOG%" 2>&1
timeout /t 4 /nobreak >nul

echo === ETAPA 3: RENOMEAR mysql\ para mysql_ANTIGO_%TS% ===
if exist "%MYSQL_DATA%\mysql" (
    robocopy "%MYSQL_DATA%\mysql" "%BACKUP%\mysql_ANTIGO_copia" /E /R:1 /W:1 /NFL /NDL /NJH /NJS >> "%LOG%" 2>&1
    move "%MYSQL_DATA%\mysql" "%MYSQL_DATA%\mysql_ANTIGO_%TS%" >> "%LOG%" 2>&1
    if exist "%MYSQL_DATA%\mysql" (
        echo ERRO: falha ao renomear mysql\
        exit /b 1
    )
    echo Renomeado: mysql_ANTIGO_%TS%
) else (
    echo AVISO: pasta mysql\ ja ausente — seguindo para mysql_install_db
)

echo === ETAPA 4: REMOVER aria_log_control e aria_log.* ===
mkdir "%BACKUP%\aria_logs_removidos" 2>nul
if exist "%MYSQL_DATA%\aria_log_control" (
    copy /Y "%MYSQL_DATA%\aria_log_control" "%BACKUP%\aria_logs_removidos\" >> "%LOG%" 2>&1
    del /F /Q "%MYSQL_DATA%\aria_log_control" >> "%LOG%" 2>&1
    echo Removido: aria_log_control
)
for %%F in ("%MYSQL_DATA%\aria_log.*") do (
    if exist "%%~fF" (
        copy /Y "%%~fF" "%BACKUP%\aria_logs_removidos\" >> "%LOG%" 2>&1
        del /F /Q "%%~fF" >> "%LOG%" 2>&1
        echo Removido: %%~nxF
    )
)

echo.
echo === ETAPA 5: mysql_install_db ===
echo Comando: "%INSTALL_DB%" --datadir="%MYSQL_DATA%"
echo.
"%INSTALL_DB%" --datadir="%MYSQL_DATA%" >> "%LOG%" 2>&1
if errorlevel 1 (
    echo ERRO: mysql_install_db falhou. Veja %LOG%
    exit /b 1
)
echo mysql_install_db concluido.

echo.
echo === ETAPA 6: INICIAR MARIADB ===
start "" /B "%MYSQLD%" --defaults-file="%MYINI%" --standalone

set "READY=0"
for /L %%I in (1,1,45) do (
    timeout /t 2 /nobreak >nul
    "%MYSQL%" -u root -N -e "SELECT 1" >nul 2>&1
    if !errorlevel! equ 0 (
        set "READY=1"
        goto :mariadb_up
    )
)
:mariadb_up

echo. > "%REPORT%"
echo === RELATORIO RECUPERACAO MARIADB === >> "%REPORT%"
echo Data: %date% %time% >> "%REPORT%"
echo Backup: %BACKUP% >> "%REPORT%"
echo mysql_ANTIGO: mysql_ANTIGO_%TS% >> "%REPORT%"
echo Comando: mysql_install_db --datadir=%MYSQL_DATA% >> "%REPORT%"
echo. >> "%REPORT%"

if "%READY%"=="1" (
    echo MariaDB: ONLINE >> "%REPORT%"
    echo. >> "%REPORT%"
    echo --- SHOW DATABASES --- >> "%REPORT%"
    "%MYSQL%" -u root -e "SHOW DATABASES;" >> "%REPORT%" 2>&1
    echo. >> "%REPORT%"
    echo --- localiza_vip existe? --- >> "%REPORT%"
    "%MYSQL%" -u root -N -e "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='localiza_vip';" >> "%REPORT%" 2>&1
    if errorlevel 1 (
        echo localiza_vip: NAO VISIVEL VIA SQL >> "%REPORT%"
    ) else (
        for /f %%X in ('"%MYSQL%" -u root -N -e "SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='localiza_vip';"') do (
            if "%%X"=="1" (
                echo localiza_vip: SIM >> "%REPORT%"
                "%MYSQL%" -u root -e "USE localiza_vip; SHOW TABLES;" >> "%REPORT%" 2>&1
            ) else (
                echo localiza_vip: NAO >> "%REPORT%"
            )
        )
    )
    echo.
    echo ============================================================
    echo  MARIADB RECUPERADO COM SUCESSO
    echo ============================================================
    type "%REPORT%"
) else (
    echo MariaDB: OFFLINE >> "%REPORT%"
    echo Ultimas linhas do mysql_error.log: >> "%REPORT%"
    powershell -NoProfile -Command "Get-Content '%MYSQL_DATA%\mysql_error.log' -Tail 30" >> "%REPORT%" 2>&1
    echo.
    echo ERRO: MariaDB nao iniciou. Veja %REPORT%
    type "%REPORT%"
    exit /b 2
)

copy /Y "%REPORT%" "C:\Users\FERNANDO\Desktop\localiza_vip\storage\logs\RECOVERY_MARIADB_REPORT.txt" >nul 2>&1
echo.
echo Relatorio: %REPORT%
echo Log: %LOG%
echo.
pause
exit /b 0
