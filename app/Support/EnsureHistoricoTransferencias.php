<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class EnsureHistoricoTransferencias
{
    private const TABELA = 'historico_transferencias';

    public static function garantir(): void
    {
        if (! Schema::hasTable(self::TABELA)) {
            Schema::create(self::TABELA, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('origem_id');
                $table->foreign('origem_id')->references('id')->on('users');
                $table->unsignedBigInteger('destino_id');
                $table->foreign('destino_id')->references('id')->on('users');
                $table->decimal('valor', 10, 2);
                $table->dateTime('data');
                $table->timestamps();
            });

            Log::channel('single')->info('historico_transferencias.criada', [
                'migration' => '2026_06_09_000001_create_historico_transferencias_table.php',
            ]);
        }

        self::garantirColunasAuditoria();
    }

    private static function garantirColunasAuditoria(): void
    {
        $colunas = [
            'tipo' => fn (Blueprint $table) => $table->string('tipo', 30)->nullable()->after('valor'),
            'destino_email' => fn (Blueprint $table) => $table->string('destino_email')->nullable()->after('tipo'),
            'destino_login' => fn (Blueprint $table) => $table->string('destino_login')->nullable()->after('destino_email'),
            'saldo_origem_antes' => fn (Blueprint $table) => $table->decimal('saldo_origem_antes', 10, 2)->nullable()->after('destino_login'),
            'saldo_origem_depois' => fn (Blueprint $table) => $table->decimal('saldo_origem_depois', 10, 2)->nullable()->after('saldo_origem_antes'),
            'saldo_destino_antes' => fn (Blueprint $table) => $table->decimal('saldo_destino_antes', 10, 2)->nullable()->after('saldo_origem_depois'),
            'saldo_destino_depois' => fn (Blueprint $table) => $table->decimal('saldo_destino_depois', 10, 2)->nullable()->after('saldo_destino_antes'),
        ];

        $adicionadas = [];

        foreach ($colunas as $nome => $callback) {
            if (! Schema::hasColumn(self::TABELA, $nome)) {
                Schema::table(self::TABELA, $callback);
                $adicionadas[] = $nome;
            }
        }

        if ($adicionadas !== []) {
            Log::channel('single')->info('historico_transferencias.auditoria', [
                'migration' => '2026_06_10_000001_add_auditoria_to_historico_transferencias_table.php',
                'colunas' => $adicionadas,
            ]);
        }
    }
}
