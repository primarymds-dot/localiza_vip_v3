<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('eventos_seguranca')) {
            return;
        }

        Schema::create('eventos_seguranca', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 80);
            $table->foreignId('user_id')->nullable();
            $table->string('email')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('dispositivo', 500)->nullable();
            $table->json('detalhes')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['tipo', 'created_at']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_seguranca');
    }
};
