<?php

namespace Tests\Unit;

use App\Http\Controllers\ModulosController;
use App\Support\ModulosDataCube;
use Tests\TestCase;

class ModulosDataCubeCatalogoTest extends TestCase
{
    public function test_slugs_estao_registrados_em_modulo_consulta(): void
    {
        $consulta = ModulosController::moduloConsulta();

        foreach (ModulosDataCube::slugs() as $slug) {
            $this->assertContains($slug, $consulta, "Slug {$slug} ausente em moduloConsulta()");
        }
    }

    public function test_catalogo_possui_nove_modulos(): void
    {
        $this->assertCount(9, ModulosDataCube::catalogo());
    }
}
