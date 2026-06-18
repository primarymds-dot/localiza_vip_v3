<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificacoes_globais', function (Blueprint $table) {
            $table->id();
            $table->boolean('ativo')->default(false);
            $table->string('titulo')->nullable();
            $table->text('conteudo')->nullable();
            $table->string('cor', 20)->default('warning');
            $table->json('publico_alvo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificacoes_globais');
    }
};
