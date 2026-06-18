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
        Schema::create('api_x_clienteapis', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('clienteapi_id')->nullable();
            $table->foreign('clienteapi_id')->references('id')->on('users');

            $table->decimal('valor',10,2)->default(0)->nullable();
            $table->string('modulo')->nullable();
            $table->dateTime('vencimento')->nullable();
            $table->string('status')->default('Ativado')->nullable();
            $table->integer('limite')->default(1)->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_x_clienteapis');
    }
};
