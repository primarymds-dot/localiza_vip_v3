<?php

namespace App\Support\Concerns;

trait ApresentacaoSecoesVeicular
{
    protected static function valorOuNaoInformado(?string $valor): string
    {
        if ($valor === null || trim($valor) === '') {
            return 'Não informado';
        }

        return $valor;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    protected static function bloco(array $raw, string $chave): array
    {
        $valor = $raw[$chave] ?? [];

        return is_array($valor) ? $valor : [];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<int, string>  $chaves
     */
    protected static function campo(array $raw, array $chaves): ?string
    {
        foreach ($chaves as $chave) {
            if (! array_key_exists($chave, $raw)) {
                continue;
            }

            $valor = $raw[$chave];

            if ($valor === null || $valor === '') {
                continue;
            }

            if (is_bool($valor)) {
                return $valor ? 'Sim' : 'Não';
            }

            if (is_array($valor)) {
                $texto = json_encode($valor, JSON_UNESCAPED_UNICODE);

                if ($texto !== false && $texto !== '[]' && $texto !== '{}') {
                    return $texto;
                }

                continue;
            }

            $texto = trim((string) $valor);

            if ($texto !== '') {
                return $texto;
            }
        }

        return null;
    }

    /**
     * @param  array<string, string|null>  $campos
     * @return array<string, string>
     */
    protected static function filtrarCampos(array $campos): array
    {
        $filtrados = [];

        foreach ($campos as $label => $valor) {
            if ($valor === null || trim($valor) === '') {
                continue;
            }

            $filtrados[$label] = $valor;
        }

        return $filtrados;
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function formatarTexto(array $dados): string
    {
        $titulo = strtoupper((string) ($dados['titulo'] ?? 'CONSULTA'));
        $linhas = ["=== {$titulo} ==="];

        foreach ($dados['secoes'] ?? [] as $secao) {
            $linhas[] = '';
            $emoji = $secao['emoji'] ?? '';
            $linhas[] = trim("{$emoji} " . strtoupper((string) ($secao['titulo'] ?? '')));

            foreach ($secao['campos'] ?? [] as $label => $valor) {
                $linhas[] = "{$label}: {$valor}";
            }
        }

        return implode("\n", $linhas);
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, array<int, string>>  $mapa
     * @return array<string, string>
     */
    protected static function camposDeItem(array $item, array $mapa): array
    {
        $campos = [];

        foreach ($mapa as $label => $chaves) {
            $valor = self::campo($item, $chaves);

            if ($valor !== null) {
                $campos[$label] = $valor;
            }
        }

        return $campos;
    }
}
