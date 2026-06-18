<?php

namespace Database\Seeders;

use App\Models\Modulo;
use App\Support\ModulosVeiculares;
use Illuminate\Database\Seeder;

class ModulosVeicularesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (ModulosVeiculares::catalogo() as $slug => $definicao) {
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
    }
}
