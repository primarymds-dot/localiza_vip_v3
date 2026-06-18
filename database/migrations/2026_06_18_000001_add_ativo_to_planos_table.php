<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('planos') || Schema::hasColumn('planos', 'ativo')) {
            return;
        }

        Schema::table('planos', function (Blueprint $table) {
            $table->boolean('ativo')->default(true)->after('ordem');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('planos') || ! Schema::hasColumn('planos', 'ativo')) {
            return;
        }

        Schema::table('planos', function (Blueprint $table) {
            $table->dropColumn('ativo');
        });
    }
};
