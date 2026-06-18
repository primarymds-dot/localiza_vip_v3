<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ConsultaPlacaDataCube;

class DebitosEstaduaisDataCubeService
{
    use ConsultaPlacaDataCube;

    protected function moduloLog(): string
    {
        return 'debitos_estaduais';
    }

    protected function endpointPath(): string
    {
        return (string) config('services.datacube.debitos_estaduais_path', 'veiculos/bin-estadual');
    }
}
