<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'sessao_ativa_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('sessao_ativa_id', 100)->nullable()->after('remember_token');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'sessao_ativa_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('sessao_ativa_id');
        });
    }
};
