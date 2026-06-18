<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ExecutaConsultaDataCube;
use App\Support\ConsultaPublicaResult;
use App\Support\DataCubeDocumento;

class SituacaoCnpjDataCubeService
{
    use ExecutaConsultaDataCube;

    public function buscar(string $cnpj): ConsultaPublicaResult
    {
        $normalizado = DataCubeDocumento::normalizarCnpj($cnpj);

        if ($normalizado === null) {
            return ConsultaPublicaResult::falha('CNPJ inválido. Informe 14 dígitos.');
        }

        return $this->executarPost(
            'empresas/situacao',
            ['cnpj' => $normalizado],
            'situacao_cnpj'
        );
    }
}
