<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modulos', function (Blueprint $table) {
            if (! Schema::hasColumn('modulos', 'qtd_mensal')) {
                $table->unsignedInteger('qtd_mensal')->default(0)->nullable()->after('qtd_diaria');
            }
        });
    }

    public function down(): void
    {
        Schema::table('modulos', function (Blueprint $table) {
            if (Schema::hasColumn('modulos', 'qtd_mensal')) {
                $table->dropColumn('qtd_mensal');
            }
        });
    }
};
