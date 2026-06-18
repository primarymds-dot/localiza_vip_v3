<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modulos', function (Blueprint $table) {
            if (! Schema::hasColumn('modulos', 'titulo')) {
                $table->string('titulo', 250)->nullable()->after('nome');
            }

            if (! Schema::hasColumn('modulos', 'descricao')) {
                $table->text('descricao')->nullable()->after('titulo');
            }

            if (! Schema::hasColumn('modulos', 'ordem')) {
                $table->unsignedInteger('ordem')->default(0)->nullable()->after('descricao');
            }
        });
    }

    public function down(): void
    {
        Schema::table('modulos', function (Blueprint $table) {
            foreach (['titulo', 'descricao', 'ordem'] as $coluna) {
                if (Schema::hasColumn('modulos', $coluna)) {
                    $table->dropColumn($coluna);
                }
            }
        });
    }
};
