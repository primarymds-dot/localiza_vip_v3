<?php

declare(strict_types=1);

$raiz = dirname(__DIR__);
require $raiz . '/vendor/autoload.php';

$app = require $raiz . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$logo = $raiz . '/public/assets/brand/localiza-vip-logo.png';

if (! is_file($logo)) {
    \App\Support\LogoLocalizaVip::garantir();
}

if (! is_file($logo)) {
    fwrite(STDERR, "Logo não encontrada em public/assets/brand/localiza-vip-logo.png\n");
    exit(1);
}

$jaTransparente = \App\Support\LogoFundoTransparente::possuiFundoTransparente($logo);
echo $jaTransparente
    ? "Cantos já transparentes — reprocessando mesmo assim...\n"
    : "Fundo preto detectado nos cantos — removendo...\n";

if (! \App\Support\LogoFundoTransparente::removerFundoPreto($logo)) {
    fwrite(STDERR, "Falha ao remover fundo. Verifique se a extensão GD está habilitada.\n");
    exit(1);
}

\App\Support\LogoLocalizaVip::aplicarFundoTransparente($logo);
\App\Support\LogoLocalizaVip::garantir();

echo "OK: {$logo} (" . filesize($logo) . " bytes)\n";
echo "Logo com fundo transparente aplicada.\n";
