<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('historico_consultas', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('vendedor_id')->nullable();
            $table->foreign('vendedor_id')->references('id')->on('users');

            $table->unsignedBigInteger('consultante_id')->nullable();
            $table->foreign('consultante_id')->references('id')->on('users');

            $table->dateTime('data')->nullable();

            $table->decimal('valor',10,2)->nullable();

            $table->string('status')->default('Sucesso')->nullable();// Sucesso  //Dados não encontrado // Error

            $table->string('mensagem')->nullable();

            $table->string('modulo')->nullable();

            $table->string('painel_ou_api')->default('Painel')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historico_consultas');
    }
};
