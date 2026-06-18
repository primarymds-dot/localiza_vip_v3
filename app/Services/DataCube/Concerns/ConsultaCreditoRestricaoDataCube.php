<?php

namespace App\Services\DataCube\Concerns;

use App\Support\ConsultaPublicaResult;
use App\Support\DataCubeDocumento;

trait ConsultaCreditoRestricaoDataCube
{
    use ExecutaConsultaDataCube;

    protected function consultarCreditoRestricao(string $documento, string $moduloLog): ConsultaPublicaResult
    {
        $tipo = DataCubeDocumento::tipoDocumento($documento);

        if ($tipo === 'cpf') {
            return $this->executarPost(
                'credito/restricao-score-pf',
                ['cpf' => DataCubeDocumento::normalizarCpf($documento)],
                $moduloLog
            );
        }

        if ($tipo === 'cnpj') {
            return $this->executarPost(
                'credito/restricao-score-pj',
                ['cnpj' => DataCubeDocumento::normalizarCnpj($documento)],
                $moduloLog
            );
        }

        return ConsultaPublicaResult::falha('Informe um CPF (11 dígitos) ou CNPJ (14 dígitos) válido.');
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    protected function extrairBloco(array $dados, string $chave, string $moduloLog): ConsultaPublicaResult
    {
        $result = $dados['result'] ?? null;

        if (! is_array($result)) {
            return ConsultaPublicaResult::falha('Resposta sem dados estruturados.');
        }

        if (! array_key_exists($chave, $result)) {
            return ConsultaPublicaResult::falha('Nenhuma informação de ' . str_replace('_', ' ', $chave) . ' disponível para este documento.');
        }

        return ConsultaPublicaResult::sucesso([
            'request_uid' => $dados['request_uid'] ?? null,
            'paid' => $dados['paid'] ?? null,
            'bloco' => $chave,
            'result' => [
                $chave => $result[$chave],
            ],
            'raw' => $dados['raw'] ?? [],
        ]);
    }
}
