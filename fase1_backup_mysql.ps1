# Fase 1: Diagnostico + backup SQL (SEM renomear pastas)
# Executar: powershell -ExecutionPolicy Bypass -File "C:\Users\FERNANDO\Desktop\localiza_vip\fase1_backup_mysql.ps1"

$ErrorActionPreference = "Continue"
$ts = Get-Date -Format "yyyyMMdd_HHmmss"
$log = "C:\xampp\fase1_backup_$ts.log"
Start-Transcript -Path $log

$dumpLocaliza = "C:\xampp\backup_sql_localiza_$ts.sql"
$dumpVip = "C:\xampp\backup_sql_localiza_vip_$ts.sql"
$dumpBoth = "C:\xampp\backup_sql_localiza_e_vip_$ts.sql"
$mysql = "C:\xampp\mysql_corrompido\bin\mysql.exe"
$mysqld = "C:\xampp\mysql_corrompido\bin\mysqld.exe"
$dump = "C:\xampp\mysql_corrompido\bin\mysqldump.exe"

Write-Host "=== 1. mysqld.exe ===" -ForegroundColor Cyan
if (-not (Test-Path $mysqld)) {
    Write-Host "ERRO: mysqld.exe nao encontrado em C:\xampp\mysql_corrompido\bin\" -ForegroundColor Red
    Stop-Transcript; exit 1
}
Get-Item $mysqld | Select-Object FullName, Length, LastWriteTime

Write-Host "=== 2. Estrutura C:\xampp ===" -ForegroundColor Cyan
Get-ChildItem "C:\xampp" -Directory | Select-Object Name

Write-Host "=== 3. Porta 3306 ===" -ForegroundColor Cyan
netstat -ano | findstr :3306

Write-Host "=== 4. Iniciar MariaDB manual ===" -ForegroundColor Cyan
$proc = Get-Process mysqld -ErrorAction SilentlyContinue
if ($proc) {
    Write-Host "mysqld ja em execucao PID: $($proc.Id -join ', ')"
} else {
    Start-Process -FilePath $mysqld -ArgumentList @(
        '--defaults-file=C:\xampp\mysql_corrompido\bin\my.ini',
        '--datadir=C:\xampp\mysql_corrompido\data',
        '--standalone'
    ) -WindowStyle Hidden
    Start-Sleep -Seconds 12
    $proc = Get-Process mysqld -ErrorAction SilentlyContinue
    if (-not $proc) {
        Write-Host "ERRO: mysqld nao iniciou. Verifique C:\xampp\mysql_corrompido\data\mysql_error.log" -ForegroundColor Red
        Stop-Transcript; exit 1
    }
    Write-Host "mysqld iniciado PID: $($proc.Id)"
}

Write-Host "=== 5. Validacao SQL ===" -ForegroundColor Cyan
& $mysql -u root -e "SHOW DATABASES;"
& $mysql -u root -e "USE localiza; SHOW TABLES;"
& $mysql -u root -e "USE localiza_vip; SHOW TABLES;"
& $mysql -u root -e "SELECT COUNT(*) AS cnt FROM localiza.users;"
& $mysql -u root -e "SELECT COUNT(*) AS cnt FROM localiza_vip.users;"

Write-Host "=== 6. mysqldump ===" -ForegroundColor Cyan
& $dump -u root localiza --single-transaction --routines --triggers -r $dumpLocaliza
$ec1 = $LASTEXITCODE
& $dump -u root localiza_vip --single-transaction --routines --triggers -r $dumpVip
$ec2 = $LASTEXITCODE
& $dump -u root --databases localiza localiza_vip --single-transaction --routines --triggers -r $dumpBoth
$ec3 = $LASTEXITCODE
Write-Host "Exit codes: localiza=$ec1 localiza_vip=$ec2 both=$ec3"

Write-Host "=== 7. Arquivos SQL gerados ===" -ForegroundColor Cyan
$ok = $true
foreach ($f in @($dumpLocaliza, $dumpVip, $dumpBoth)) {
    if (Test-Path $f) {
        $item = Get-Item $f
        if ($item.Length -lt 1000) { $ok = $false; Write-Host "AVISO: arquivo muito pequeno: $($item.FullName)" -ForegroundColor Yellow }
        Write-Host "$($item.FullName) | $($item.Length) bytes | $($item.LastWriteTime)"
    } else {
        $ok = $false
        Write-Host "FALTA: $f" -ForegroundColor Red
    }
}

if ($ok) {
    Write-Host "`nBACKUP SQL OK - seguro prosseguir com integracao apos revisar os dumps." -ForegroundColor Green
} else {
    Write-Host "`nBACKUP INCOMPLETO - NAO renomear pastas." -ForegroundColor Red
}

Write-Host "Log: $log"
Stop-Transcript
