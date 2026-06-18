# RESTAURACAO COMPLETA - Sistema Localiza VIP (19 passos)
# Executar como Administrador via EXECUTAR_RESTAURACAO_TOTAL.vbs

$ErrorActionPreference = "Continue"
$ts = Get-Date -Format "yyyyMMdd_HHmmss"
$log = "C:\xampp\restauracao_localiza_$ts.log"
$relatorio = "C:\xampp\RELATORIO_RESTAURACAO_$ts.txt"
$laravel = "C:\Users\FERNANDO\Desktop\localiza_vip"
$alteracoes = [System.Collections.Generic.List[string]]::new()
$resultados = @{}

function Log-Alt($msg) { $alteracoes.Add("[$ts] $msg"); Write-Host $msg -ForegroundColor Yellow }
function Log-Ok($msg)   { Write-Host $msg -ForegroundColor Green }
function Log-Erro($msg) { Write-Host $msg -ForegroundColor Red }

Start-Transcript -Path $log -Force

Write-Host "========================================" -ForegroundColor Cyan
Write-Host " RESTAURACAO LOCALIZA VIP - $ts" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan

# [1] Diagnostico ambiente
Write-Host "`n[1] Diagnostico ambiente Windows" -ForegroundColor Cyan
$diag = @{
    OS = (Get-CimInstance Win32_OperatingSystem).Caption
    PowerShell = $PSVersionTable.PSVersion.ToString()
    PHP = (& "C:\xampp\php\php.exe" -v 2>&1 | Select-Object -First 1)
    Composer = (Get-Command composer -ErrorAction SilentlyContinue).Source
}
$diag.GetEnumerator() | ForEach-Object { Write-Host "  $($_.Key): $($_.Value)" }
$resultados["diagnostico"] = $diag

$hasCorrompido = Test-Path "C:\xampp\mysql_corrompido\bin\mysqld.exe"
$hasMysql      = Test-Path "C:\xampp\mysql\bin\mysqld.exe"
$dataSource    = if (Test-Path "C:\xampp\mysql_corrompido\data\localiza") { "mysql_corrompido" }
                 elseif (Test-Path "C:\xampp\mysql\data\localiza") { "mysql" }
                 else { "nao_encontrado" }
Write-Host "  mysql_corrompido: $hasCorrompido | mysql: $hasMysql | dados em: $dataSource"

# [2-3] Teste terminal local (fora do Agent)
Write-Host "`n[2-3] Validar cmd.exe e PowerShell" -ForegroundColor Cyan
cmd /c echo TESTE
powershell -NoProfile -Command "Write-Host TESTE"

# [4-5] Parar mysqld e preparar XAMPP/MySQL
Write-Host "`n[4-5] Parar mysqld e preparar XAMPP/MySQL" -ForegroundColor Cyan
taskkill /F /IM mysqld.exe 2>$null
Start-Sleep -Seconds 3
Remove-Item "C:\xampp\mysql\data\*.pid" -ErrorAction SilentlyContinue
Remove-Item "C:\xampp\mysql_corrompido\data\*.pid" -ErrorAction SilentlyContinue
Log-Alt "mysqld parado; PIDs orfaos removidos"

# [6] Backups fisicos ANTES de alteracoes
Write-Host "`n[6] Backups fisicos" -ForegroundColor Cyan
if (Test-Path "C:\xampp\mysql_corrompido\data") {
    robocopy "C:\xampp\mysql_corrompido\data" "C:\xampp\backup_data_$ts" /E /COPY:DAT /R:1 /W:1 /LOG:"C:\xampp\backup_data_$ts.log"
    Log-Alt "Backup fisico data: backup_data_$ts"
}
if (Test-Path "C:\xampp\mysql_corrompido") {
    robocopy "C:\xampp\mysql_corrompido" "C:\xampp\backup_mysql_corrompido_$ts" /E /COPY:DAT /R:1 /W:1 /XD "C:\xampp\mysql_corrompido\data"
    Log-Alt "Backup fisico instalacao: backup_mysql_corrompido_$ts"
}
if ((Test-Path "C:\xampp\mysql") -and -not $hasMysql) {
    robocopy "C:\xampp\mysql" "C:\xampp\backup_mysql_fragmentos_$ts" /E /COPY:DAT /R:1 /W:1
    Log-Alt "Backup fragmentos: backup_mysql_fragmentos_$ts"
}

# [7] Integrar mysql_corrompido -> mysql
Write-Host "`n[7] Integrar MySQL ao XAMPP" -ForegroundColor Cyan
if ($hasCorrompido -and -not $hasMysql) {
    if ((Test-Path "C:\xampp\mysql") -and (Test-Path "C:\xampp\mysql_corrompido")) {
        if (-not (Test-Path "C:\xampp\mysql_fragmentos_frm")) {
            Rename-Item "C:\xampp\mysql" "C:\xampp\mysql_fragmentos_frm"
            Log-Alt "Renomeado: mysql -> mysql_fragmentos_frm"
        }
        if (-not (Test-Path "C:\xampp\mysql") -and (Test-Path "C:\xampp\mysql_corrompido")) {
            Rename-Item "C:\xampp\mysql_corrompido" "C:\xampp\mysql"
            Log-Alt "Renomeado: mysql_corrompido -> mysql"
        }
    } elseif (-not (Test-Path "C:\xampp\mysql") -and (Test-Path "C:\xampp\mysql_corrompido")) {
        Rename-Item "C:\xampp\mysql_corrompido" "C:\xampp\mysql"
        Log-Alt "Renomeado: mysql_corrompido -> mysql (direto)"
    }
}

if (-not (Test-Path "C:\xampp\mysql\bin\mysqld.exe")) {
    Log-Erro "CRITICO: C:\xampp\mysql\bin\mysqld.exe ausente apos integracao"
    Stop-Transcript; exit 1
}
Log-Ok "MySQL integrado em C:\xampp\mysql"

# [8] Corrigir configuracoes
Write-Host "`n[8] Corrigir my.ini, mysql_start.bat, mysql_stop.bat" -ForegroundColor Cyan
@'
[mysqld]
datadir=C:/xampp/mysql/data
[client]
'@ | Set-Content "C:\xampp\mysql\data\my.ini" -Encoding ASCII
Log-Alt "data\my.ini -> datadir=C:/xampp/mysql/data"

$stopBat = "C:\xampp\mysql_stop.bat"
if (Test-Path $stopBat) {
    $c = Get-Content $stopBat -Raw
    if ($c -match '@@BITROCK_INSTALLDIR@@') {
        $c = $c -replace '@@BITROCK_INSTALLDIR@@', 'C:\xampp'
        Set-Content $stopBat $c -Encoding ASCII
        Log-Alt "mysql_stop.bat: BITROCK path corrigido"
    }
}

$ctlBat = "C:\xampp\mysql\scripts\ctl.bat"
if (Test-Path $ctlBat) {
    @'
@echo off
if not ""%1"" == ""START"" goto stop
"C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --standalone
goto finish
:stop
cmd.exe /C start "" /MIN call "C:\xampp\killprocess.bat" "mysqld.exe"
if exist "C:\xampp\mysql\data\%computername%.pid" del "C:\xampp\mysql\data\%computername%.pid"
:finish
exit
'@ | Set-Content $ctlBat -Encoding ASCII
    Log-Alt "mysql\scripts\ctl.bat corrigido"
}

# [9] Iniciar MySQL
Write-Host "`n[9] Iniciar MySQL/MariaDB" -ForegroundColor Cyan
Start-Process "C:\xampp\mysql\bin\mysqld.exe" -ArgumentList '--defaults-file=C:\xampp\mysql\bin\my.ini','--standalone' -WindowStyle Hidden
Start-Sleep -Seconds 15
$mysqld = Get-Process mysqld -ErrorAction SilentlyContinue
if (-not $mysqld) {
    Log-Erro "mysqld nao iniciou"
    Get-Content "C:\xampp\mysql\data\mysql_error.log" -Tail 20 -ErrorAction SilentlyContinue
    Stop-Transcript; exit 1
}
Log-Ok "mysqld PID: $($mysqld.Id -join ', ')"

$mysql = "C:\xampp\mysql\bin\mysql.exe"

# [10] Validar bancos
Write-Host "`n[10] Validar bancos localiza e localiza_vip" -ForegroundColor Cyan
$dbs = & $mysql -u root -N -e "SHOW DATABASES LIKE 'localiza%';" 2>&1
$resultados["databases"] = $dbs
& $mysql -u root -e "USE localiza; SHOW TABLES;"
& $mysql -u root -e "USE localiza_vip; SHOW TABLES;"

$counts = @{}
foreach ($db in @("localiza", "localiza_vip")) {
    foreach ($tbl in @("users", "migrations", "historico_consultas", "planos", "configuracoes")) {
        $exists = & $mysql -u root -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$db' AND table_name='$tbl';" 2>&1
        if ($exists -eq "1") {
            $cnt = & $mysql -u root -N -e "SELECT COUNT(*) FROM ``$db``.$tbl;" 2>&1
            $counts["${db}.${tbl}"] = $cnt
            Write-Host "  $db.$tbl = $cnt"
        }
    }
}
$resultados["table_counts"] = $counts

# [6b] Dump SQL logico (apos MySQL rodando)
Write-Host "`n[6b] Backup logico SQL" -ForegroundColor Cyan
$dumpFile = "C:\xampp\backup_sql_localiza_e_vip_$ts.sql"
& "C:\xampp\mysql\bin\mysqldump.exe" -u root --databases localiza localiza_vip --single-transaction --routines --triggers -r $dumpFile 2>&1
if (Test-Path $dumpFile) {
    $sz = (Get-Item $dumpFile).Length
    Log-Ok "Dump SQL: $dumpFile ($sz bytes)"
    $resultados["dump_sql"] = $dumpFile
} else {
    Log-Erro "Falha no mysqldump"
}

# [11-14] Laravel
Write-Host "`n[11-14] Laravel" -ForegroundColor Cyan
Set-Location $laravel

if (-not (Test-Path "vendor\autoload.php")) {
    Log-Alt "composer install..."
    & composer install --no-interaction 2>&1
}

& "C:\xampp\php\php.exe" artisan optimize:clear 2>&1
$migrateStatus = & "C:\xampp\php\php.exe" artisan migrate:status 2>&1
Write-Host $migrateStatus
$resultados["migrate_status"] = "$migrateStatus"

# Teste PDO
$pdoTest = & "C:\xampp\php\php.exe" -r 'try { $p = new PDO("mysql:host=127.0.0.1;port=3306;dbname=localiza_vip", "root", ""); echo "PDO_OK users=".$p->query("SELECT COUNT(*) FROM users")->fetchColumn(); } catch (Exception $e) { echo "PDO_ERRO: ".$e->getMessage(); }' 2>&1
Write-Host "  $pdoTest"
$resultados["pdo_test"] = "$pdoTest"

# [16] Iniciar Apache + Laravel serve
Write-Host "`n[16] Iniciar sistema" -ForegroundColor Cyan
if (-not (Get-Process httpd -ErrorAction SilentlyContinue)) {
    Start-Process "C:\xampp\apache\bin\httpd.exe" -WindowStyle Hidden -ErrorAction SilentlyContinue
    Start-Sleep -Seconds 3
}
if (Get-Process httpd -ErrorAction SilentlyContinue) { Log-Ok "Apache em execucao" }
else { Log-Erro "Apache nao iniciou - use XAMPP Control Panel" }

$serveRunning = Get-NetTCPConnection -LocalPort 8000 -ErrorAction SilentlyContinue
if (-not $serveRunning) {
    Start-Process "C:\xampp\php\php.exe" -ArgumentList "artisan","serve","--host=127.0.0.1","--port=8000" -WorkingDirectory $laravel -WindowStyle Hidden
    Start-Sleep -Seconds 5
    Log-Alt "php artisan serve iniciado em http://127.0.0.1:8000"
}

# [17-18] Validar login e consultas (HTTP)
Write-Host "`n[17-18] Validar login e consultas" -ForegroundColor Cyan
try {
    $homeResp = Invoke-WebRequest -Uri "http://127.0.0.1:8000" -UseBasicParsing -TimeoutSec 15 -ErrorAction Stop
    $resultados["http_home"] = "HTTP $($homeResp.StatusCode)"
    Log-Ok "Home responde: $($homeResp.StatusCode)"
} catch {
    $resultados["http_home"] = "ERRO: $_"
    Log-Erro "Home nao respondeu: $_"
}

try {
    $loginPage = Invoke-WebRequest -Uri "http://127.0.0.1:8000/login" -UseBasicParsing -TimeoutSec 15 -SessionVariable sess -ErrorAction Stop
    $token = if ($loginPage.Content -match 'name="_token"\s+value="([^"]+)"') { $Matches[1] } else { "" }
    if ($token) {
        $body = @{ email = "master@gmail.com"; password = "102030"; _token = $token }
        $loginResp = Invoke-WebRequest -Uri "http://127.0.0.1:8000/login" -Method POST -Body $body -WebSession $sess -UseBasicParsing -MaximumRedirection 0 -ErrorAction SilentlyContinue
        $resultados["login_test"] = "HTTP $($loginResp.StatusCode)"
        Log-Ok "Login POST: $($loginResp.StatusCode)"
    } else {
        $resultados["login_test"] = "CSRF token nao encontrado (Livewire?)"
        Log-Erro "Token CSRF nao encontrado na pagina de login"
    }
} catch {
    if ($_.Exception.Response.StatusCode.value__ -eq 302) {
        $resultados["login_test"] = "Redirect 302 (provavel sucesso)"
        Log-Ok "Login redirecionou (302) - provavel sucesso"
    } else {
        $resultados["login_test"] = "ERRO: $_"
        Log-Erro "Login falhou: $_"
    }
}

# Relatorio final [19]
Write-Host "`n[19] Relatorio final" -ForegroundColor Cyan
$report = @"
RESTAURACAO LOCALIZA VIP - $ts
================================

ALTERACOES REALIZADAS:
$($alteracoes -join "`n")

RESULTADOS:
$($resultados | ConvertTo-Json -Depth 4)

BACKUPS:
- C:\xampp\backup_data_$ts
- C:\xampp\backup_mysql_corrompido_$ts
- $dumpFile

ACESSO:
- http://127.0.0.1:8000
- Login: master@gmail.com / 102030

LOG: $log
"@

$report | Set-Content $relatorio -Encoding UTF8
$report | Set-Content "$laravel\RELATORIO_RESTAURACAO_ULTIMO.txt" -Encoding UTF8
Write-Host $report
Log-Ok "Relatorio: $relatorio"

Stop-Transcript
Write-Host "`nRestauracao concluida." -ForegroundColor Green
