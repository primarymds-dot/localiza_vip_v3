<?php

namespace App\Services\DataCube;

use App\Services\DataCube\Concerns\ExecutaConsultaDataCube;
use App\Support\ConsultaPublicaResult;

class DecodificacaoAtpveDataCubeService
{
    use ExecutaConsultaDataCube;

    public function buscarPorImagemBase64(string $imagemBase64): ConsultaPublicaResult
    {
        $imagem = trim($imagemBase64);

        if ($imagem === '') {
            return ConsultaPublicaResult::falha('Informe a imagem do QR Code ATPVe em Base64.');
        }

        if (strlen($imagem) < 100) {
            return ConsultaPublicaResult::falha('Imagem Base64 inválida ou incompleta.');
        }

        $resultado = $this->executarPost(
            (string) config('services.datacube.decodificacao_atpve_path', 'documentos/decodificar'),
            [
                'image_base64' => $imagem,
                'verify_signature' => '1',
            ],
            'decodificacao_atpve'
        );

        if (! $resultado->sucesso) {
            return $resultado;
        }

        $dados = $resultado->dados ?? [];

        return ConsultaPublicaResult::sucesso([
            'request_uid' => $dados['request_uid'] ?? null,
            'paid' => $dados['paid'] ?? null,
            'result' => $dados['result'] ?? [],
            'raw' => $dados['raw'] ?? [],
        ]);
    }
}
