<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ExecutaConsultaDataCube;
use App\Support\ConsultaPublicaResult;
use App\Support\DataCubeDocumento;

class SituacaoCpfDataCubeService
{
    use ExecutaConsultaDataCube;

    public function buscar(string $entrada): ConsultaPublicaResult
    {
        $parse = DataCubeDocumento::parseCpfComDataNascimento($entrada);

        if ($parse === null) {
            return ConsultaPublicaResult::falha('CPF inválido. Informe 11 dígitos.');
        }

        if ($parse['data_nascimento'] === null) {
            return ConsultaPublicaResult::falha(
                'Informe o CPF e a data de nascimento (DD/MM/AAAA). Ex.: 123.456.789-00, 01/01/1990'
            );
        }

        return $this->executarPost(
            'pessoas/situacao',
            [
                'cpf' => $parse['cpf'],
                'data_nascimento' => $parse['data_nascimento'],
            ],
            'situacao_cpf'
        );
    }
}
