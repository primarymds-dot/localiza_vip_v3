<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('acessos')) {
            return;
        }

        if (Schema::hasColumn('acessos', 'dispositivo')) {
            return;
        }

        Schema::table('acessos', function (Blueprint $table) {
            $table->string('dispositivo', 500)->nullable()->after('ip');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('acessos') || ! Schema::hasColumn('acessos', 'dispositivo')) {
            return;
        }

        Schema::table('acessos', function (Blueprint $table) {
            $table->dropColumn('dispositivo');
        });
    }
};
