<?php



namespace App\Support;



use App\Models\Acesso;

use App\Models\User;

use Illuminate\Database\Schema\Blueprint;

use Illuminate\Http\Request;

use Illuminate\Support\Collection;

use Illuminate\Support\Facades\Schema;



class UltimoAcesso

{

    public static function garantirTabela(): void

    {

        if (Schema::hasTable('acessos')) {

            if (! Schema::hasColumn('acessos', 'dispositivo')) {

                Schema::table('acessos', function (Blueprint $table) {

                    $table->string('dispositivo', 500)->nullable()->after('ip');

                });

            }



            return;

        }



        Schema::create('acessos', function (Blueprint $table) {

            $table->id();

            $table->foreignId('user_id')->nullable();

            $table->string('ip', 45);

            $table->string('dispositivo', 500)->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');

        });

    }



    public static function registrar(Request $request): void

    {

        try {

            self::garantirTabela();



            $ip = $request->ip() ?? '0.0.0.0';

            $userId = auth()->id();

            $dispositivo = EventoSeguranca::resumirDispositivo($request);



            $recente = Acesso::query()

                ->where('ip', $ip)

                ->when(

                    $userId,

                    fn ($q) => $q->where('user_id', $userId),

                    fn ($q) => $q->whereNull('user_id')

                )

                ->where('created_at', '>=', now()->subMinute())

                ->exists();



            if ($recente) {

                return;

            }



            Acesso::query()->create([

                'user_id' => $userId,

                'ip' => $ip,

                'dispositivo' => $dispositivo,

                'created_at' => now(),

            ]);



            if ($userId) {

                User::query()->whereKey($userId)->update([

                    'ultimo_acesso_em' => now(),

                    'ultimo_acesso_ip' => $ip,

                    'ultimo_acesso_dispositivo' => $dispositivo,

                ]);

            }

        } catch (\Throwable) {

            //

        }

    }



    /**

     * @return Collection<int, Acesso>

     */

    public static function listar(int $limite = 20): Collection

    {

        self::garantirTabela();



        return Acesso::query()

            ->with('usuario:id,nome')

            ->orderByDesc('created_at')

            ->limit($limite)

            ->get();

    }

}


