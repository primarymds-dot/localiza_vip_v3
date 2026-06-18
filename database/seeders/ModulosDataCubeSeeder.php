<?php

namespace Database\Seeders;

use App\Models\Modulo;
use App\Models\Plano;
use App\Support\ModulosDataCube;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class ModulosDataCubeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (ModulosDataCube::catalogo() as $slug => $definicao) {
            $modulo = Modulo::firstOrCreate(
                ['nome' => $slug],
                [
                    'status' => 'Ativado',
                    'valor' => 0,
                    'qtd_diaria' => 0,
                    'qtd_mensal' => 0,
                    'tipo_cobranca' => 'plano',
                    'img' => 'padrao.jpg',
                    'titulo' => $definicao['titulo'],
                    'descricao' => $definicao['descricao'],
                    'ordem' => $definicao['ordem'],
                ]
            );

            if (! $modulo->wasRecentlyCreated) {
                $modulo->fill([
                    'titulo' => $definicao['titulo'],
                    'descricao' => $definicao['descricao'],
                    'ordem' => $definicao['ordem'],
                ])->save();
            }
        }

        if (! Schema::hasTable('modulo_plano') || ! Schema::hasTable('planos')) {
            return;
        }

        $planoIds = Plano::query()->pluck('id')->all();

        if ($planoIds === []) {
            return;
        }

        foreach (ModulosDataCube::slugs() as $slug) {
            $modulo = Modulo::query()->where('nome', $slug)->first();

            if (! $modulo) {
                continue;
            }

            if ($modulo->planos()->count() === 0) {
                $modulo->planos()->syncWithoutDetaching($planoIds);
            }
        }
    }
}
