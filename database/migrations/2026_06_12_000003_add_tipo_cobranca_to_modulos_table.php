<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modulos', function (Blueprint $table) {
            if (! Schema::hasColumn('modulos', 'tipo_cobranca')) {
                $table->string('tipo_cobranca', 20)->default('plano')->nullable()->after('qtd_mensal');
            }
        });
    }

    public function down(): void
    {
        Schema::table('modulos', function (Blueprint $table) {
            if (Schema::hasColumn('modulos', 'tipo_cobranca')) {
                $table->dropColumn('tipo_cobranca');
            }
        });
    }
};
