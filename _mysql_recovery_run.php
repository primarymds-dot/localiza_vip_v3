<?php
/**
 * Recuperação MariaDB — Localiza VIP
 * Backup completo + reparo Aria (sem mysql_install_db, sem tocar localiza_vip).
 */
declare(strict_types=1);

$ts = date('Ymd_His');
$backupRoot = "C:\\Users\\FERNANDO\\Desktop\\BACKUP_LOCALIZA_VIP_{$ts}";
$logFile = $backupRoot . '\\RECOVERY_LOG.txt';
$reportFile = $backupRoot . '\\RECOVERY_REPORT.txt';

$paths = [
    'projeto' => 'C:\\Users\\FERNANDO\\Desktop\\localiza_vip',
    'storage' => 'C:\\Users\\FERNANDO\\Desktop\\localiza_vip\\storage',
    'database' => 'C:\\Users\\FERNANDO\\Desktop\\localiza_vip\\database',
    'dados_db' => 'C:\\Users\\FERNANDO\\Desktop\\dados.db',
    'mysql_data' => 'C:\\xampp\\mysql\\data',
];

$mysqlBin = 'C:\\xampp\\mysql\\bin';
$ariaChk = $mysqlBin . '\\aria_chk.exe';
$mysqlExe = $mysqlBin . '\\mysql.exe';
$mysqldExe = $mysqlBin . '\\mysqld.exe';
$myIni = 'C:\\xampp\\mysql\\bin\\my.ini';
$errorLog = 'C:\\xampp\\mysql\\data\\mysql_error.log';

$log = [];
$changed = [];

function writeln(string $msg): void
{
    global $log;
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg;
    $log[] = $line;
    echo $line . PHP_EOL;
}

function run(string $cmd, int &$exitCode = 0): string
{
    writeln("CMD: {$cmd}");
    $out = [];
    exec($cmd . ' 2>&1', $out, $exitCode);
    $text = implode(PHP_EOL, $out);
    if ($text !== '') {
        writeln($text);
    }
    writeln("EXIT: {$exitCode}");

    return $text;
}

function robocopy(string $src, string $dest, array $excludeDirs = []): array
{
    if (!is_dir($src) && !is_file($src)) {
        return ['ok' => false, 'message' => "Origem não encontrada: {$src}"];
    }

    if (is_file($src)) {
        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0777, true);
        }
        $ok = copy($src, $dest);

        return [
            'ok' => $ok,
            'message' => $ok ? 'arquivo copiado' : 'falha ao copiar arquivo',
            'bytes' => $ok ? filesize($dest) : 0,
        ];
    }

    if (!is_dir($dest)) {
        mkdir($dest, 0777, true);
    }

    $excludeArgs = '';
    foreach ($excludeDirs as $dir) {
        $excludeArgs .= ' /XD ' . escapeshellarg($dir);
    }

    $cmd = 'robocopy ' . escapeshellarg($src) . ' ' . escapeshellarg($dest) . ' /E /COPY:DAT /R:1 /W:1 /NFL /NDL /NJH /NJS' . $excludeArgs;
    $out = run($cmd, $code);
  // robocopy: 0-7 = success
    $ok = $code >= 0 && $code <= 7;

    return ['ok' => $ok, 'message' => $out, 'exit' => $code];
}

function dirSize(string $path): int
{
    if (is_file($path)) {
        return (int) filesize($path);
    }
    if (!is_dir($path)) {
        return 0;
    }
    $size = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        $size += $file->getSize();
    }

    return $size;
}

function tailFile(string $path, int $lines = 40): string
{
    if (!is_readable($path)) {
        return "(não legível: {$path})";
    }
    $content = file($path, FILE_IGNORE_NEW_LINES);
    if ($content === false) {
        return '(falha ao ler log)';
    }

    return implode(PHP_EOL, array_slice($content, -$lines));
}

// --- INÍCIO ---
writeln('=== RECUPERAÇÃO MARIADB LOCALIZA VIP ===');
mkdir($backupRoot, 0777, true);
writeln("Backup root: {$backupRoot}");

// 1) BACKUP
writeln('--- ETAPA 1: BACKUP ---');
$backupResults = [];

$backupResults['projeto'] = robocopy(
    $paths['projeto'],
    $backupRoot . '\\projeto',
    ['node_modules', 'vendor', '.git']
);
$backupResults['storage'] = robocopy($paths['storage'], $backupRoot . '\\storage');
$backupResults['database'] = robocopy($paths['database'], $backupRoot . '\\database');

if (is_file($paths['dados_db'])) {
    $backupResults['dados_db'] = robocopy($paths['dados_db'], $backupRoot . '\\dados_db\\dados.db');
} else {
    $backupResults['dados_db'] = ['ok' => false, 'message' => 'dados.db não encontrado em Desktop'];
}

$backupResults['mysql_data'] = robocopy($paths['mysql_data'], $backupRoot . '\\mysql_data');

foreach ($backupResults as $name => $result) {
    writeln("Backup [{$name}]: " . ($result['ok'] ? 'OK' : 'FALHA') . ' — ' . ($result['message'] ?? ''));
}

$backupOk = $backupResults['mysql_data']['ok'] && $backupResults['projeto']['ok'];
if (!$backupOk) {
    writeln('ERRO: Backup crítico incompleto. Abortando reparo.');
    file_put_contents($logFile, implode(PHP_EOL, $log));
    exit(1);
}

// 2) RELATÓRIO PRÉ-REPARO
writeln('--- ETAPA 2: DIAGNÓSTICO PRÉ-REPARO ---');
$critical = [
    'localiza_vip_dir' => $paths['mysql_data'] . '\\localiza_vip',
    'users.ibd' => $paths['mysql_data'] . '\\localiza_vip\\users.ibd',
    'configuracoes.ibd' => $paths['mysql_data'] . '\\localiza_vip\\configuracoes.ibd',
    'modulos.ibd' => $paths['mysql_data'] . '\\localiza_vip\\modulos.ibd',
    'planos.ibd' => $paths['mysql_data'] . '\\localiza_vip\\planos.ibd',
    'ibdata1' => $paths['mysql_data'] . '\\ibdata1',
    'plugin.MAD' => $paths['mysql_data'] . '\\mysql\\plugin.MAD',
    'plugin.MAI' => $paths['mysql_data'] . '\\mysql\\plugin.MAI',
];

$preState = [];
foreach ($critical as $label => $file) {
    $exists = file_exists($file);
    $size = $exists ? (is_dir($file) ? dirSize($file) : filesize($file)) : 0;
    $preState[$label] = ['exists' => $exists, 'bytes' => $size];
    writeln("{$label}: " . ($exists ? "SIM ({$size} bytes)" : 'NÃO'));
}

$dbDirs = array_values(array_filter(scandir($paths['mysql_data']) ?: [], function ($d) use ($paths) {
    return $d !== '.' && $d !== '..' && is_dir($paths['mysql_data'] . '\\' . $d);
}));
writeln('Pastas em mysql/data: ' . implode(', ', $dbDirs));

writeln('--- mysql_error.log (últimas 35 linhas) ---');
writeln(tailFile($errorLog, 35));

// 3) REPARO ARIA (sem tocar localiza_vip)
writeln('--- ETAPA 3: REPARO SEGURO ARIA ---');

run('taskkill /F /IM mysqld.exe', $killCode);
sleep(3);

$ariaBackupDir = $backupRoot . '\\aria_logs_antes_reparo';
mkdir($ariaBackupDir, 0777, true);

foreach (glob($paths['mysql_data'] . '\\aria_log*') ?: [] as $ariaFile) {
    $dest = $ariaBackupDir . '\\' . basename($ariaFile);
    if (copy($ariaFile, $dest)) {
        writeln("Backup aria: {$ariaFile} -> {$dest}");
        if (unlink($ariaFile)) {
            $changed[] = "DELETADO (após backup): {$ariaFile}";
            writeln("Removido: {$ariaFile}");
        }
    }
}

$madFiles = glob($paths['mysql_data'] . '\\mysql\\*.MAD') ?: [];
writeln('Arquivos .MAD em mysql/: ' . count($madFiles));

foreach ($madFiles as $mad) {
    $cmd = escapeshellarg($ariaChk) . ' -r ' . escapeshellarg($mad);
    run($cmd, $chkCode);
    $changed[] = "aria_chk -r em {$mad} (exit {$chkCode})";
}

// Iniciar mysqld em background
writeln('Iniciando mysqld...');
$startCmd = 'start "" /B ' . escapeshellarg($mysqldExe) . ' --defaults-file=' . escapeshellarg($myIni) . ' --standalone';
pclose(popen($startCmd, 'r'));

$ready = false;
for ($i = 0; $i < 30; $i++) {
    sleep(2);
    run(escapeshellarg($mysqlExe) . ' -u root -N -e "SELECT 1"', $pingCode);
    if ($pingCode === 0) {
        $ready = true;
        writeln('MySQL respondeu após ' . (($i + 1) * 2) . 's');
        break;
    }
}

$queryOutput = '';
if ($ready) {
    writeln('--- ETAPA 4: VALIDAÇÃO SQL ---');
    $queries = [
        'SHOW DATABASES;',
        'USE localiza_vip; SHOW TABLES;',
        'USE localiza_vip; SELECT COUNT(*) AS users_count FROM users;',
        'USE localiza_vip; SELECT COUNT(*) AS configuracoes_count FROM configuracoes;',
        'USE localiza_vip; SELECT COUNT(*) AS modulos_count FROM modulos;',
        'USE localiza_vip; SELECT COUNT(*) AS planos_count FROM planos;',
    ];
    foreach ($queries as $q) {
        $out = run(escapeshellarg($mysqlExe) . ' -u root -e ' . escapeshellarg($q));
        $queryOutput .= "\n--- {$q} ---\n{$out}\n";
    }
} else {
    writeln('MySQL NÃO respondeu após 60s');
    writeln('--- mysql_error.log pós-tentativa ---');
    writeln(tailFile($errorLog, 45));
}

// 5) RELATÓRIO FINAL
$report = [];
$report[] = '=== RELATÓRIO FINAL RECUPERAÇÃO MARIADB ===';
$report[] = 'Data: ' . date('c');
$report[] = 'Backup: ' . $backupRoot;
$report[] = '';
$report[] = '--- BACKUPS ---';
foreach ($backupResults as $name => $r) {
    $report[] = "{$name}: " . ($r['ok'] ? 'OK' : 'FALHA');
}
$report[] = '';
$report[] = '--- ESTADO PRÉ-REPARO (arquivos críticos) ---';
foreach ($preState as $label => $st) {
    $report[] = "{$label}: " . ($st['exists'] ? "presente ({$st['bytes']} bytes)" : 'ausente');
}
$report[] = '';
$report[] = 'Bancos/pastas em mysql/data: ' . implode(', ', $dbDirs);
$report[] = '';
$report[] = '--- ALTERAÇÕES REALIZADAS ---';
$report[] = $changed ? implode(PHP_EOL, $changed) : '(nenhuma)';
$report[] = '';
$report[] = '--- PRESERVADO (não alterado) ---';
$report[] = '- Pasta localiza_vip e todos os .ibd';
$report[] = '- ibdata1, ib_logfile*';
$report[] = '- Projeto Laravel, storage, database, dados.db (somente cópia)';
$report[] = '';
$report[] = 'MySQL iniciou: ' . ($ready ? 'SIM' : 'NÃO');
$report[] = '';
$report[] = '--- RESULTADO DAS QUERIES ---';
$report[] = $queryOutput !== '' ? $queryOutput : '(queries não executadas — MySQL offline)';
$report[] = '';
$report[] = '--- mysql_error.log (final) ---';
$report[] = tailFile($errorLog, 40);

$reportText = implode(PHP_EOL, $report);
file_put_contents($logFile, implode(PHP_EOL, $log));
file_put_contents($reportFile, $reportText);

writeln('=== FIM ===');
writeln("Log: {$logFile}");
writeln("Relatório: {$reportFile}");
echo PHP_EOL . $reportText;
