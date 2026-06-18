<?php

namespace App\Support;

use Intervention\Image\ImageManagerStatic as Image;

class LogoLocalizaVip
{
    public const DIR_REL = 'assets/brand';

    public const NOME_ARQUIVO_LOGO = 'localiza-vip-logo.png';

    public const NOME_ARQUIVO_ICONE = 'localiza-vip-icon.png';

    public static function diretorio(): string
    {
        return public_path(self::DIR_REL);
    }

    public static function urlCompleta(): string
    {
        $caminho = self::DIR_REL . '/' . self::NOME_ARQUIVO_LOGO;
        $url = asset($caminho);

        $arquivo = public_path($caminho);

        if (is_file($arquivo)) {
            return $url . '?v=' . filemtime($arquivo);
        }

        return $url;
    }

    public static function urlIcone(): string
    {
        $caminho = self::DIR_REL . '/' . self::NOME_ARQUIVO_ICONE;
        $url = asset($caminho);
        $arquivo = public_path($caminho);

        if (is_file($arquivo)) {
            return $url . '?v=' . filemtime($arquivo);
        }

        return $url;
    }

    public static function urlMarcaSvg(): string
    {
        return asset(self::DIR_REL . '/localiza-vip-mark.svg');
    }

    public static function favicon(int $size): string
    {
        return match ($size) {
            16 => asset(self::DIR_REL . '/favicon-16x16.png'),
            32 => asset(self::DIR_REL . '/favicon-32x32.png'),
            48 => asset(self::DIR_REL . '/favicon-48x48.png'),
            180 => asset(self::DIR_REL . '/apple-touch-icon-180x180.png'),
            default => asset(self::DIR_REL . '/favicon-32x32.png'),
        };
    }

    public static function garantir(): void
    {
        $dir = self::diretorio();

        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $logo = $dir . DIRECTORY_SEPARATOR . self::NOME_ARQUIVO_LOGO;
        $fonte = self::melhorFonte();

        if ($fonte !== null && (! is_file($logo) || filemtime($fonte) > filemtime($logo))) {
            @copy($fonte, $logo);
        } elseif (! is_file($logo)) {
            self::copiarFonte($logo);
        }

        if (! is_file($logo)) {
            return;
        }

        self::aplicarFundoTransparente($logo);

        self::gerarDerivados($logo, $dir);
    }

    public static function importarDe(string $origem): bool
    {
        if (! is_file($origem)) {
            return false;
        }

        $destinos = [
            resource_path('brand/' . self::NOME_ARQUIVO_LOGO),
            self::diretorio() . DIRECTORY_SEPARATOR . self::NOME_ARQUIVO_LOGO,
        ];

        foreach ($destinos as $destino) {
            $dir = dirname($destino);

            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }

            if (! @copy($origem, $destino)) {
                return false;
            }
        }

        LogoFundoTransparente::removerFundoPreto($destinos[1]);
        @copy($destinos[1], $destinos[0]);

        self::gerarDerivados($destinos[1], self::diretorio());

        return true;
    }

    public static function aplicarFundoTransparente(string $logoPath): void
    {
        if (LogoFundoTransparente::possuiFundoTransparente($logoPath)) {
            return;
        }

        LogoFundoTransparente::removerFundoPreto($logoPath);

        $resourcePath = resource_path('brand/' . self::NOME_ARQUIVO_LOGO);
        $resourceDir = dirname($resourcePath);

        if (! is_dir($resourceDir)) {
            @mkdir($resourceDir, 0755, true);
        }

        @copy($logoPath, $resourcePath);
    }

    /**
     * @return list<string>
     */
    private static function fontes(): array
    {
        $candidatos = [
            resource_path('brand/' . self::NOME_ARQUIVO_LOGO),
            storage_path('app/brand/' . self::NOME_ARQUIVO_LOGO),
            base_path('storage/app/imports/' . self::NOME_ARQUIVO_LOGO),
        ];

        $importacaoCursor = 'C:\\Users\\FERNANDO\\.cursor\\projects\\c-Users-FERNANDO-Desktop-localiza-vip\\assets\\c__Users_FERNANDO_AppData_Roaming_Cursor_User_workspaceStorage_0c4e7e0d0059aca3165b525dbd2c5703_images_WhatsApp_Image_2026-06-16_at_11.04.18-ca77e13f-7120-4324-9f2f-383a175fe447.png';

        if (! is_file($importacaoCursor)) {
            $importacaoCursor = 'C:\\Users\\FERNANDO\\.cursor\\projects\\c-Users-FERNANDO-Desktop-localiza-vip\\assets\\c__Users_FERNANDO_AppData_Roaming_Cursor_User_workspaceStorage_0c4e7e0d0059aca3165b525dbd2c5703_images_WhatsApp_Image_2026-06-16_at_11.04.18-872546be-6328-4ec2-93a5-0ddec126ca90.png';
        }

        if (! is_file($importacaoCursor)) {
            $importacaoCursor = 'C:\\Users\\FERNANDO\\.cursor\\projects\\c-Users-FERNANDO-Desktop-localiza-vip\\assets\\c__Users_FERNANDO_AppData_Roaming_Cursor_User_workspaceStorage_0c4e7e0d0059aca3165b525dbd2c5703_images_WhatsApp_Image_2026-06-16_at_09.39.23-8f11fa74-3e3b-43a8-9fc1-568c803d3b4d.png';
        }

        if (is_file($importacaoCursor)) {
            $candidatos[] = $importacaoCursor;
        }

        return array_values(array_filter($candidatos, static fn (string $path): bool => is_file($path)));
    }

    private static function melhorFonte(): ?string
    {
        $fontes = self::fontes();

        if ($fontes === []) {
            return null;
        }

        usort($fontes, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

        return $fontes[0];
    }

    private static function copiarFonte(string $destino): bool
    {
        foreach (self::fontes() as $fonte) {
            if (@copy($fonte, $destino)) {
                return true;
            }
        }

        return false;
    }

    private static function gerarDerivados(string $logoPath, string $dir): void
    {
        if (! extension_loaded('gd') && ! extension_loaded('imagick')) {
            return;
        }

        $iconPath = $dir . DIRECTORY_SEPARATOR . self::NOME_ARQUIVO_ICONE;

        if (! is_file($iconPath) || filemtime($iconPath) < filemtime($logoPath)) {
            $logo = Image::make($logoPath);
            $largura = $logo->width();
            $altura = $logo->height();
            $recorteLargura = (int) round($largura * 0.85);
            $recorteAltura = min($recorteLargura, $altura);
            $x = 0;
            $y = (int) max(0, floor(($altura - $recorteAltura) / 2));

            Image::make($logoPath)
                ->crop($recorteLargura, $recorteAltura, $x, $y)
                ->save($iconPath, 100, 'png');
        }

        $tamanhos = [
            16 => 'favicon-16x16.png',
            32 => 'favicon-32x32.png',
            48 => 'favicon-48x48.png',
            180 => 'apple-touch-icon-180x180.png',
        ];

        foreach ($tamanhos as $tamanho => $nome) {
            $caminho = $dir . DIRECTORY_SEPARATOR . $nome;

            if (! is_file($caminho) || filemtime($caminho) < filemtime($iconPath)) {
                Image::make($iconPath)
                    ->fit($tamanho, $tamanho)
                    ->save($caminho, 100, 'png');
            }
        }
    }
}
