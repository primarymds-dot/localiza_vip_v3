<?php
// Auditoria somente leitura — nao altera nada
header('Content-Type: text/plain; charset=utf-8');
$dir = 'C:\\xampp\\mysql\\data\\localiza_vip';
if (!is_dir($dir)) { echo "ERRO: pasta ausente\n"; exit(1); }
$files = glob($dir . '\\*.ibd') ?: [];
sort($files);
echo "TOTAL_IBD=" . count($files) . "\n";
foreach ($files as $f) {
    $s = stat($f);
    echo basename($f) . "\t" . $s['size'] . "\t" . date('Y-m-d H:i:s', $s['mtime']) . "\n";
}
