<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ExecutaOperacaoDataCube;
use App\Support\ConsultaPublicaResult;

class CancelamentoComunicacaoVendaDataCubeService
{
    use ExecutaOperacaoDataCube;

    public function cancelar(string $campo): ConsultaPublicaResult
    {
        $dados = $this->interpretarEntrada($campo);

        if ($dados === null) {
            return ConsultaPublicaResult::falha(
                'Informe placa, RENAVAM e número da transação separados por | (ex.: ABC1D23|12345678901|123456) ou em JSON.'
            );
        }

        $placa = $this->normalizarPlaca((string) ($dados['placa'] ?? ''));

        if (strlen($placa) !== 7) {
            return ConsultaPublicaResult::falha('Placa inválida. Informe uma placa com 7 caracteres.');
        }

        $renavam = preg_replace('/\D/', '', (string) ($dados['renavam'] ?? '')) ?? '';

        if ($renavam === '') {
            return ConsultaPublicaResult::falha('RENAVAM é obrigatório para o cancelamento.');
        }

        $numTransacao = trim((string) ($dados['num_transacao'] ?? ''));

        if ($numTransacao === '') {
            return ConsultaPublicaResult::falha('Número da transação é obrigatório para o cancelamento.');
        }

        $corpo = [
            'placa' => $placa,
            'renavam' => $renavam,
            'num_transacao' => $numTransacao,
        ];

        foreach (['numero_crv', 'motivo_cancelamento'] as $opcional) {
            $valor = trim((string) ($dados[$opcional] ?? ''));

            if ($valor !== '') {
                $corpo[$opcional] = $valor;
            }
        }

        $resultado = $this->executarOperacao(
            (string) config(
                'services.datacube.cancelamento_comunicacao_venda_path',
                'veiculos/cancelar_comunicado_venda_v2'
            ),
            $corpo,
            'cancelamento_comunicacao_venda'
        );

        if (! $resultado->sucesso) {
            return $resultado;
        }

        $payload = $resultado->dados ?? [];

        return ConsultaPublicaResult::sucesso([
            'placa' => $placa,
            'request_uid' => $payload['request_uid'] ?? null,
            'paid' => $payload['paid'] ?? null,
            'result' => $payload['result'] ?? $payload['raw'] ?? [],
            'raw' => $payload['raw'] ?? [],
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function interpretarEntrada(string $campo): ?array
    {
        $campo = trim($campo);

        if ($campo === '') {
            return null;
        }

        if (str_starts_with($campo, '{')) {
            $json = json_decode($campo, true);

            return is_array($json) ? $json : null;
        }

        $partes = array_map('trim', explode('|', $campo));

        if (count($partes) < 3) {
            return null;
        }

        return [
            'placa' => $partes[0],
            'renavam' => $partes[1],
            'num_transacao' => $partes[2],
            'numero_crv' => $partes[3] ?? '',
            'motivo_cancelamento' => $partes[4] ?? '',
        ];
    }

    private function normalizarPlaca(string $placa): string
    {
        $limpo = preg_replace('/[^A-Za-z0-9]/', '', trim($placa)) ?? '';

        return strtoupper($limpo);
    }
}
