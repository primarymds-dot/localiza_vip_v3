<?php

namespace Database\Seeders;

use App\Models\Modulo;
use Illuminate\Database\Seeder;

class ChassiModuloSeeder extends Seeder
{
    public function run(): void
    {
        Modulo::firstOrCreate(
            ['nome' => 'chassi'],
            [
                'status' => 'Ativado',
                'valor' => 0,
                'qtd_diaria' => 0,
                'img' => 'padrao.jpg',
            ]
        );
    }
}
