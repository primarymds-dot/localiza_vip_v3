# Integracao MySQL recuperado -> XAMPP
# Executar como Administrador:
#   powershell -ExecutionPolicy Bypass -File "C:\Users\FERNANDO\Desktop\localiza_vip\integrar_mysql.ps1"

$ErrorActionPreference = "Continue"
$log = "C:\xampp\mysql_integration_$(Get-Date -Format 'yyyyMMdd_HHmmss').log"
Start-Transcript -Path $log

Write-Host "=== STEP 1: Parar mysqld ===" -ForegroundColor Cyan
taskkill /F /IM mysqld.exe 2>$null
Start-Sleep -Seconds 2

Write-Host "=== STEP 2: Backup fisico ===" -ForegroundColor Cyan
$ts = Get-Date -Format "yyyyMMdd_HHmmss"
if (Test-Path "C:\xampp\mysql_corrompido\data") {
    robocopy "C:\xampp\mysql_corrompido\data" "C:\xampp\backup_data_$ts" /E /COPY:DAT /R:1 /W:1
    robocopy "C:\xampp\mysql_corrompido" "C:\xampp\backup_mysql_corrompido_$ts" /E /COPY:DAT /R:1 /W:1 /XD "C:\xampp\mysql_corrompido\data"
    Write-Host "Backups: backup_data_$ts, backup_mysql_corrompido_$ts"
} elseif (Test-Path "C:\xampp\mysql\data") {
    robocopy "C:\xampp\mysql\data" "C:\xampp\backup_data_$ts" /E /COPY:DAT /R:1 /W:1
} else {
    Write-Host "ERRO: pasta data nao encontrada" -ForegroundColor Red
    Stop-Transcript; exit 1
}

Write-Host "=== STEP 3: Renomear pastas ===" -ForegroundColor Cyan
if ((Test-Path "C:\xampp\mysql") -and (Test-Path "C:\xampp\mysql_corrompido")) {
    if (-not (Test-Path "C:\xampp\mysql_fragmentos_frm")) {
        Rename-Item "C:\xampp\mysql" "C:\xampp\mysql_fragmentos_frm"
    }
    if (-not (Test-Path "C:\xampp\mysql") -and (Test-Path "C:\xampp\mysql_corrompido")) {
        Rename-Item "C:\xampp\mysql_corrompido" "C:\xampp\mysql"
    }
} elseif (-not (Test-Path "C:\xampp\mysql") -and (Test-Path "C:\xampp\mysql_corrompido")) {
    Rename-Item "C:\xampp\mysql_corrompido" "C:\xampp\mysql"
}

if (-not (Test-Path "C:\xampp\mysql\bin\mysqld.exe")) {
    Write-Host "ERRO: mysqld.exe nao encontrado" -ForegroundColor Red
    Stop-Transcript; exit 1
}

Write-Host "=== STEP 4: data\my.ini ===" -ForegroundColor Cyan
@'
[mysqld]
datadir=C:/xampp/mysql/data
[client]
'@ | Set-Content "C:\xampp\mysql\data\my.ini" -Encoding ASCII

Write-Host "=== STEP 5: mysql_stop.bat ===" -ForegroundColor Cyan
$stopBat = "C:\xampp\mysql_stop.bat"
if (Test-Path $stopBat) {
    (Get-Content $stopBat -Raw) -replace '@@BITROCK_INSTALLDIR@@', 'C:\xampp' | Set-Content $stopBat -Encoding ASCII
}

Write-Host "=== STEP 6: Remover PID ===" -ForegroundColor Cyan
Remove-Item "C:\xampp\mysql\data\*.pid" -ErrorAction SilentlyContinue

Write-Host "=== STEP 7: Iniciar MySQL ===" -ForegroundColor Cyan
Start-Process "C:\xampp\mysql\bin\mysqld.exe" -ArgumentList '--defaults-file=C:\xampp\mysql\bin\my.ini','--standalone' -WindowStyle Hidden
Start-Sleep -Seconds 10

Write-Host "=== STEP 8: Validar ===" -ForegroundColor Cyan
& "C:\xampp\mysql\bin\mysql.exe" -u root -e "SHOW DATABASES;"
& "C:\xampp\mysql\bin\mysql.exe" -u root -e "USE localiza_vip; SHOW TABLES;"
& "C:\xampp\mysql\bin\mysql.exe" -u root -e "SELECT COUNT(*) AS cnt FROM localiza_vip.migrations;"

Write-Host "=== STEP 9: mysqldump ===" -ForegroundColor Cyan
& "C:\xampp\mysql\bin\mysqldump.exe" -u root --databases localiza localiza_vip --single-transaction --routines --triggers -r "C:\xampp\backup_sql_localiza_$ts.sql"

Write-Host "=== STEP 10: Laravel ===" -ForegroundColor Cyan
Set-Location "C:\Users\FERNANDO\Desktop\localiza_vip"
php artisan migrate:status

Write-Host "Log: $log" -ForegroundColor Green
Stop-Transcript
