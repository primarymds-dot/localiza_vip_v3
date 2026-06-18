<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ConsultaPlacaDataCube;

class HistoricoProprietariosAvancadoDataCubeService
{
    use ConsultaPlacaDataCube;

    protected function moduloLog(): string
    {
        return 'historico_proprietarios_avancado';
    }

    protected function endpointPath(): string
    {
        return (string) config(
            'services.datacube.historico_proprietarios_avancado_path',
            'veiculos/historico-proprietario'
        );
    }
}
