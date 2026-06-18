<?php

declare(strict_types=1);

$raiz = dirname(__DIR__);
require $raiz . '/vendor/autoload.php';

$app = require $raiz . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$origem = $argv[1] ?? 'C:\\Users\\FERNANDO\\.cursor\\projects\\c-Users-FERNANDO-Desktop-localiza-vip\\assets\\c__Users_FERNANDO_AppData_Roaming_Cursor_User_workspaceStorage_0c4e7e0d0059aca3165b525dbd2c5703_images_WhatsApp_Image_2026-06-16_at_09.39.23-8f11fa74-3e3b-43a8-9fc1-568c803d3b4d.png';

if (! is_file($origem)) {
    fwrite(STDERR, "Arquivo de origem não encontrado: {$origem}\n");
    exit(1);
}

$destinos = [
    $raiz . '/public/assets/brand/localiza-vip-logo.png',
    $raiz . '/resources/brand/localiza-vip-logo.png',
];

foreach ($destinos as $destino) {
    $dir = dirname($destino);

    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

if (! \App\Support\LogoLocalizaVip::importarDe($origem)) {
    fwrite(STDERR, "Falha ao importar logo de: {$origem}\n");
    exit(1);
}

foreach ($destinos as $destino) {
    echo "OK: {$destino} (" . filesize($destino) . " bytes)\n";
}

echo "Logo do sistema atualizada com fundo transparente.\n";
