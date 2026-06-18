<?php

namespace Tests\Unit;

use App\Http\Controllers\ModulosController;
use App\Support\ModulosVeiculares;
use Tests\TestCase;

class ModulosVeicularesCatalogoTest extends TestCase
{
    public function test_slugs_estao_registrados_em_modulo_consulta(): void
    {
        $consulta = ModulosController::moduloConsulta();

        foreach (ModulosVeiculares::slugs() as $slug) {
            $this->assertContains($slug, $consulta, "Slug {$slug} ausente em moduloConsulta()");
        }
    }

    public function test_catalogo_possui_comunicacao_venda(): void
    {
        $this->assertArrayHasKey('comunicacao_venda', ModulosVeiculares::catalogo());
        $this->assertSame('Comunicação de Venda', ModulosVeiculares::tituloPadrao('comunicacao_venda'));
    }

    public function test_catalogo_possui_modulos_expandidos(): void
    {
        foreach ([
            'gravame_completo',
            'historico_proprietarios_avancado',
            'leilao_avancado',
            'debitos_estaduais',
            'decodificacao_atpve',
            'registro_comunicacao_venda',
            'cancelamento_comunicacao_venda',
        ] as $slug) {
            $this->assertArrayHasKey($slug, ModulosVeiculares::catalogo(), "Slug {$slug} ausente no catálogo");
        }
    }
}
