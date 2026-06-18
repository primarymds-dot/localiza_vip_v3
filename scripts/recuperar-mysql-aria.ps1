# Recuperacao MariaDB/XAMPP - erro Aria recovery failed
# Executar como Administrador (PowerShell):
#   powershell -ExecutionPolicy Bypass -File "C:\Users\FERNANDO\Desktop\localiza_vip\scripts\recuperar-mysql-aria.ps1"
#
# ANTES: pare o MySQL no XAMPP Control Panel (botao Stop em MySQL).

$ErrorActionPreference = "Stop"
$Xampp = "C:\xampp"
$MysqlData = Join-Path $Xampp "mysql\data"
$MysqlBackup = Join-Path $Xampp "mysql\backup"
$MysqlBin = Join-Path $Xampp "mysql\bin"
$Projeto = "C:\Users\FERNANDO\Desktop\localiza_vip"
$ts = Get-Date -Format "yyyyMMdd_HHmmss"
$LogDir = Join-Path $Projeto "storage\logs"
$Log = Join-Path $LogDir "recuperacao-mysql-$ts.log"

if (-not (Test-Path $LogDir)) {
    New-Item -ItemType Directory -Path $LogDir -Force | Out-Null
}

Start-Transcript -Path $Log -Force

function Write-Step($msg) {
    Write-Host ""
    Write-Host "=== $msg ===" -ForegroundColor Cyan
}

function Test-MysqldRunning {
    return $null -ne (Get-Process mysqld -ErrorAction SilentlyContinue)
}

try {
    Write-Step "1. Verificacoes iniciais"
    if (-not (Test-Path $MysqlData)) { throw "Pasta nao encontrada: $MysqlData" }
    if (-not (Test-Path $MysqlBin)) { throw "Pasta nao encontrada: $MysqlBin" }
    if (-not (Test-Path (Join-Path $MysqlBin "mysqld.exe"))) { throw "mysqld.exe nao encontrado" }
    if (-not (Test-Path (Join-Path $MysqlBin "aria_chk.exe"))) { throw "aria_chk.exe nao encontrado" }

    if (Test-MysqldRunning) {
        Write-Host "Parando mysqld..." -ForegroundColor Yellow
        & (Join-Path $Xampp "mysql_stop.bat") | Out-Null
        Start-Sleep -Seconds 4
        if (Test-MysqldRunning) {
            taskkill /F /IM mysqld.exe 2>$null | Out-Null
            Start-Sleep -Seconds 2
        }
    }

    if (Test-MysqldRunning) {
        throw "MySQL ainda em execucao. Pare pelo XAMPP e execute novamente."
    }

    Write-Step "2. Backup completo de mysql\data"
    $backupData = Join-Path $Xampp "mysql\data_backup_$ts"
    & robocopy $MysqlData $backupData /E /COPY:DAT /R:2 /W:2 /NFL /NDL /NJH /NJS /nc /ns /np
    if ($LASTEXITCODE -ge 8) { throw "Falha no robocopy do backup (codigo $LASTEXITCODE)" }
    Write-Host "Backup salvo em: $backupData" -ForegroundColor Green

    Write-Step "3. Remover logs Aria corrompidos"
    $ariaLogs = Get-ChildItem $MysqlData -File -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -like "aria_log.*" -and $_.Name -ne "aria_log_control" }
    foreach ($f in $ariaLogs) {
        Write-Host "Removendo: $($f.FullName)"
        Remove-Item $f.FullName -Force
    }
    if (-not $ariaLogs) {
        Write-Host "Nenhum aria_log.* numerado encontrado (ok)."
    }

    Write-Step "4. Reparar tabelas Aria (aria_chk -r)"
    $maiFiles = Get-ChildItem (Join-Path $MysqlData "mysql") -Filter "*.MAI" -File -ErrorAction SilentlyContinue
    if ($maiFiles) {
        foreach ($mai in $maiFiles) {
            Write-Host "Reparando: $($mai.Name)"
            & (Join-Path $MysqlBin "aria_chk.exe") -r $mai.FullName
            if ($LASTEXITCODE -ne 0) {
                Write-Host "AVISO: aria_chk retornou $LASTEXITCODE para $($mai.Name)" -ForegroundColor Yellow
            }
        }
    } else {
        Write-Host "Nenhum arquivo .MAI em mysql\ — tabelas Aria possivelmente ausentes." -ForegroundColor Yellow
    }

    Write-Step "5. Restaurar sistema mysql\ do backup (preservando bancos do usuario)"
    $bancosUsuario = @("localiza_vip", "localiza")
    $mysqlDataDir = Join-Path $MysqlData "mysql"
    $mysqlBackupDir = Join-Path $MysqlBackup "mysql"

    if (Test-Path $mysqlBackupDir) {
        $mysqlBackupCopy = Join-Path $Xampp "mysql\mysql_backup_$ts"
        if (Test-Path $mysqlDataDir) {
            Write-Host "Copia de seguranca: $mysqlDataDir -> $mysqlBackupCopy"
            & robocopy $mysqlDataDir $mysqlBackupCopy /E /COPY:DAT /R:1 /W:1 /NFL /NDL /NJH /NJS | Out-Null
        }

        Write-Host "Copiando arquivos de sistema de $mysqlBackupDir para $mysqlDataDir"
        & robocopy $mysqlBackupDir $mysqlDataDir /E /COPY:DAT /R:1 /W:1 /NFL /NDL /NJH /NJS | Out-Null

        foreach ($nome in @("ibdata1", "ib_logfile0", "ib_logfile1", "aria_log_control")) {
            $origem = Join-Path $MysqlBackup $nome
            $destino = Join-Path $MysqlData $nome
            if (Test-Path $origem) {
                Copy-Item $origem $destino -Force
                Write-Host "Restaurado: $nome"
            }
        }

        Remove-Item (Join-Path $MysqlData "ib_buffer_pool") -ErrorAction SilentlyContinue
    } else {
        Write-Host "AVISO: $mysqlBackupDir nao encontrado — pulando restauracao do backup." -ForegroundColor Yellow
    }

    Write-Step "6. Limpar arquivos de PID"
    Get-ChildItem $MysqlData -Filter "*.pid" -File -ErrorAction SilentlyContinue | Remove-Item -Force

    Write-Step "7. Iniciar MySQL"
    $mysqld = Join-Path $MysqlBin "mysqld.exe"
    $myIni = Join-Path $MysqlBin "my.ini"
    Start-Process -FilePath $mysqld -ArgumentList @("--defaults-file=$myIni", "--standalone") -WindowStyle Hidden
    Start-Sleep -Seconds 12

    if (-not (Test-MysqldRunning)) {
        $errLog = Join-Path $MysqlData "mysql_error.log"
        Write-Host "MySQL nao iniciou. Ultimas linhas do log:" -ForegroundColor Red
        if (Test-Path $errLog) { Get-Content $errLog -Tail 25 }
        throw "mysqld nao iniciou apos recuperacao."
    }
    Write-Host "mysqld em execucao." -ForegroundColor Green

    Write-Step "8. Validar bancos e localiza_vip"
    $mysql = Join-Path $MysqlBin "mysql.exe"
    & $mysql -u root -e "SHOW DATABASES;"
    & $mysql -u root -e "USE localiza_vip; SHOW TABLES;"
    & $mysql -u root -e "SELECT COUNT(*) AS migrations FROM localiza_vip.migrations;" 2>$null
    & $mysql -u root -e "SELECT COUNT(*) AS users FROM localiza_vip.users;" 2>$null

    Write-Step "9. Validar Laravel (.env)"
    if (Test-Path $Projeto) {
        Set-Location $Projeto
        php artisan config:clear 2>$null
        php -r "require 'vendor/autoload.php'; `$a=require 'bootstrap/app.php'; `$a->make('Illuminate\Contracts\Console\Kernel')->bootstrap(); try { DB::connection()->getPdo(); echo 'PDO OK: '.DB::connection()->getDatabaseName().PHP_EOL; } catch (Throwable `$e) { echo 'PDO ERRO: '.`$e->getMessage().PHP_EOL; exit(1); }"
        php artisan migrate:status 2>&1 | Select-Object -First 15
    }

    Write-Step "CONCLUIDO"
    Write-Host "Backup completo: $backupData" -ForegroundColor Green
    Write-Host "Log: $Log" -ForegroundColor Green
    Write-Host "Inicie o projeto: php artisan serve" -ForegroundColor Green

} catch {
    Write-Host ""
    Write-Host "ERRO: $($_.Exception.Message)" -ForegroundColor Red
    Write-Host "Log: $Log" -ForegroundColor Yellow
    Write-Host "O backup em data_backup_$ts foi preservado." -ForegroundColor Yellow
    Stop-Transcript
    exit 1
}

Stop-Transcript
exit 0
