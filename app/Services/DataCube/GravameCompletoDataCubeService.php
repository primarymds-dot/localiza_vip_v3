<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ConsultaPlacaDataCube;

class GravameCompletoDataCubeService
{
    use ConsultaPlacaDataCube;

    protected function moduloLog(): string
    {
        return 'gravame_completo';
    }

    protected function endpointPath(): string
    {
        return (string) config('services.datacube.gravame_completo_path', 'veiculos/gravames-v3');
    }
}
