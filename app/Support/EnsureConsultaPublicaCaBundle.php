<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

class EnsureConsultaPublicaCaBundle
{
    public static function garantir(): void
    {
        $destino = storage_path('app/cacert.pem');
        $destinoReal = realpath(dirname($destino)) . DIRECTORY_SEPARATOR . 'cacert.pem';

        if (is_file($destinoReal) && is_readable($destinoReal)) {
            $idade = self::idadeBundle($destinoReal);
            $fonteMaisNova = self::fonteMaisRecente();

            if ($fonteMaisNova === null || $idade === null || $idade <= 30) {
                return;
            }
        }

        foreach (self::fontes() as $fonte) {
            if (! is_file($fonte) || ! is_readable($fonte)) {
                continue;
            }

            if (@copy($fonte, $destinoReal)) {
                Log::channel('single')->info('consulta_publica.ca_bundle_copiado', [
                    'origem' => $fonte,
                    'destino' => $destinoReal,
                    'tamanho' => filesize($destinoReal),
                ]);

                return;
            }
        }

        Log::channel('single')->warning('consulta_publica.ca_bundle_nao_copiado', [
            'destino' => $destinoReal,
            'fontes_tentadas' => self::fontes(),
        ]);
    }

    private static function idadeBundle(string $path): ?int
    {
        $conteudo = @file_get_contents($path, false, null, 0, 200);

        if (! is_string($conteudo)) {
            return null;
        }

        if (preg_match('/as of:\s*(.+?)\s*GMT/i', $conteudo, $m)) {
            $ts = strtotime($m[1]);

            if ($ts !== false) {
                return (int) floor((time() - $ts) / 86400);
            }
        }

        return null;
    }

    private static function fonteMaisRecente(): ?string
    {
        foreach (self::fontes() as $fonte) {
            if (is_file($fonte) && is_readable($fonte)) {
                return $fonte;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private static function fontes(): array
    {
        $configured = config('services.consulta_publica.ca_bundle');
        $phpDir = dirname(PHP_BINARY);

        $fontes = [];

        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            $fontes[] = $configured;
        }

        return array_values(array_unique(array_merge($fontes, [
            'C:\\certs\\cacert.pem',
            'C:\\xampp\\phpMyAdmin\\vendor\\composer\\ca-bundle\\res\\cacert.pem',
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
            dirname($phpDir) . DIRECTORY_SEPARATOR . 'apache' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'curl-ca-bundle.crt',
        ])));
    }
}
