<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class EnsureNotificacoesGlobais
{
    public static function garantir(): void
    {
        if (Schema::hasTable('notificacoes_globais')) {
            return;
        }

        Schema::create('notificacoes_globais', function (Blueprint $table) {
            $table->id();
            $table->boolean('ativo')->default(false);
            $table->string('titulo')->nullable();
            $table->text('conteudo')->nullable();
            $table->string('cor', 20)->default('warning');
            $table->json('publico_alvo')->nullable();
            $table->timestamps();
        });

        Log::channel('single')->info('notificacoes_globais.tabela_criada', [
            'migration' => '2026_06_12_000001_create_notificacoes_globais_table.php',
            'tabela' => 'notificacoes_globais',
        ]);
    }
}
