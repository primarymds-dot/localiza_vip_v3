<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('modulos_api')->nullable();
            $table->decimal('valor_api', 10, 2)->nullable();
            $table->dateTime('vencimento_api')->nullable();
            $table->string('status_api', 20)->default('Inativo');
            $table->unsignedInteger('limite_api')->default(0);
        });

        if (Schema::hasTable('api_x_clienteapis')) {
            $rows = DB::table('api_x_clienteapis')->orderBy('id')->get();
            $byUser = $rows->groupBy('clienteapi_id');

            foreach ($byUser as $userId => $userRows) {
                $userId = (int) $userId;
                if ($userId < 1) {
                    continue;
                }

                $modulos = $userRows->pluck('modulo')->filter()->unique()->values()->all();
                $first = $userRows->first();

                DB::table('users')->where('id', $userId)->update([
                    'modulos_api' => json_encode(array_values($modulos)),
                    'valor_api' => $first->valor,
                    'vencimento_api' => $first->vencimento,
                    'status_api' => $first->status ?? 'Ativado',
                    'limite_api' => (int) ($first->limite ?? 0),
                ]);
            }

            Schema::table('api_x_clienteapis', function (Blueprint $table) {
                $table->dropForeign(['clienteapi_id']);
            });

            Schema::drop('api_x_clienteapis');
        }
    }

    public function down(): void
    {
        Schema::create('api_x_clienteapis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clienteapi_id')->nullable();
            $table->foreign('clienteapi_id')->references('id')->on('users');
            $table->decimal('valor', 10, 2)->default(0)->nullable();
            $table->string('modulo')->nullable();
            $table->dateTime('vencimento')->nullable();
            $table->string('status')->default('Ativado')->nullable();
            $table->integer('limite')->default(1)->nullable();
            $table->timestamps();
        });

        $users = DB::table('users')
            ->whereNotNull('modulos_api')
            ->get();

        foreach ($users as $u) {
            if (empty($u->modulos_api)) {
                continue;
            }
            $modulos = json_decode($u->modulos_api, true) ?: [];
            foreach ($modulos as $mod) {
                DB::table('api_x_clienteapis')->insert([
                    'clienteapi_id' => $u->id,
                    'valor' => $u->valor_api,
                    'modulo' => $mod,
                    'vencimento' => $u->vencimento_api,
                    'status' => $u->status_api,
                    'limite' => $u->limite_api,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'modulos_api',
                'valor_api',
                'vencimento_api',
                'status_api',
                'limite_api',
            ]);
        });
    }
};
