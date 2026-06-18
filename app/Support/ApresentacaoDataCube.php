<?php

namespace App\Support;

class ApresentacaoDataCube
{
    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return ModulosDataCube::slugs();
    }

    public static function ehModulo(string $modulo): bool
    {
        return ModulosDataCube::ehModulo($modulo);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    public static function fromPayload(array $payload): ?array
    {
        $modulo = strtolower(trim((string) ($payload['modulo'] ?? '')));

        if (! self::ehModulo($modulo)) {
            return null;
        }

        return [
            'modulo' => $modulo,
            'campo' => $payload['campo'] ?? '',
            'tipo' => 'datacube',
            'request_uid' => $payload['request_uid'] ?? null,
            'result' => $payload['result'] ?? [],
            'raw' => $payload['raw'] ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $apresentacao
     */
    public static function formatarTexto(array $apresentacao): string
    {
        $linhas = [];
        $titulo = ModulosDataCube::tituloPadrao($apresentacao['modulo'] ?? '') ?? 'Consulta DataCube';
        $linhas[] = strtoupper($titulo);
        $linhas[] = str_repeat('=', mb_strlen($titulo));

        if (! empty($apresentacao['campo'])) {
            $linhas[] = 'Consulta: ' . $apresentacao['campo'];
        }

        if (! empty($apresentacao['request_uid'])) {
            $linhas[] = 'Protocolo: ' . $apresentacao['request_uid'];
        }

        $linhas[] = '';
        $linhas = array_merge($linhas, self::formatarValor($apresentacao['result'] ?? [], 0));

        return implode("\n", $linhas);
    }

    /**
     * @param  mixed  $valor
     * @return list<string>
     */
    private static function formatarValor(mixed $valor, int $nivel): array
    {
        $linhas = [];
        $indent = str_repeat('  ', $nivel);

        if (is_array($valor)) {
            if ($valor === []) {
                $linhas[] = $indent . '(vazio)';

                return $linhas;
            }

            $associativo = array_keys($valor) !== range(0, count($valor) - 1);

            if ($associativo) {
                foreach ($valor as $chave => $item) {
                    if (is_array($item)) {
                        $linhas[] = $indent . self::rotulo((string) $chave) . ':';
                        $linhas = array_merge($linhas, self::formatarValor($item, $nivel + 1));
                    } else {
                        $linhas[] = $indent . self::rotulo((string) $chave) . ': ' . self::escalar($item);
                    }
                }
            } else {
                foreach ($valor as $indice => $item) {
                    $prefixo = $indent . '- Item ' . ((int) $indice + 1);

                    if (is_array($item)) {
                        $linhas[] = $prefixo . ':';
                        $linhas = array_merge($linhas, self::formatarValor($item, $nivel + 1));
                    } else {
                        $linhas[] = $prefixo . ': ' . self::escalar($item);
                    }
                }
            }

            return $linhas;
        }

        $linhas[] = $indent . self::escalar($valor);

        return $linhas;
    }

    private static function rotulo(string $chave): string
    {
        return ucwords(str_replace('_', ' ', $chave));
    }

    private static function escalar(mixed $valor): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        if (is_bool($valor)) {
            return $valor ? 'Sim' : 'Não';
        }

        if (is_string($valor) && strlen($valor) > 200 && preg_match('/^[A-Za-z0-9+\/=]+$/', $valor)) {
            return '[documento PDF em base64 — use o download quando disponível]';
        }

        return (string) $valor;
    }
}
