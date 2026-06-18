<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_registros', function (Blueprint $table) {
            $table->id();
            $table->string('arquivo');
            $table->unsignedBigInteger('tamanho')->default(0);
            $table->string('tipo', 20)->default('manual');
            $table->string('status', 20)->default('concluido');
            $table->string('metodo', 20)->nullable();
            $table->json('resumo')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('mensagem_erro')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_registros');
    }
};
