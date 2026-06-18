<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class EnsureEstoquePlanos
{
    public static function garantir(): void
    {
        if (! Schema::hasTable('planos') || ! Schema::hasTable('users') || ! Schema::hasTable('pedidos')) {
            return;
        }

        if (! Schema::hasTable('estoque_planos')) {
            Schema::create('estoque_planos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('vendedor_id');
                $table->foreign('vendedor_id')->references('id')->on('users');
                $table->unsignedBigInteger('plano_id');
                $table->foreign('plano_id')->references('id')->on('planos');
                $table->unsignedInteger('quantidade')->default(0);
                $table->timestamps();
                $table->unique(['vendedor_id', 'plano_id']);
            });

            Log::channel('single')->info('estoque_planos.criada');
        }

        if (! Schema::hasTable('historico_estoque_planos')) {
            Schema::create('historico_estoque_planos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('vendedor_id');
                $table->foreign('vendedor_id')->references('id')->on('users');
                $table->unsignedBigInteger('plano_id');
                $table->foreign('plano_id')->references('id')->on('planos');
                $table->unsignedBigInteger('cliente_id')->nullable();
                $table->foreign('cliente_id')->references('id')->on('users');
                $table->unsignedBigInteger('pedido_id')->nullable();
                $table->foreign('pedido_id')->references('id')->on('pedidos');
                $table->string('tipo', 30);
                $table->integer('delta');
                $table->unsignedInteger('quantidade_antes');
                $table->unsignedInteger('quantidade_depois');
                $table->dateTime('data');
                $table->timestamps();
            });

            Log::channel('single')->info('historico_estoque_planos.criada');
        }
    }
}
