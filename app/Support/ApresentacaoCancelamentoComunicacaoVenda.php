<?php

namespace App\Support;

use App\Support\Concerns\ApresentacaoSecoesVeicular;

class ApresentacaoCancelamentoComunicacaoVenda
{
    use ApresentacaoSecoesVeicular;

    public static function ehModulo(string $modulo): bool
    {
        return strtolower(trim($modulo)) === 'cancelamento_comunicacao_venda';
    }

    /**
     * @param  array<string, mixed>  $dados2
     * @return array<string, mixed>|null
     */
    public static function fromPayload(array $dados2): ?array
    {
        $result = $dados2['result'] ?? $dados2['raw'] ?? null;

        if ($result === null || $result === '' || $result === []) {
            return null;
        }

        return self::normalizar(is_array($result) ? $result : ['mensagem' => (string) $result], $dados2);
    }

    /**
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public static function normalizar(array $result, array $meta = []): array
    {
        $campos = self::filtrarCampos([
            'Placa' => self::campo($meta, ['placa', 'campo']),
            'Status' => self::campo($result, ['status']) ?? (isset($meta['raw']['status']) ? (string) $meta['raw']['status'] : null),
            'Mensagem' => self::campo($result, ['msg', 'message', 'mensagem']),
            'Número da Transação' => self::campo($result, ['num_transacao', 'numero_transacao']),
            'Request UID' => self::campo($meta, ['request_uid']) ?? self::campo($result, ['request_uid']),
        ]);

        if ($campos === []) {
            $campos = ['Resposta' => json_encode($result, JSON_UNESCAPED_UNICODE) ?: 'Operação concluída.'];
        }

        return [
            'titulo' => 'Cancelamento de Comunicação de Venda',
            'secoes' => [[
                'titulo' => 'Resultado do Cancelamento',
                'emoji' => '❌',
                'largura' => 'col-12',
                'icone' => 'fas fa-times-circle',
                'campos' => $campos,
            ]],
            'raw' => $result,
            'meta' => $meta,
        ];
    }
}
