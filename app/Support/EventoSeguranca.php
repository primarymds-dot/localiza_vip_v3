<?php

namespace App\Support;

use App\Models\EventoSeguranca as EventoSegurancaModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class EventoSeguranca
{
    public static function garantirTabela(): void
    {
        if (Schema::hasTable('eventos_seguranca')) {
            return;
        }

        Schema::create('eventos_seguranca', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 80);
            $table->foreignId('user_id')->nullable();
            $table->string('email')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('dispositivo', 500)->nullable();
            $table->json('detalhes')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['tipo', 'created_at']);
            $table->index('email');
        });
    }

    public static function registrar(
        string $tipo,
        ?int $userId = null,
        ?string $email = null,
        ?array $detalhes = null,
        ?Request $request = null
    ): void {
        try {
            self::garantirTabela();

            $request ??= request();

            EventoSegurancaModel::query()->create([
                'tipo' => $tipo,
                'user_id' => $userId,
                'email' => $email ? strtolower(trim($email)) : null,
                'ip' => $request?->ip(),
                'dispositivo' => $request ? self::resumirDispositivo($request) : null,
                'detalhes' => $detalhes,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            //
        }
    }

    public static function resumirDispositivo(Request $request): string
    {
        $agent = (string) $request->userAgent();

        if ($agent === '') {
            return 'Desconhecido';
        }

        return mb_substr($agent, 0, 500);
    }

    /**
     * @return \Illuminate\Support\Collection<int, EventoSegurancaModel>
     */
    public static function listarRecentes(int $limite = 30)
    {
        self::garantirTabela();

        return EventoSegurancaModel::query()
            ->with('usuario:id,nome,email')
            ->orderByDesc('created_at')
            ->limit($limite)
            ->get();
    }
}
