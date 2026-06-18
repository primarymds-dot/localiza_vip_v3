<?php

namespace App\Support;

use App\Models\Configuracao;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

class LogoConfiguracao
{
    public const PASTA = 'config';

    public const LOGO_PADRAO = 'padrao.jpg';

    /**
     * @return array<int, string>
     */
    public static function extensoesPermitidas(): array
    {
        return ['jpg', 'jpeg', 'png', 'webp', 'ico'];
    }

    public static function url(?string $logo): string
    {
        $arquivo = filled($logo) ? $logo : self::LOGO_PADRAO;

        if (self::arquivoExiste($arquivo)) {
            return asset('storage/' . self::PASTA . '/' . $arquivo);
        }

        return asset('storage/' . self::PASTA . '/' . self::LOGO_PADRAO);
    }

    public static function garantirAmbiente(): void
    {
        self::garantirLinkPublico();
        Storage::disk('public')->makeDirectory(self::PASTA);

        foreach (['windowns', 'android', 'ios'] as $aparelho) {
            Storage::disk('public')->makeDirectory(self::PASTA . '/' . $aparelho);
        }
    }

    /**
     * @param  UploadedFile|TemporaryUploadedFile  $arquivo
     */
    public static function salvar($arquivo, ?string $logoAtual = null): string
    {
        self::garantirAmbiente();

        $extensao = strtolower($arquivo->getClientOriginalExtension());

        if (! in_array($extensao, self::extensoesPermitidas(), true)) {
            $extensao = 'jpg';
        }

        $nomeArquivo = uniqid('logo_', true) . '.' . $extensao;
        $caminhoRelativo = self::PASTA . '/' . $nomeArquivo;
        $caminhoAbsoluto = Storage::disk('public')->path($caminhoRelativo);

        if (! File::isDirectory(dirname($caminhoAbsoluto))) {
            File::makeDirectory(dirname($caminhoAbsoluto), 0755, true);
        }

        if (! is_writable(dirname($caminhoAbsoluto))) {
            throw new \RuntimeException(
                'Diretório de logo sem permissão de escrita: ' . dirname($caminhoAbsoluto)
            );
        }

        $arquivo->storeAs(self::PASTA, $nomeArquivo, 'public');

        Image::make($arquivo)->fit(300, 300)->save($caminhoAbsoluto);

        self::removerArquivo($logoAtual);

        Log::channel('single')->info('[CONFIGURACAO_LOGO] Logo salva com sucesso', [
            'arquivo' => $nomeArquivo,
            'caminho_absoluto' => $caminhoAbsoluto,
            'tamanho_bytes' => @filesize($caminhoAbsoluto) ?: null,
        ]);

        return $nomeArquivo;
    }

    /**
     * @param  UploadedFile|TemporaryUploadedFile  $imagem
     */
    public static function gerarIconesPwa($imagem): void
    {
        self::garantirAmbiente();

        $controller = new \App\Http\Controllers\GeradorPWAController;

        foreach (['windowns', 'android', 'ios'] as $aparelho) {
            foreach ($controller->arrayTamanhos as $key => $dimensoes) {
                $nomeArquivo = $key . '.png';
                $pastaRelativa = self::PASTA . '/' . $aparelho;
                $caminhoRelativo = $pastaRelativa . '/' . $nomeArquivo;
                $caminhoAbsoluto = Storage::disk('public')->path($caminhoRelativo);

                Storage::disk('public')->makeDirectory($pastaRelativa);

                Image::make($imagem)
                    ->resize((int) $dimensoes[0], (int) $dimensoes[1])
                    ->save($caminhoAbsoluto);
            }
        }
    }

    public static function gerarManifest(Configuracao $configuracao): void
    {
        self::garantirAmbiente();

        $controller = new \App\Http\Controllers\GeradorPWAController;
        $icons = [];

        foreach ($controller->arrayTamanhos as $key => $value) {
            foreach (['windowns', 'android', 'ios'] as $aparelho) {
                $icons[] = [
                    'src' => $aparelho . '/' . $key . '.png',
                    'sizes' => $key,
                ];
            }
        }

        $manifestData = [
            'name' => $configuracao->nome,
            'short_name' => $configuracao->nome,
            'start_url' => config('app.url'),
            'display' => 'standalone',
            'background_color' => '#FFFFFF',
            'theme_color' => '#FFFFFF',
            'orientation' => 'any',
            'icons' => $icons,
        ];

        Storage::disk('public')->put(
            self::PASTA . '/manifest.json',
            json_encode($manifestData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}'
        );
    }

    public static function removerArquivo(?string $logo): void
    {
        if (! filled($logo) || $logo === self::LOGO_PADRAO) {
            return;
        }

        $caminhoRelativo = self::PASTA . '/' . $logo;

        if (Storage::disk('public')->exists($caminhoRelativo)) {
            Storage::disk('public')->delete($caminhoRelativo);
        }
    }

    public static function diagnosticoAmbiente(): array
    {
        $publicRoot = storage_path('app/public/' . self::PASTA);
        $link = public_path('storage');
        $linkTarget = public_path('storage/' . self::PASTA);

        return [
            'storage_app_public_config_existe' => is_dir($publicRoot),
            'storage_app_public_config_gravavel' => is_dir($publicRoot) && is_writable($publicRoot),
            'link_public_storage_existe' => file_exists($link) || is_link($link),
            'link_public_storage_config_existe' => is_dir($linkTarget),
            'caminho_storage_app_public' => $publicRoot,
            'caminho_public_storage' => $linkTarget,
        ];
    }

    private static function arquivoExiste(string $arquivo): bool
    {
        return Storage::disk('public')->exists(self::PASTA . '/' . $arquivo)
            || is_file(public_path('storage/' . self::PASTA . '/' . $arquivo));
    }

    private static function garantirLinkPublico(): void
    {
        $link = public_path('storage');
        $target = storage_path('app/public');

        if (file_exists($link) || is_link($link)) {
            return;
        }

        if (! is_dir($target)) {
            File::makeDirectory($target, 0755, true);
        }

        try {
            symlink($target, $link);

            Log::channel('single')->info('[CONFIGURACAO_LOGO] Link simbólico storage criado', [
                'link' => $link,
                'target' => $target,
            ]);
        } catch (Throwable $e) {
            Log::channel('single')->warning('[CONFIGURACAO_LOGO] Não foi possível criar storage:link automaticamente', [
                'link' => $link,
                'target' => $target,
                'erro' => $e->getMessage(),
                'solucao' => 'Execute: php artisan storage:link',
            ]);
        }
    }
}
