<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ExecutaOperacaoDataCube;
use App\Support\ConsultaPublicaResult;

class RegistroComunicacaoVendaDataCubeService
{
    use ExecutaOperacaoDataCube;

    public function registrar(string $campo): ConsultaPublicaResult
    {
        $dados = json_decode(trim($campo), true);

        if (! is_array($dados) || $dados === []) {
            return ConsultaPublicaResult::falha(
                'Informe os dados da comunicação de venda em formato JSON válido.'
            );
        }

        $corpo = $this->achatarCorpo($dados);

        if ($corpo === []) {
            return ConsultaPublicaResult::falha('Nenhum dado válido foi informado para o registro.');
        }

        $resultado = $this->executarOperacao(
            (string) config(
                'services.datacube.registro_comunicacao_venda_path',
                'veiculos/comunicado_venda_v2'
            ),
            $corpo,
            'registro_comunicacao_venda'
        );

        if (! $resultado->sucesso) {
            return $resultado;
        }

        $payload = $resultado->dados ?? [];

        return ConsultaPublicaResult::sucesso([
            'request_uid' => $payload['request_uid'] ?? null,
            'paid' => $payload['paid'] ?? null,
            'result' => $payload['result'] ?? $payload['raw'] ?? [],
            'raw' => $payload['raw'] ?? [],
        ]);
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private function achatarCorpo(array $dados, string $prefixo = ''): array
    {
        $corpo = [];

        foreach ($dados as $chave => $valor) {
            if (! is_string($chave) || $chave === '') {
                continue;
            }

            $chaveComposta = $prefixo === '' ? $chave : "{$prefixo}[{$chave}]";

            if (is_array($valor)) {
                $corpo = array_merge($corpo, $this->achatarCorpo($valor, $chaveComposta));

                continue;
            }

            if ($valor === null || $valor === '') {
                continue;
            }

            $corpo[$chaveComposta] = is_scalar($valor) ? (string) $valor : json_encode($valor);
        }

        return $corpo;
    }
}
