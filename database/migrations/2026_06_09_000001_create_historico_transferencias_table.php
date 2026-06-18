<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('historico_transferencias')) {
            return;
        }

        Schema::create('historico_transferencias', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('origem_id');
            $table->foreign('origem_id')->references('id')->on('users');
            $table->unsignedBigInteger('destino_id');
            $table->foreign('destino_id')->references('id')->on('users');
            $table->decimal('valor', 10, 2);
            $table->dateTime('data');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historico_transferencias');
    }
};
