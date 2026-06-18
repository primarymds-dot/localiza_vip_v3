<?php

namespace App\Services\DataCube\Concerns;

use App\Support\ConsultaPublicaResult;

trait ConsultaPlacaDataCube
{
    use ExecutaConsultaDataCube;

    public function buscarPorPlaca(string $placa): ConsultaPublicaResult
    {
        $placaNormalizada = $this->normalizarPlaca($placa);

        if (strlen($placaNormalizada) !== 7) {
            return ConsultaPublicaResult::falha('Placa inválida. Informe uma placa com 7 caracteres.');
        }

        $resultado = $this->executarPost(
            $this->endpointPath(),
            ['placa' => $placaNormalizada],
            $this->moduloLog()
        );

        if (! $resultado->sucesso) {
            return $resultado;
        }

        $dados = $resultado->dados ?? [];

        return ConsultaPublicaResult::sucesso([
            'placa' => $placaNormalizada,
            'request_uid' => $dados['request_uid'] ?? null,
            'paid' => $dados['paid'] ?? null,
            'result' => $dados['result'] ?? [],
            'raw' => $dados['raw'] ?? [],
        ]);
    }

    abstract protected function moduloLog(): string;

    abstract protected function endpointPath(): string;

    private function normalizarPlaca(string $placa): string
    {
        $limpo = preg_replace('/[^A-Za-z0-9]/', '', trim($placa)) ?? '';

        return strtoupper($limpo);
    }
}
