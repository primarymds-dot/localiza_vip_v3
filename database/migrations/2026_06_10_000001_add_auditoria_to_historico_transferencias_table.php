<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('historico_transferencias')) {
            return;
        }

        Schema::table('historico_transferencias', function (Blueprint $table) {
            if (! Schema::hasColumn('historico_transferencias', 'tipo')) {
                $table->string('tipo', 30)->nullable()->after('valor');
            }
            if (! Schema::hasColumn('historico_transferencias', 'destino_email')) {
                $table->string('destino_email')->nullable()->after('tipo');
            }
            if (! Schema::hasColumn('historico_transferencias', 'destino_login')) {
                $table->string('destino_login')->nullable()->after('destino_email');
            }
            if (! Schema::hasColumn('historico_transferencias', 'saldo_origem_antes')) {
                $table->decimal('saldo_origem_antes', 10, 2)->nullable()->after('destino_login');
            }
            if (! Schema::hasColumn('historico_transferencias', 'saldo_origem_depois')) {
                $table->decimal('saldo_origem_depois', 10, 2)->nullable()->after('saldo_origem_antes');
            }
            if (! Schema::hasColumn('historico_transferencias', 'saldo_destino_antes')) {
                $table->decimal('saldo_destino_antes', 10, 2)->nullable()->after('saldo_origem_depois');
            }
            if (! Schema::hasColumn('historico_transferencias', 'saldo_destino_depois')) {
                $table->decimal('saldo_destino_depois', 10, 2)->nullable()->after('saldo_destino_antes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('historico_transferencias', function (Blueprint $table) {
            $table->dropColumn([
                'tipo',
                'destino_email',
                'destino_login',
                'saldo_origem_antes',
                'saldo_origem_depois',
                'saldo_destino_antes',
                'saldo_destino_depois',
            ]);
        });
    }
};
