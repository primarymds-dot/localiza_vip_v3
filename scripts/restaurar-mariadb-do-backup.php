<?php

/**
 * 1. Backup completo do estado atual (com erro)
 * 2. Substitui APENAS mysql\ corrompido pelo backup limpo do XAMPP
 * 3. Remove aria_log corrompidos
 * 4. Inicia MariaDB e valida
 *
 * NAO altera: codigo Laravel, .env, dados.db, localiza_vip, ibdata1, .ibd
 * NAO executa: artisan, migrate, DROP DATABASE
 */

declare(strict_types=1);

$projeto = dirname(__DIR__);
$ts = date('Ymd_His');
$backup = "C:\\Users\\FERNANDO\\Desktop\\BACKUP_ANTES_RESTAURAR_{$ts}";
$logFile = $projeto . "\\storage\\logs\\restaurar-mariadb-{$ts}.log";
$reportFile = $projeto . '\\storage\\logs\\RESTAURAR_MARIADB_REPORT.txt';

$mysqlData = 'C:\\xampp\\mysql\\data';
$mysqlBackup = 'C:\\xampp\\mysql\\backup';
$mysqlBackupMysql = $mysqlBackup . '\\mysql';
$mysqlBin = 'C:\\xampp\\mysql\\bin';
$localizaVipDb = $mysqlData . '\\localiza_vip';
$dadosDb = 'C:\\Users\\FERNANDO\\Desktop\\dados.db';

$mysqld = $mysqlBin . '\\mysqld.exe';
$mysql = $mysqlBin . '\\mysql.exe';
$myIni = $mysqlBin . '\\my.ini';
$installDb = $mysqlBin . '\\mysql_install_db.exe';

function logLine(string $msg): void
{
    global $logFile;
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
    @mkdir(dirname($logFile), 0777, true);
    file_put_contents($logFile, $line, FILE_APPEND);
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

function startMysqld(): void
{
    global $mysqld, $myIni;
    pclose(popen('start /B "" "' . $mysqld . '" --defaults-file="' . $myIni . '" --standalone', 'r'));
}

function waitMysql(int $seconds = 90): bool
{
    for ($i = 0; $i < $seconds; $i += 2) {
        sleep(2);
        if (mysqlOnline()) {
            return true;
        }
    }

    return false;
}

// ============================================================================
logLine('=== RESTAURAR MARIADB DO BACKUP XAMPP (sem apagar dados) ===');
mkdir($backup, 0777, true);

// ETAPA 1 — BACKUP do que esta com erro (antes de qualquer mudanca)
logLine('--- ETAPA 1: BACKUP estado atual (com erro) ---');
robocopy($mysqlData, $backup . '\\mysql_data');
if (is_dir($localizaVipDb)) {
    robocopy($localizaVipDb, $backup . '\\localiza_vip');
}
if (is_file($dadosDb)) {
    mkdir($backup . '\\dados_db', 0777, true);
    copy($dadosDb, $backup . '\\dados_db\\dados.db');
}
logLine('Backup salvo em: ' . $backup);

// ETAPA 2 — Parar MariaDB
logLine('--- ETAPA 2: Parar mysqld ---');
run('taskkill /F /IM mysqld.exe');
sleep(4);

// ETAPA 3 — Renomear mysql corrompido (nao apagar)
logLine('--- ETAPA 3: Renomear mysql corrompido ---');
$mysqlDir = $mysqlData . '\\mysql';
$mysqlCorrompido = $mysqlData . '\\mysql_CORROMPIDO_' . $ts;

if (is_dir($mysqlDir)) {
    if (! rename($mysqlDir, $mysqlCorrompido)) {
        logLine('ERRO: nao foi possivel renomear mysql corrompido.');
        exit(1);
    }
    logLine('Renomeado para: ' . $mysqlCorrompido);
    robocopy($mysqlCorrompido, $backup . '\\mysql_CORROMPIDO_copia');
}

// ETAPA 4 — Copiar mysql limpo do backup XAMPP
logLine('--- ETAPA 4: Copiar mysql limpo de C:\\xampp\\mysql\\backup\\mysql ---');
if (! is_dir($mysqlBackupMysql)) {
    logLine('ERRO: backup XAMPP nao encontrado: ' . $mysqlBackupMysql);
    exit(1);
}
robocopy($mysqlBackupMysql, $mysqlDir);
logLine('mysql\\ restaurado do backup XAMPP.');

// ETAPA 5 — Remover aria_log corrompidos (com copia no backup)
logLine('--- ETAPA 5: Limpar aria_log ---');
mkdir($backup . '\\aria_logs_removidos', 0777, true);
foreach (glob($mysqlData . '\\aria_log*') ?: [] as $f) {
    if (! is_file($f)) {
        continue;
    }
    copy($f, $backup . '\\aria_logs_removidos\\' . basename($f));
    unlink($f);
    logLine('Removido: ' . basename($f));
}
@unlink($mysqlData . '\\ib_buffer_pool');

// NAO substituir ibdata1 / ib_logfile do backup — preserva localiza_vip
logLine('ibdata1 e localiza_vip: PRESERVADOS (nao copiados do backup XAMPP).');

// ETAPA 6 — Iniciar MariaDB
logLine('--- ETAPA 6: Iniciar MariaDB ---');
startMysqld();
$online = waitMysql(90);

// Se falhar, tentar mysql_install_db (so recria mysql\ se pasta existir mas corrompida)
if (! $online && is_file($installDb)) {
    logLine('AVISO: primeira tentativa falhou. Tentando mysql_install_db...');
    if (is_dir($mysqlDir)) {
        $mysqlFalha = $mysqlData . '\\mysql_FALHA_' . $ts;
        rename($mysqlDir, $mysqlFalha);
    }
    run('"' . $installDb . '" --datadir="' . $mysqlData . '"', $installCode);
    startMysqld();
    $online = waitMysql(90);
}

// ETAPA 7 — Validacao
logLine('--- ETAPA 7: Validacao ---');
$report = [];
$report[] = '=== RESTAURACAO MARIADB ===';
$report[] = 'Data: ' . date('c');
$report[] = 'Backup estado com erro: ' . $backup;
$report[] = 'mysql corrompido renomeado: ' . (is_dir($mysqlCorrompido ?? '') ? $mysqlCorrompido : 'N/A');
$report[] = 'Fonte mysql limpo: ' . $mysqlBackupMysql;
$report[] = 'Codigo Laravel: NAO ALTERADO';
$report[] = 'dados.db: NAO ALTERADO';
$report[] = 'ibdata1 / localiza_vip: PRESERVADOS';
$report[] = '';

if ($online) {
    $report[] = 'MariaDB: ONLINE';
    $report[] = '';
    $report[] = run('"' . $mysql . '" -u root -e "SHOW DATABASES;"');
    $lv = trim(run('"' . $mysql . '" -u root -N -e "SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=\'localiza_vip\';"'));
    $report[] = '';
    $report[] = 'localiza_vip existe: ' . ($lv === '1' ? 'SIM' : 'NAO');
    if ($lv === '1') {
        $report[] = run('"' . $mysql . '" -u root -e "USE localiza_vip; SHOW TABLES;"');
        $report[] = run('"' . $mysql . '" -u root -N -e "SELECT COUNT(*) AS users FROM localiza_vip.users"');
    }
    $report[] = '';
    $report[] = 'Proximo passo: php artisan serve';
} else {
    $report[] = 'MariaDB: OFFLINE';
    $err = $mysqlData . '\\mysql_error.log';
    if (is_file($err)) {
        $lines = file($err, FILE_IGNORE_NEW_LINES) ?: [];
        $report[] = implode(PHP_EOL, array_slice($lines, -30));
    }
}

$text = implode(PHP_EOL, $report);
file_put_contents($reportFile, $text);
file_put_contents($backup . '\\RESTAURAR_MARIADB_REPORT.txt', $text);

echo PHP_EOL . $text . PHP_EOL;
logLine('Relatorio: ' . $reportFile);

exit($online ? 0 : 2);
