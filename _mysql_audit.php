<?php
$report = [];
function listDir(string $path): array {
    $out = ['path' => $path, 'exists' => is_dir($path), 'entries' => []];
    if (!$out['exists']) return $out;
    foreach (scandir($path) as $name) {
        if ($name === '.' || $name === '..') continue;
        $full = $path . DIRECTORY_SEPARATOR . $name;
        $out['entries'][] = [
            'name' => $name,
            'type' => is_dir($full) ? 'dir' : 'file',
            'size' => is_file($full) ? filesize($full) : null,
            'mtime' => date('Y-m-d H:i:s', filemtime($full)),
        ];
    }
    usort($out['entries'], fn($a, $b) => strcasecmp($a['name'], $b['name']));
    return $out;
}
function checkFile(string $path): array {
    return [
        'path' => $path,
        'name' => basename($path),
        'exists' => file_exists($path),
        'size' => file_exists($path) ? filesize($path) : null,
        'mtime' => file_exists($path) ? date('Y-m-d H:i:s', filemtime($path)) : null,
    ];
}
$data = 'C:\\xampp\\mysql\\data';
$report['data'] = listDir($data);
$report['localiza_vip'] = listDir($data . '\\localiza_vip');
$report['mysql'] = listDir($data . '\\mysql');
$report['backup'] = listDir('C:\\xampp\\mysql\\backup');
$critical = ['ibdata1','ibtmp1','ib_logfile0','ib_logfile1','aria_log_control','aria_log.00000001'];
$report['critical'] = array_map(fn($f) => checkFile($data . '\\' . $f), $critical);
file_put_contents(__DIR__ . '/_mysql_audit_result.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo file_get_contents(__DIR__ . '/_mysql_audit_result.json');
