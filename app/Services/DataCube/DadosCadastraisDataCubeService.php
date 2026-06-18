<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ExecutaConsultaDataCube;
use App\Support\ConsultaPublicaResult;
use App\Support\DataCubeDocumento;

class DadosCadastraisDataCubeService
{
    use ExecutaConsultaDataCube;

    public function buscar(string $cpf): ConsultaPublicaResult
    {
        $normalizado = DataCubeDocumento::normalizarCpf($cpf);

        if ($normalizado === null) {
            return ConsultaPublicaResult::falha('CPF inválido. Informe 11 dígitos.');
        }

        return $this->executarPost(
            'pessoas/cadastro',
            ['cpf' => $normalizado],
            'dados_cadastrais'
        );
    }
}
