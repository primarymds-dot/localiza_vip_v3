<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class EnsureModuloPlano
{
    public static function garantir(): void
    {
        if (! Schema::hasTable('modulos') || ! Schema::hasTable('planos')) {
            return;
        }

        if (Schema::hasTable('modulo_plano')) {
            return;
        }

        Schema::create('modulo_plano', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modulo_id')->constrained('modulos')->cascadeOnDelete();
            $table->foreignId('plano_id')->constrained('planos')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['modulo_id', 'plano_id']);
        });

        Log::channel('single')->info('modulo_plano.criada', [
            'migration' => '2026_06_17_000002_create_modulo_plano_table.php',
        ]);
    }
}
