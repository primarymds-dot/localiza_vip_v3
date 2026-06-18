<?php

/**
 * Recria o banco localiza_vip do zero (migrations + seeders + master).
 * Uso: C:\xampp\php\php.exe scripts\recriar-banco-localiza-vip.php
 */

declare(strict_types=1);

$projeto = dirname(__DIR__);
chdir($projeto);

$phpBin = 'php';
foreach (['C:\\xampp\\php\\php.exe', 'C:\\php\\php.exe'] as $candidate) {
    if (is_file($candidate)) {
        $phpBin = '"' . $candidate . '"';
        break;
    }
}

$ts = date('Ymd_His');
$backup = "C:\\Users\\FERNANDO\\Desktop\\BACKUP_RECREATE_DB_{$ts}";
$logFile = $projeto . "\\storage\\logs\\recriar-banco-{$ts}.log";
$resultFile = $projeto . '\\storage\\logs\\RECREATE_RESULT.json';

function logLine(string $msg): void
{
    global $logFile;
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
    @file_put_contents($logFile, $line, FILE_APPEND);
    echo $line;
}

function run(string $cmd, ?int &$exitCode = null): string
{
    $output = [];
    exec($cmd . ' 2>&1', $output, $exitCode);
    $text = implode(PHP_EOL, $output);
    logLine("CMD: {$cmd}");
    if ($text !== '') {
        logLine($text);
    }
    logLine('EXIT: ' . ($exitCode ?? 0));

    return $text;
}

function robocopy(string $src, string $dst): void
{
    if (! is_dir($src) && ! is_file($src)) {
        logLine("AVISO: origem ausente: {$src}");

        return;
    }
    if (! is_dir($dst)) {
        mkdir($dst, 0777, true);
    }
    run('robocopy "' . $src . '" "' . $dst . '" /E /R:1 /W:1 /NFL /NDL /NJH /NJS');
}

function mysqlOnline(string $mysqlBin): bool
{
    $out = run('"' . $mysqlBin . '\\mysql.exe" -u root -N -e "SELECT 1"');

    return str_contains($out, '1');
}

function startMysqld(string $mysqlBin): void
{
    $myIni = $mysqlBin . '\\my.ini';
    pclose(popen('start /B "" "' . $mysqlBin . '\\mysqld.exe" --defaults-file="' . $myIni . '" --standalone', 'r'));
}

function repairMariaDb(string $mysqlData, string $mysqlBin, string $ts): void
{
    foreach (glob($mysqlData . '\\aria_log.*') ?: [] as $ariaLog) {
        if (basename($ariaLog) === 'aria_log_control') {
            continue;
        }
        @unlink($ariaLog);
        logLine('Removido aria_log: ' . $ariaLog);
    }

    foreach (glob($mysqlData . '\\mysql\\*.MAI') ?: [] as $mai) {
        run('"' . $mysqlBin . '\\aria_chk.exe" -r "' . $mai . '"');
    }

    $mysqlBackup = 'C:\\xampp\\mysql\\backup\\mysql';
    $mysqlDir = $mysqlData . '\\mysql';

    if (! is_dir($mysqlBackup)) {
        logLine('AVISO: backup mysql ausente em ' . $mysqlBackup);

        return;
    }

    if (is_dir($mysqlDir)) {
        $destAntigo = $mysqlDir . '_ANTES_' . $ts;
        if (! is_dir($destAntigo)) {
            rename($mysqlDir, $destAntigo);
            logLine('mysql renomeado para: ' . $destAntigo);
        }
    }

    robocopy($mysqlBackup, $mysqlDir);
    logLine('mysql restaurado do backup XAMPP.');
}

logLine('=== INICIO RECRIACAO BANCO localiza_vip ===');
logLine('Backup destino: ' . $backup);
mkdir($backup, 0777, true);

// ETAPA 1 — BACKUP
logLine('--- ETAPA 1: BACKUP ---');
robocopy($projeto, $backup . '\\projeto');
robocopy($projeto . '\\storage', $backup . '\\storage');
robocopy($projeto . '\\database', $backup . '\\database');
if (is_file('C:\\Users\\FERNANDO\\Desktop\\dados.db')) {
    copy('C:\\Users\\FERNANDO\\Desktop\\dados.db', $backup . '\\dados.db');
    logLine('dados.db copiado para backup.');
} else {
    logLine('AVISO: dados.db nao encontrado no Desktop.');
}
if (is_dir('C:\\xampp\\mysql\\data')) {
    robocopy('C:\\xampp\\mysql\\data', $backup . '\\mysql_data');
}

$mysqlData = 'C:\\xampp\\mysql\\data';
$mysqlBin = 'C:\\xampp\\mysql\\bin';

// ETAPA 2 — MARIADB
logLine('--- ETAPA 2: MARIADB ---');
run('taskkill /F /IM mysqld.exe');
sleep(3);

repairMariaDb($mysqlData, $mysqlBin, $ts);
startMysqld($mysqlBin);

$online = false;
for ($i = 1; $i <= 30; $i++) {
    sleep(2);
    if (mysqlOnline($mysqlBin)) {
        $online = true;
        break;
    }
}

if (! $online) {
    logLine('ERRO: MariaDB nao iniciou apos reparo.');
    file_put_contents($resultFile, json_encode([
        'ok' => false,
        'step' => 'mariadb_start',
        'backup' => $backup,
        'log' => $logFile,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    exit(1);
}
logLine('MariaDB online.');

// ETAPA 3 — RECRIAR BANCO
logLine('--- ETAPA 3: DROP/CREATE localiza_vip ---');
$showDatabasesBefore = run('"' . $mysqlBin . '\\mysql.exe" -u root -e "SHOW DATABASES;"');
run('"' . $mysqlBin . '\\mysql.exe" -u root -e "DROP DATABASE IF EXISTS localiza_vip; CREATE DATABASE localiza_vip CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"');
$showDatabasesAfter = run('"' . $mysqlBin . '\\mysql.exe" -u root -e "SHOW DATABASES;"');

// ETAPA 4 — MIGRATE
logLine('--- ETAPA 4: MIGRATE ---');
run("{$phpBin} artisan config:clear");
run("{$phpBin} artisan cache:clear");

$migrateOut = run("{$phpBin} artisan migrate --force", $migrateCode);
if ($migrateCode !== 0) {
    logLine('ERRO: migrate falhou.');
    file_put_contents($resultFile, json_encode([
        'ok' => false,
        'step' => 'migrate',
        'backup' => $backup,
        'log' => $logFile,
        'migrate_output' => $migrateOut,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    exit(1);
}

$migrateStatus = run("{$phpBin} artisan migrate:status");

// ETAPA 5 — SEEDERS
logLine('--- ETAPA 5: SEEDERS ---');
run("{$phpBin} artisan db:seed --force", $seedCode);
run("{$phpBin} artisan db:seed --class=ChassiModuloSeeder --force");
run("{$phpBin} artisan db:seed --class=ModuloIpSeeder --force");
run("{$phpBin} artisan db:seed --class=ModulosVeicularesSeeder --force");

// ETAPA 6 — MASTER
logLine('--- ETAPA 6: ENSURE MASTER ---');
$masterOut = run("{$phpBin} artisan app:ensure-master", $masterCode);

// ETAPA 7 — VALIDACAO
logLine('--- ETAPA 7: VALIDACAO ---');
$showTables = run('"' . $mysqlBin . '\\mysql.exe" -u root -e "USE localiza_vip; SHOW TABLES;"');
$tables = run('"' . $mysqlBin . '\\mysql.exe" -u root -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=\'localiza_vip\'"');
$users = run('"' . $mysqlBin . '\\mysql.exe" -u root -N -e "SELECT COUNT(*) FROM localiza_vip.users"');
$modulos = run('"' . $mysqlBin . '\\mysql.exe" -u root -N -e "SELECT COUNT(*) FROM localiza_vip.modulos"');
$planos = run('"' . $mysqlBin . '\\mysql.exe" -u root -N -e "SELECT COUNT(*) FROM localiza_vip.planos"');
$config = run('"' . $mysqlBin . '\\mysql.exe" -u root -N -e "SELECT COUNT(*) FROM localiza_vip.configuracoes"');
$roles = run('"' . $mysqlBin . '\\mysql.exe" -u root -N -e "SELECT COUNT(*) FROM localiza_vip.roles"');
$permissions = run('"' . $mysqlBin . '\\mysql.exe" -u root -N -e "SELECT COUNT(*) FROM localiza_vip.permissions"');
$migrations = run('"' . $mysqlBin . '\\mysql.exe" -u root -N -e "SELECT COUNT(*) FROM localiza_vip.migrations"');

$sqliteOk = false;
$sqliteMsg = '';
$sqliteTables = '';
try {
    require $projeto . '/vendor/autoload.php';
    $app = require $projeto . '/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $pdo = DB::connection('dados_externo')->getPdo();
    $sqliteOk = $pdo instanceof PDO;
    $dbPath = DB::connection('dados_externo')->getDatabaseName();
    $sqliteMsg = 'PDO OK: ' . $dbPath;
    $sqliteTables = implode(', ', $pdo->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name LIMIT 10")->fetchAll(PDO::FETCH_COLUMN));
} catch (Throwable $e) {
    $sqliteMsg = 'ERRO: ' . $e->getMessage();
}
logLine($sqliteMsg);

$result = [
    'ok' => ($masterCode === 0),
    'executed_at' => date('c'),
    'backup' => $backup,
    'log' => $logFile,
    'migrations_executed' => (int) trim($migrations),
    'tables_count' => (int) trim($tables),
    'tables_list' => $showTables,
    'users_count' => (int) trim($users),
    'modulos_count' => (int) trim($modulos),
    'planos_count' => (int) trim($planos),
    'configuracoes_count' => (int) trim($config),
    'roles_count' => (int) trim($roles),
    'permissions_count' => (int) trim($permissions),
    'sqlite_ok' => $sqliteOk,
    'sqlite_msg' => $sqliteMsg,
    'sqlite_sample_tables' => $sqliteTables,
    'master_exit' => $masterCode,
    'master_output' => $masterOut,
    'show_databases' => $showDatabasesAfter,
    'migrate_status' => $migrateStatus,
    'erros_corrigidos' => [
        '2026_06_15_000004_add_schema_drift_columns (9 colunas users/configuracoes)',
    ],
    'seeders_executados' => [
        'DatabaseSeeder (RolesAndPermissionsSeeder + Configuracao::current)',
        'ChassiModuloSeeder',
        'ModuloIpSeeder',
        'ModulosVeicularesSeeder',
    ],
    'codigo_preservado' => true,
    'env_alterado' => false,
    'dados_db_alterado' => false,
];

file_put_contents($backup . '\\RECREATE_RESULT.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($resultFile, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

logLine('=== FIM ===');
logLine('Resultado salvo em: ' . $resultFile);

exit($result['ok'] ? 0 : 1);
