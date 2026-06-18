<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class EnsurePlanoLimiteConsultasDiario
{
    public static function garantir(): void
    {
        if (! Schema::hasTable('planos')) {
            return;
        }

        if (! Schema::hasColumn('planos', 'limite_consultas_diario')) {
            Schema::table('planos', function (Blueprint $table) {
                $table->unsignedInteger('limite_consultas_diario')->default(0)->nullable()->after('periodo');
            });

            Log::channel('single')->info('planos.limite_consultas_diario_criada', [
                'tabela' => 'planos',
                'coluna' => 'limite_consultas_diario',
            ]);
        }
    }
}
