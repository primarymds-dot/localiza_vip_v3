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
        Schema::create('modulos', function (Blueprint $table) {
            $table->id();

            $table->string('nome')->nullable();
            $table->decimal('valor',10,2)->default(0)->nullable();
            $table->string('status')->default('Ativado')->nullable();
            $table->integer('qtd_diaria')->default(0)->nullable();
            $table->string('img',500)->default('padrao.jpg')->nullable();
            $table->text('token')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('modulos');
    }
};
