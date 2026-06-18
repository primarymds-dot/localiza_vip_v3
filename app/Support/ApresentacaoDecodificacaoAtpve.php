<?php

namespace App\Support;

use App\Support\Concerns\ApresentacaoSecoesVeicular;

class ApresentacaoDecodificacaoAtpve
{
    use ApresentacaoSecoesVeicular;

    public static function ehModulo(string $modulo): bool
    {
        return strtolower(trim($modulo)) === 'decodificacao_atpve';
    }

    /**
     * @param  array<string, mixed>  $dados2
     * @return array<string, mixed>|null
     */
    public static function fromPayload(array $dados2): ?array
    {
        $result = $dados2['result'] ?? null;

        if (! is_array($result) || $result === []) {
            return null;
        }

        return self::normalizar($result, $dados2);
    }

    /**
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public static function normalizar(array $result, array $meta = []): array
    {
        $campos = self::extrairCampos($result);
        $campos['Request UID'] = self::valorOuNaoInformado(self::campo($meta, ['request_uid']));

        return [
            'titulo' => 'Decodificação ATPVe',
            'secoes' => [[
                'titulo' => 'Dados do Documento',
                'emoji' => '📄',
                'largura' => 'col-12',
                'icone' => 'fas fa-qrcode',
                'campos' => $campos !== [] ? $campos : ['Situação' => 'Documento decodificado sem campos estruturados.'],
            ]],
            'raw' => $result,
            'meta' => $meta,
        ];
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array<string, string>
     */
    private static function extrairCampos(array $dados, string $prefixo = ''): array
    {
        $campos = [];

        foreach ($dados as $chave => $valor) {
            if (! is_string($chave) || $chave === '') {
                continue;
            }

            $label = $prefixo === '' ? ucfirst(str_replace('_', ' ', $chave)) : "{$prefixo} - {$chave}";

            if (is_array($valor)) {
                $campos = array_merge($campos, self::extrairCampos($valor, $label));

                continue;
            }

            if ($valor === null || $valor === '') {
                continue;
            }

            $texto = is_bool($valor) ? ($valor ? 'Sim' : 'Não') : trim((string) $valor);

            if ($texto !== '') {
                $campos[$label] = $texto;
            }
        }

        return $campos;
    }
}
