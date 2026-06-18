<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ConsultaCreditoRestricaoDataCube;
use App\Support\ConsultaPublicaResult;

class ProtestosDataCubeService
{
    use ConsultaCreditoRestricaoDataCube;

    public function buscar(string $documento): ConsultaPublicaResult
    {
        $resultado = $this->consultarCreditoRestricao($documento, 'protestos');

        if (! $resultado->sucesso || ! is_array($resultado->dados)) {
            return $resultado;
        }

        return $this->extrairBloco($resultado->dados, 'protestos', 'protestos');
    }
}
