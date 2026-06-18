@echo off
setlocal EnableDelayedExpansion
set TIMESTAMP=%date:~-4%%date:~3,2%%date:~0,2%_%time:~0,2%%time:~3,2%%time:~6,2%
set TIMESTAMP=%TIMESTAMP: =0%
set DATA=C:\xampp\mysql\data
set BACKUP=C:\xampp\mysql\data_COPIA_SEGURANCA_%TIMESTAMP%
set MYSQL_BIN=C:\xampp\mysql\bin
set LOG=C:\Users\FERNANDO\Desktop\localiza_vip\_mysql_recovery_log.txt

echo === RECUPERACAO MYSQL XAMPP - %date% %time% === > "%LOG%"
echo. >> "%LOG%"

echo [1/7] Parando MySQL se estiver rodando... >> "%LOG%"
taskkill /F /IM mysqld.exe 2>nul >> "%LOG%" 2>&1
timeout /t 2 /nobreak >nul

echo [2/7] Backup completo de %DATA% para %BACKUP% ... >> "%LOG%"
echo Backup destino: %BACKUP% >> "%LOG%"
robocopy "%DATA%" "%BACKUP%" /E /COPY:DAT /R:1 /W:1 /NFL /NDL /NP >> "%LOG%" 2>&1
set ROBOCOPY_EXIT=!ERRORLEVEL!
echo robocopy exit: !ROBOCOPY_EXIT! >> "%LOG%"
if !ROBOCOPY_EXIT! GEQ 8 (
    echo ERRO: backup falhou com codigo !ROBOCOPY_EXIT! >> "%LOG%"
    exit /b 1
)

echo [3/7] Removendo mysql.pid obsoleto... >> "%LOG%"
if exist "%DATA%\mysql.pid" del /F "%DATA%\mysql.pid" >> "%LOG%" 2>&1

echo [4/7] Renomeando pasta mysql para mysql_ANTIGO_%TIMESTAMP% ... >> "%LOG%"
if exist "%DATA%\mysql" (
    ren "%DATA%\mysql" "mysql_ANTIGO_%TIMESTAMP%" >> "%LOG%" 2>&1
    if errorlevel 1 (
        echo ERRO ao renomear mysql >> "%LOG%"
        exit /b 1
    )
)

echo [5/7] Removendo logs Aria corrompidos (aria_log*)... >> "%LOG%"
if exist "%DATA%\aria_log_control" del /F "%DATA%\aria_log_control" >> "%LOG%" 2>&1
if exist "%DATA%\aria_log.00000001" del /F "%DATA%\aria_log.00000001" >> "%LOG%" 2>&1

echo [6/7] Recriando tabelas de sistema com mysql_install_db... >> "%LOG%"
"%MYSQL_BIN%\mysql_install_db.exe" --datadir="%DATA%" >> "%LOG%" 2>&1
if errorlevel 1 (
    echo ERRO: mysql_install_db falhou >> "%LOG%"
    exit /b 1
)

echo [7/7] Iniciando MySQL... >> "%LOG%"
start "" /B "%MYSQL_BIN%\mysqld.exe" --defaults-file=C:\xampp\mysql\bin\my.ini --standalone
timeout /t 8 /nobreak >nul

echo --- Validacao --- >> "%LOG%"
"%MYSQL_BIN%\mysql.exe" -u root -e "SHOW DATABASES;" >> "%LOG%" 2>&1
"%MYSQL_BIN%\mysql.exe" -u root -e "USE localiza_vip; SHOW TABLES;" >> "%LOG%" 2>&1
"%MYSQL_BIN%\mysql.exe" -u root -e "USE localiza_vip; SELECT COUNT(*) AS total_users FROM users;" >> "%LOG%" 2>&1

echo. >> "%LOG%"
echo === CONCLUIDO === >> "%LOG%"
echo Backup em: %BACKUP% >> "%LOG%"
echo Log em: %LOG% >> "%LOG%"
type "%LOG%"
