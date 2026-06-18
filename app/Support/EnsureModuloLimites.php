<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class EnsureModuloLimites
{
    public static function garantir(): void
    {
        if (! Schema::hasTable('modulos')) {
            return;
        }

        if (! Schema::hasColumn('modulos', 'qtd_mensal')) {
            Schema::table('modulos', function (Blueprint $table) {
                $table->unsignedInteger('qtd_mensal')->default(0)->nullable()->after('qtd_diaria');
            });

            Log::channel('single')->info('modulos.qtd_mensal_criada', [
                'migration' => '2026_06_12_000002_add_qtd_mensal_to_modulos_table.php',
                'tabela' => 'modulos',
                'coluna' => 'qtd_mensal',
            ]);
        }

        if (! Schema::hasColumn('modulos', 'tipo_cobranca')) {
            Schema::table('modulos', function (Blueprint $table) {
                $table->string('tipo_cobranca', 20)->default('plano')->nullable()->after('qtd_mensal');
            });

            Log::channel('single')->info('modulos.tipo_cobranca_criada', [
                'migration' => '2026_06_12_000003_add_tipo_cobranca_to_modulos_table.php',
                'tabela' => 'modulos',
                'coluna' => 'tipo_cobranca',
            ]);
        }

        if (! Schema::hasColumn('modulos', 'titulo')) {
            Schema::table('modulos', function (Blueprint $table) {
                $table->string('titulo', 250)->nullable()->after('nome');
            });
        }

        if (! Schema::hasColumn('modulos', 'descricao')) {
            Schema::table('modulos', function (Blueprint $table) {
                $table->text('descricao')->nullable()->after('titulo');
            });
        }

        if (! Schema::hasColumn('modulos', 'ordem')) {
            Schema::table('modulos', function (Blueprint $table) {
                $table->unsignedInteger('ordem')->default(0)->nullable()->after('descricao');
            });
        }
    }
}
