<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('planos') || Schema::hasColumn('planos', 'limite_consultas_diario')) {
            return;
        }

        Schema::table('planos', function (Blueprint $table) {
            $table->unsignedInteger('limite_consultas_diario')->default(0)->nullable()->after('periodo');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('planos') || ! Schema::hasColumn('planos', 'limite_consultas_diario')) {
            return;
        }

        Schema::table('planos', function (Blueprint $table) {
            $table->dropColumn('limite_consultas_diario');
        });
    }
};
