<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EnsurePedidoPlanoColunas
{
    public static function garantir(): void
    {
        if (Schema::hasTable('pedidos') && ! Schema::hasColumn('pedidos', 'plano_id')) {
            Schema::table('pedidos', function (Blueprint $table) {
                $table->unsignedBigInteger('plano_id')->nullable()->after('vendedor_id');
            });

            if (Schema::hasTable('planos')) {
                Schema::table('pedidos', function (Blueprint $table) {
                    $table->foreign('plano_id')->references('id')->on('planos');
                });
            }
        }

        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'plano_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('plano_id')->nullable()->after('vendedor_id');
            });

            if (Schema::hasTable('planos')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->foreign('plano_id')->references('id')->on('planos');
                });
            }
        }
    }
}
