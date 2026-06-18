<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'sobrenome')) {
                $table->string('sobrenome')->nullable()->after('nome');
            }

            if (! Schema::hasColumn('users', 'cnpj')) {
                $table->string('cnpj')->nullable()->after('cpf_cnpj');
            }

            if (! Schema::hasColumn('users', 'credenciado_id')) {
                $table->unsignedBigInteger('credenciado_id')->nullable()->after('descricao');
            }

            if (! Schema::hasColumn('users', 'administrador_id')) {
                $table->unsignedBigInteger('administrador_id')->nullable()->after('credenciado_id');
            }

            if (! Schema::hasColumn('users', 'como_conheceu')) {
                $table->string('como_conheceu')->nullable()->after('facebook');
            }

            if (! Schema::hasColumn('users', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable()->after('email');
            }
        });

        Schema::table('configuracoes', function (Blueprint $table) {
            if (! Schema::hasColumn('configuracoes', 'public_key_mp')) {
                $table->text('public_key_mp')->nullable()->after('acess_token_mp');
            }

            if (! Schema::hasColumn('configuracoes', 'porcentagem_financeira')) {
                $table->decimal('porcentagem_financeira', 5, 2)->nullable()->after('token_asaas');
            }

            if (! Schema::hasColumn('configuracoes', 'porcentagem_administrativa')) {
                $table->decimal('porcentagem_administrativa', 5, 2)->nullable()->after('porcentagem_financeira');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach ([
                'sobrenome',
                'cnpj',
                'credenciado_id',
                'administrador_id',
                'como_conheceu',
                'email_verified_at',
            ] as $coluna) {
                if (Schema::hasColumn('users', $coluna)) {
                    $table->dropColumn($coluna);
                }
            }
        });

        Schema::table('configuracoes', function (Blueprint $table) {
            foreach ([
                'public_key_mp',
                'porcentagem_financeira',
                'porcentagem_administrativa',
            ] as $coluna) {
                if (Schema::hasColumn('configuracoes', $coluna)) {
                    $table->dropColumn($coluna);
                }
            }
        });
    }
};
