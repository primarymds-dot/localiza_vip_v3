<?php

namespace App\Support;

use App\Services\DataCube\CancelamentoComunicacaoVendaDataCubeService;
use App\Services\DataCube\DebitosEstaduaisDataCubeService;
use App\Services\DataCube\DecodificacaoAtpveDataCubeService;
use App\Services\DataCube\GravameCompletoDataCubeService;
use App\Services\DataCube\HistoricoProprietariosAvancadoDataCubeService;
use App\Services\DataCube\LeilaoAvancadoDataCubeService;
use App\Services\DataCube\RegistroComunicacaoVendaDataCubeService;
use App\Support\ConsultaPublicaResult;

class RoteadorConsultaVeicularExpandida
{
    public static function executar(string $modulo, string $campo): ConsultaPublicaResult
    {
        return match (strtolower(trim($modulo))) {
            'gravame_completo' => app(GravameCompletoDataCubeService::class)->buscarPorPlaca($campo),
            'historico_proprietarios_avancado' => app(HistoricoProprietariosAvancadoDataCubeService::class)->buscarPorPlaca($campo),
            'leilao_avancado' => app(LeilaoAvancadoDataCubeService::class)->buscarPorPlaca($campo),
            'debitos_estaduais' => app(DebitosEstaduaisDataCubeService::class)->buscarPorPlaca($campo),
            'decodificacao_atpve' => app(DecodificacaoAtpveDataCubeService::class)->buscarPorImagemBase64($campo),
            'registro_comunicacao_venda' => app(RegistroComunicacaoVendaDataCubeService::class)->registrar($campo),
            'cancelamento_comunicacao_venda' => app(CancelamentoComunicacaoVendaDataCubeService::class)->cancelar($campo),
            default => ConsultaPublicaResult::falha(ModulosVeiculares::mensagemIndisponivel()),
        };
    }
}
