<?php

/**
 * Recupera APENAS o sistema MariaDB (Aria / mysql.plugin).
 * NAO apaga: localiza_vip, ibdata1, .ibd, dados.db, codigo Laravel.
 * NAO executa: artisan, migrate, seeders, DROP DATABASE.
 *
 * Uso: C:\xampp\php\php.exe scripts\recuperar-mariadb-sistema.php
 */

declare(strict_types=1);

$projeto = dirname(__DIR__);
$ts = date('Ymd_His');
$backup = "C:\\Users\\FERNANDO\\Desktop\\BACKUP_MARIADB_SISTEMA_{$ts}";
$logFile = $projeto . "\\storage\\logs\\recuperar-mariadb-{$ts}.log";
$reportFile = $backup . '\\RECOVERY_MARIADB_REPORT.txt';

$mysqlData = 'C:\\xampp\\mysql\\data';
$mysqlBin = 'C:\\xampp\\mysql\\bin';
$localizaVipDb = $mysqlData . '\\localiza_vip';
$dadosDb = 'C:\\Users\\FERNANDO\\Desktop\\dados.db';
$installDb = $mysqlBin . '\\mysql_install_db.exe';
$mysqld = $mysqlBin . '\\mysqld.exe';
$mysql = $mysqlBin . '\\mysql.exe';
$myIni = $mysqlBin . '\\my.ini';

function logLine(string $msg): void
{
    global $logFile;
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
    @file_put_contents($logFile, $line, FILE_APPEND);
    echo $line;
}

function run(string $cmd, ?int &$code = null): string
{
    $out = [];
    exec($cmd . ' 2>&1', $out, $code);
    $text = implode(PHP_EOL, $out);
    logLine('CMD: ' . $cmd);
    if ($text !== '') {
        logLine($text);
    }
    logLine('EXIT: ' . ($code ?? 0));

    return $text;
}

function robocopy(string $src, string $dst): void
{
    if (! is_dir($src) && ! is_file($src)) {
        logLine('AVISO origem ausente: ' . $src);

        return;
    }
    if (! is_dir($dst)) {
        mkdir($dst, 0777, true);
    }
    run('robocopy "' . $src . '" "' . $dst . '" /E /R:1 /W:1 /NFL /NDL /NJH /NJS');
}

function mysqlOnline(): bool
{
    global $mysql;

    return str_contains(run('"' . $mysql . '" -u root -N -e "SELECT 1"'), '1');
}

// ---------------------------------------------------------------------------
logLine('=== RECUPERACAO MARIADB — SEM APAGAR DADOS DO PROJETO ===');
mkdir($backup, 0777, true);
mkdir(dirname($logFile), 0777, true);

foreach ([$mysqlData, $installDb, $mysqld, $mysql] as $path) {
    if (! file_exists($path)) {
        logLine('ERRO: nao encontrado: ' . $path);
        exit(1);
    }
}

// ETAPA 1 — BACKUP (copia, nao move)
logLine('--- ETAPA 1: BACKUP ---');
robocopy($mysqlData, $backup . '\\mysql_data');
if (is_dir($localizaVipDb)) {
    robocopy($localizaVipDb, $backup . '\\localiza_vip');
}
if (is_file($dadosDb)) {
    mkdir($backup . '\\dados_db', 0777, true);
    copy($dadosDb, $backup . '\\dados_db\\dados.db');
    logLine('dados.db copiado para backup.');
}
logLine('Backup em: ' . $backup);

// ETAPA 2 — PARAR MARIADB
logLine('--- ETAPA 2: PARAR mysqld ---');
run('taskkill /F /IM mysqld.exe');
sleep(4);

// ETAPA 3 — RENOMEAR mysql\ (nao apagar)
logLine('--- ETAPA 3: RENOMEAR mysql\\ ---');
$mysqlDir = $mysqlData . '\\mysql';
$mysqlAntigo = $mysqlData . '\\mysql_ANTIGO_' . $ts;

if (is_dir($mysqlDir)) {
    robocopy($mysqlDir, $backup . '\\mysql_ANTIGO_copia');
    if (! rename($mysqlDir, $mysqlAntigo)) {
        logLine('ERRO: falha ao renomear mysql para ' . $mysqlAntigo);
        exit(1);
    }
    logLine('Renomeado: ' . $mysqlAntigo);
} else {
    logLine('AVISO: pasta mysql ja ausente — mysql_install_db criara nova.');
}

// ETAPA 4 — REMOVER aria_log* (com backup, nao toca em mais nada)
logLine('--- ETAPA 4: aria_log ---');
mkdir($backup . '\\aria_logs_removidos', 0777, true);
$ariaControl = $mysqlData . '\\aria_log_control';
if (is_file($ariaControl)) {
    copy($ariaControl, $backup . '\\aria_logs_removidos\\aria_log_control');
    unlink($ariaControl);
    logLine('Removido aria_log_control (copia no backup).');
}
foreach (glob($mysqlData . '\\aria_log.*') ?: [] as $f) {
    if (basename($f) === 'aria_log_control') {
        continue;
    }
    copy($f, $backup . '\\aria_logs_removidos\\' . basename($f));
    unlink($f);
    logLine('Removido ' . basename($f) . ' (copia no backup).');
}

// ETAPA 5 — mysql_install_db (recria SOMENTE tabelas de sistema)
logLine('--- ETAPA 5: mysql_install_db ---');
$installOut = run('"' . $installDb . '" --datadir="' . $mysqlData . '"', $installCode);
if ($installCode !== 0) {
    logLine('ERRO: mysql_install_db falhou.');
    exit(1);
}

// ETAPA 6 — INICIAR MARIADB
logLine('--- ETAPA 6: INICIAR mysqld ---');
pclose(popen('start /B "" "' . $mysqld . '" --defaults-file="' . $myIni . '" --standalone', 'r'));

$online = false;
for ($i = 0; $i < 45; $i++) {
    sleep(2);
    if (mysqlOnline()) {
        $online = true;
        break;
    }
}

// ETAPA 7 — VALIDAR
logLine('--- ETAPA 7: VALIDACAO ---');
$report = [];
$report[] = '=== RECUPERACAO MARIADB ===';
$report[] = 'Data: ' . date('c');
$report[] = 'Backup: ' . $backup;
$report[] = 'mysql_ANTIGO: ' . (is_dir($mysqlAntigo) ? $mysqlAntigo : 'N/A');
$report[] = 'Codigo Laravel: NAO ALTERADO';
$report[] = 'dados.db: NAO ALTERADO (apenas copia no backup)';
$report[] = 'localiza_vip pasta: PRESERVADA em ' . $localizaVipDb;
$report[] = '';

if ($online) {
    $report[] = 'MariaDB: ONLINE';
    $showDb = run('"' . $mysql . '" -u root -e "SHOW DATABASES;"');
    $report[] = '';
    $report[] = '--- SHOW DATABASES ---';
    $report[] = $showDb;

    $lvExists = trim(run('"' . $mysql . '" -u root -N -e "SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=\'localiza_vip\';"'));
    $report[] = '';
    $report[] = 'localiza_vip existe: ' . ($lvExists === '1' ? 'SIM' : 'NAO');

    if ($lvExists === '1') {
        $tables = run('"' . $mysql . '" -u root -e "USE localiza_vip; SHOW TABLES;"');
        $report[] = '';
        $report[] = '--- SHOW TABLES localiza_vip ---';
        $report[] = $tables;
    }
} else {
    $report[] = 'MariaDB: OFFLINE';
    $errLog = $mysqlData . '\\mysql_error.log';
    if (is_file($errLog)) {
        $lines = file($errLog, FILE_IGNORE_NEW_LINES) ?: [];
        $report[] = '';
        $report[] = '--- Ultimas linhas mysql_error.log ---';
        $report[] = implode(PHP_EOL, array_slice($lines, -25));
    }
}

$reportText = implode(PHP_EOL, $report);
file_put_contents($reportFile, $reportText);
file_put_contents($projeto . '\\storage\\logs\\RECOVERY_MARIADB_REPORT.txt', $reportText);

echo PHP_EOL . $reportText . PHP_EOL;
logLine('Relatorio: ' . $reportFile);

exit($online ? 0 : 2);
