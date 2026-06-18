<?php

namespace Database\Seeders;

use App\Models\Modulo;
use Illuminate\Database\Seeder;

class ModuloIpSeeder extends Seeder
{
    public function run(): void
    {
        Modulo::firstOrCreate(
            ['nome' => 'ip'],
            [
                'status' => 'Ativado',
                'valor' => 0,
                'qtd_diaria' => 0,
                'img' => 'padrao.jpg',
            ]
        );
    }
}
