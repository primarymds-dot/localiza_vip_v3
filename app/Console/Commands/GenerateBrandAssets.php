<?php

namespace App\Console\Commands;

use App\Support\LogoLocalizaVip;
use Illuminate\Console\Command;

class GenerateBrandAssets extends Command
{
    protected $signature = 'brand:generate-assets';

    protected $description = 'Gera ícone e favicons da marca Localiza VIP';

    public function handle(): int
    {
        LogoLocalizaVip::garantir();

        $arquivos = [
            LogoLocalizaVip::NOME_ARQUIVO_LOGO,
            LogoLocalizaVip::NOME_ARQUIVO_ICONE,
            'favicon-16x16.png',
            'favicon-32x32.png',
            'favicon-48x48.png',
            'apple-touch-icon-180x180.png',
        ];

        $dir = LogoLocalizaVip::diretorio();
        $faltando = false;

        foreach ($arquivos as $arquivo) {
            $caminho = $dir . DIRECTORY_SEPARATOR . $arquivo;

            if (! is_file($caminho)) {
                $this->error("Arquivo ausente: {$caminho}");
                $faltando = true;

                continue;
            }

            $this->line("{$caminho} — " . filesize($caminho) . ' bytes');
        }

        if ($faltando) {
            $this->warn('Copie a logo oficial para public/assets/brand/localiza-vip-logo.png ou resources/brand/localiza-vip-logo.png e execute novamente.');

            return self::FAILURE;
        }

        $this->info('Ativos da marca Localiza VIP gerados com sucesso.');

        return self::SUCCESS;
    }
}
