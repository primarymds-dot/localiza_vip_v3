<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ConsultaPlacaDataCube;

class LeilaoAvancadoDataCubeService
{
    use ConsultaPlacaDataCube;

    protected function moduloLog(): string
    {
        return 'leilao_avancado';
    }

    protected function endpointPath(): string
    {
        return (string) config('services.datacube.leilao_avancado_path', 'veiculos/leilao');
    }
}
