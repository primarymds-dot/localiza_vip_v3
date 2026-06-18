<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ExecutaConsultaDataCube;
use App\Support\ConsultaPublicaResult;
use App\Support\DataCubeDocumento;

class LocalizacaoTelefoneDataCubeService
{
    use ExecutaConsultaDataCube;

    public function buscar(string $telefone): ConsultaPublicaResult
    {
        $parse = DataCubeDocumento::parseTelefone($telefone);

        if ($parse === null) {
            return ConsultaPublicaResult::falha('Telefone inválido. Informe DDD e número.');
        }

        return $this->executarPost(
            'pessoas/telefone',
            [
                'ddd' => $parse['ddd'],
                'numero' => $parse['numero'],
            ],
            'localizacao_telefone'
        );
    }
}
