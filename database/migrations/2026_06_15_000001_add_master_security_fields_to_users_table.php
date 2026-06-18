<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'two_factor_secret')) {
                $table->text('two_factor_secret')->nullable()->after('sessao_ativa_id');
            }

            if (! Schema::hasColumn('users', 'two_factor_enabled')) {
                $table->boolean('two_factor_enabled')->default(false)->after('two_factor_secret');
            }

            if (! Schema::hasColumn('users', 'ultimo_acesso_em')) {
                $table->dateTime('ultimo_acesso_em')->nullable()->after('two_factor_enabled');
            }

            if (! Schema::hasColumn('users', 'ultimo_acesso_ip')) {
                $table->string('ultimo_acesso_ip', 45)->nullable()->after('ultimo_acesso_em');
            }

            if (! Schema::hasColumn('users', 'ultimo_acesso_dispositivo')) {
                $table->string('ultimo_acesso_dispositivo', 500)->nullable()->after('ultimo_acesso_ip');
            }

            if (! Schema::hasColumn('users', 'tentativas_login_falhas')) {
                $table->unsignedInteger('tentativas_login_falhas')->default(0)->after('ultimo_acesso_dispositivo');
            }

            if (! Schema::hasColumn('users', 'codigo_recuperacao_expira_em')) {
                $table->dateTime('codigo_recuperacao_expira_em')->nullable()->after('codigo_recuperacao');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach ([
                'two_factor_secret',
                'two_factor_enabled',
                'ultimo_acesso_em',
                'ultimo_acesso_ip',
                'ultimo_acesso_dispositivo',
                'tentativas_login_falhas',
                'codigo_recuperacao_expira_em',
            ] as $coluna) {
                if (Schema::hasColumn('users', $coluna)) {
                    $table->dropColumn($coluna);
                }
            }
        });
    }
};
