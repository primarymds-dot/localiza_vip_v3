<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ConsultaCreditoRestricaoDataCube;
use App\Support\ConsultaPublicaResult;

class ProcessosJudiciaisDataCubeService
{
    use ConsultaCreditoRestricaoDataCube;

    public function buscar(string $documento): ConsultaPublicaResult
    {
        $resultado = $this->consultarCreditoRestricao($documento, 'processos_judiciais');

        if (! $resultado->sucesso || ! is_array($resultado->dados)) {
            return $resultado;
        }

        return $this->extrairBloco($resultado->dados, 'acoes_civeis', 'processos_judiciais');
    }
}
