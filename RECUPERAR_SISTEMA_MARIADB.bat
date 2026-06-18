@echo off
setlocal EnableExtensions EnableDelayedExpansion
chcp 65001 >nul

REM =============================================================================
REM  RECRIAR SISTEMA MARIADB — PRESERVAR localiza_vip INTEGRALMENTE
REM  Proibido: DROP DATABASE, migrate:fresh, db:wipe, initialize, apagar .ibd
REM  Proibido: alterar codigo Laravel, alterar dados.db
REM  Proibido: migrations, seeders, comandos Laravel neste script
REM =============================================================================

set "TS=%date:~-4%%date:~3,2%%date:~0,2%_%time:~0,2%%time:~3,2%%time:~6,2%"
set "TS=%TS: =0%"
set "BACKUP=C:\Users\FERNANDO\Desktop\BACKUP_LOCALIZA_VIP_SISTEMA_%TS%"
set "LOG=%BACKUP%\RECOVERY_SISTEMA_LOG.txt"
set "REPORT=%BACKUP%\RECOVERY_SISTEMA_REPORT.txt"

set "MYSQL_DATA=C:\xampp\mysql\data"
set "MYSQL_BIN=C:\xampp\mysql\bin"
set "LOCALIZA_VIP=%MYSQL_DATA%\localiza_vip"
set "PROJETO=C:\Users\FERNANDO\Desktop\localiza_vip"
set "DADOS_DB=C:\Users\FERNANDO\Desktop\dados.db"

set "INSTALL_DB=%MYSQL_BIN%\mysql_install_db.exe"
set "MYSQL=%MYSQL_BIN%\mysql.exe"
set "MYSQLD=%MYSQL_BIN%\mysqld.exe"
set "MYINI=%MYSQL_BIN%\my.ini"
set "SIZES_SCRIPT=%PROJETO%\_mysql_sizes_check.ps1"
set "SIZES_BEFORE=%BACKUP%\SIZES_BEFORE.csv"
set "SIZES_AFTER=%BACKUP%\SIZES_AFTER.csv"
set "SIZES_ALERT=%BACKUP%\SIZES_COMPARISON.txt"
set "INSTALL_CMD=%INSTALL_DB% --datadir=%MYSQL_DATA%"

mkdir "%BACKUP%" 2>nul
echo [%date% %time%] Inicio recuperacao sistema MariaDB > "%LOG%"
echo Backup: %BACKUP% >> "%LOG%"

echo.
echo ============================================================
echo  RECUPERACAO SISTEMA MARIADB — Localiza VIP preservado
echo ============================================================
echo.

if not exist "%LOCALIZA_VIP%" ( echo ERRO: localiza_vip nao encontrado. & exit /b 1 )
if not exist "%MYSQL_DATA%\ibdata1" ( echo ERRO: ibdata1 nao encontrado. & exit /b 1 )
if not exist "%INSTALL_DB%" ( echo ERRO: mysql_install_db.exe nao encontrado. & exit /b 1 )
if not exist "%SIZES_SCRIPT%" ( echo ERRO: _mysql_sizes_check.ps1 nao encontrado. & exit /b 1 )

echo === ETAPA 1: BACKUP COMPLETO (antes de qualquer alteracao) ===
echo.

echo [1/5] C:\xampp\mysql\data (aguarde)...
robocopy "%MYSQL_DATA%" "%BACKUP%\mysql_data" /E /R:1 /W:1 /NFL /NDL /NJH /NJS >> "%LOG%" 2>&1

echo [2/5] projeto localiza_vip...
robocopy "%PROJETO%" "%BACKUP%\projeto" /E /XD node_modules vendor .git /R:1 /W:1 /NFL /NDL /NJH /NJS >> "%LOG%" 2>&1

echo [3/5] storage...
robocopy "%PROJETO%\storage" "%BACKUP%\storage" /E /R:1 /W:1 /NFL /NDL /NJH /NJS >> "%LOG%" 2>&1

echo [4/5] database...
robocopy "%PROJETO%\database" "%BACKUP%\database" /E /R:1 /W:1 /NFL /NDL /NJH /NJS >> "%LOG%" 2>&1

echo [5/5] dados.db...
if exist "%DADOS_DB%" (
    mkdir "%BACKUP%\dados_db" 2>nul
    copy /Y "%DADOS_DB%" "%BACKUP%\dados_db\dados.db" >> "%LOG%" 2>&1
) else (
    echo AVISO: dados.db nao encontrado no Desktop >> "%LOG%"
)

if not exist "%BACKUP%\mysql_data\ibdata1" ( echo ERRO: backup mysql_data falhou. & exit /b 1 )
if not exist "%BACKUP%\mysql_data\localiza_vip" ( echo ERRO: backup localiza_vip falhou. & exit /b 1 )

echo Backup OK: %BACKUP%
echo.

echo === ETAPA 2: REGISTRO SIZES_BEFORE.csv ===
powershell -NoProfile -ExecutionPolicy Bypass -File "%SIZES_SCRIPT%" -Action register -Phase before -OutputFile "%SIZES_BEFORE%" >> "%LOG%" 2>&1
if errorlevel 1 ( echo ERRO: falha ao gerar SIZES_BEFORE.csv & exit /b 1 )
echo Arquivo: %SIZES_BEFORE%
type "%SIZES_BEFORE%"
echo.

echo === ETAPA 3: PROCEDIMENTO AUTORIZADO ===
echo.
echo 1. Parar mysqld
echo 2. Renomear %MYSQL_DATA%\mysql para mysql_ANTIGO_%TS%
echo 3. Remover aria_log_control e aria_log.*
echo 4. Executar mysql_install_db
echo.
echo PROIBIDO ALTERAR: localiza_vip\, ibdata1, todos os .ibd, dados.db
echo.

echo Parando mysqld...
taskkill /F /IM mysqld.exe >> "%LOG%" 2>&1
timeout /t 4 /nobreak >nul

if exist "%MYSQL_DATA%\mysql" (
    robocopy "%MYSQL_DATA%\mysql" "%BACKUP%\mysql_ANTIGO" /E /R:1 /W:1 /NFL /NDL /NJH /NJS >> "%LOG%" 2>&1
    echo Renomeando mysql\ para mysql_ANTIGO_%TS%...
    move "%MYSQL_DATA%\mysql" "%MYSQL_DATA%\mysql_ANTIGO_%TS%" >> "%LOG%" 2>&1
    if exist "%MYSQL_DATA%\mysql" ( echo ERRO: falha ao renomear mysql\ & exit /b 1 )
)

mkdir "%BACKUP%\aria_logs_removidos" 2>nul
for %%A in ("%MYSQL_DATA%\aria_log_control" "%MYSQL_DATA%\aria_log.*") do (
    if exist %%~A (
        copy /Y "%%~A" "%BACKUP%\aria_logs_removidos\" >> "%LOG%" 2>&1
        del /F /Q "%%~A" >> "%LOG%" 2>&1
        echo Removido apos backup: %%~A >> "%LOG%"
    )
)

echo.
echo ============================================================
echo  COMANDO QUE SERA EXECUTADO:
echo.
echo  "%INSTALL_DB%" --datadir="%MYSQL_DATA%"
echo.
echo ============================================================
echo.
choice /C SN /N /M "Executar mysql_install_db agora? (S=Sim N=Nao): "
if errorlevel 2 (
    echo Cancelado pelo usuario antes de mysql_install_db.
    exit /b 0
)

echo Executando mysql_install_db... >> "%LOG%"
"%INSTALL_DB%" --datadir="%MYSQL_DATA%" >> "%LOG%" 2>&1
if errorlevel 1 (
    echo ERRO: mysql_install_db falhou. Veja %LOG%
    exit /b 1
)

echo.
echo === ETAPA 4: SIZES_AFTER.csv e SIZES_COMPARISON.txt ===
powershell -NoProfile -ExecutionPolicy Bypass -File "%SIZES_SCRIPT%" -Action register -Phase after -OutputFile "%SIZES_AFTER%" >> "%LOG%" 2>&1
if errorlevel 1 ( echo ERRO: falha ao gerar SIZES_AFTER.csv & exit /b 1 )

powershell -NoProfile -ExecutionPolicy Bypass -File "%SIZES_SCRIPT%" -Action compare -BeforeFile "%SIZES_BEFORE%" -AfterFile "%SIZES_AFTER%" -AlertFile "%SIZES_ALERT%" >> "%LOG%" 2>&1
type "%SIZES_ALERT%"

if errorlevel 2 (
    echo.
    echo ************************************************************
    echo  ALERTA: .ibd ou ibdata1 com tamanho diferente
    echo  MariaDB NAO sera iniciado. Veja: %SIZES_ALERT%
    echo ************************************************************
    exit /b 2
)

echo.
echo === ETAPA 5: INICIAR MARIADB ===
start "" /B "%MYSQLD%" --defaults-file="%MYINI%" --standalone
set "READY=0"
for /L %%I in (1,1,45) do (
    timeout /t 2 /nobreak >nul
    "%MYSQL%" -u root -N -e "SELECT 1" >nul 2>&1
    if !errorlevel! equ 0 ( set "READY=1" & goto :up )
)
:up

echo. > "%REPORT%"
echo === RELATORIO FINAL — RECUPERACAO SISTEMA MARIADB === >> "%REPORT%"
echo Data: %date% %time% >> "%REPORT%"
echo Backup: %BACKUP% >> "%REPORT%"
echo Comando executado: "%INSTALL_DB%" --datadir="%MYSQL_DATA%" >> "%REPORT%"
echo. >> "%REPORT%"

echo --- RECRIADO --- >> "%REPORT%"
echo - Pasta mysql\ (tabelas de sistema / mysql.plugin Aria) >> "%REPORT%"
echo - aria_log_control e aria_log.* (removidos; recriados ao iniciar) >> "%REPORT%"
echo - mysql_ANTIGO_%TS% (pasta mysql anterior renomeada, nao apagada) >> "%REPORT%"
echo. >> "%REPORT%"

echo --- PRESERVADO --- >> "%REPORT%"
echo - localiza_vip\ e todos os .ibd >> "%REPORT%"
echo - ibdata1 (verificado por comparacao) >> "%REPORT%"
echo - users.ibd, configuracoes.ibd, modulos.ibd, planos.ibd >> "%REPORT%"
echo - dados.db (nao alterado; copia em backup) >> "%REPORT%"
echo - Codigo Laravel (nao alterado; copia em backup) >> "%REPORT%"
echo - storage e database (copia em backup) >> "%REPORT%"
echo. >> "%REPORT%"

echo --- Verificacao de tamanhos --- >> "%REPORT%"
echo SIZES_BEFORE.csv: %SIZES_BEFORE% >> "%REPORT%"
echo SIZES_AFTER.csv:  %SIZES_AFTER% >> "%REPORT%"
if exist "%SIZES_ALERT%" type "%SIZES_ALERT%" >> "%REPORT%"
echo. >> "%REPORT%"

if "%READY%"=="1" (
    echo MySQL: ONLINE >> "%REPORT%"
    echo. >> "%REPORT%"
    echo --- VALIDACAO SQL --- >> "%REPORT%"

    echo.
    echo === ETAPA 6: VALIDACAO ===

    call :runsql "SHOW DATABASES;"
    call :runsql "USE localiza_vip; SHOW TABLES;"
    call :runsql "USE localiza_vip; SELECT COUNT(*) AS total_tabelas FROM information_schema.tables WHERE table_schema='localiza_vip' AND table_type='BASE TABLE';"
    call :runsql "USE localiza_vip; CHECK TABLE users;"
    call :runsql "USE localiza_vip; CHECK TABLE configuracoes;"
    call :runsql "USE localiza_vip; CHECK TABLE modulos;"
    call :runsql "USE localiza_vip; CHECK TABLE planos;"
    call :runsql "USE localiza_vip; SELECT COUNT(*) AS users FROM users;"
    call :runsql "USE localiza_vip; SELECT COUNT(*) AS configuracoes FROM configuracoes;"
    call :runsql "USE localiza_vip; SELECT COUNT(*) AS modulos FROM modulos;"
    call :runsql "USE localiza_vip; SELECT COUNT(*) AS planos FROM planos;"
) else (
    echo MySQL: OFFLINE >> "%REPORT%"
    powershell -NoProfile -Command "Get-Content -Path '%MYSQL_DATA%\mysql_error.log' -Tail 40" >> "%REPORT%" 2>&1
)

echo. >> "%REPORT%"
echo --- INTEGRIDADE PROJETO LOCALIZA VIP --- >> "%REPORT%"
echo Codigo Laravel: integro (nao alterado por este procedimento) >> "%REPORT%"
echo dados.db: integro (nao alterado) >> "%REPORT%"
echo Banco localiza_vip: arquivos .ibd preservados no datadir >> "%REPORT%"
echo Migrations/seeders/artisan: NAO executados (conforme regra) >> "%REPORT%"

echo.
echo ============================================================
echo  Relatorio: %REPORT%
echo  Backup:    %BACKUP%
echo ============================================================
type "%REPORT%"
exit /b 0

:runsql
echo. >> "%REPORT%"
echo Query: %~1 >> "%REPORT%"
"%MYSQL%" -u root -e %~1 >> "%REPORT%" 2>&1
"%MYSQL%" -u root -e %~1
goto :eof
