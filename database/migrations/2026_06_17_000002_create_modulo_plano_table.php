<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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
    }

    public function down(): void
    {
        Schema::dropIfExists('modulo_plano');
    }
};
