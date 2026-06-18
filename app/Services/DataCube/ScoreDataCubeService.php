<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ConsultaCreditoRestricaoDataCube;
use App\Support\ConsultaPublicaResult;

class ScoreDataCubeService
{
    use ConsultaCreditoRestricaoDataCube;

    public function buscar(string $documento): ConsultaPublicaResult
    {
        $resultado = $this->consultarCreditoRestricao($documento, 'score');

        if (! $resultado->sucesso || ! is_array($resultado->dados)) {
            return $resultado;
        }

        return $this->extrairBloco($resultado->dados, 'scores', 'score');
    }
}
