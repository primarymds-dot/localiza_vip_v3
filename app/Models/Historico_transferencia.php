<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Historico_transferencia extends Model
{
    use HasFactory;

    protected $table = 'historico_transferencias';

    protected $fillable = [
        'origem_id',
        'destino_id',
        'valor',
        'data',
        'tipo',
        'destino_email',
        'destino_login',
        'saldo_origem_antes',
        'saldo_origem_depois',
        'saldo_destino_antes',
        'saldo_destino_depois',
    ];

    protected $casts = [
        'data' => 'datetime',
        'valor' => 'decimal:2',
        'saldo_origem_antes' => 'decimal:2',
        'saldo_origem_depois' => 'decimal:2',
        'saldo_destino_antes' => 'decimal:2',
        'saldo_destino_depois' => 'decimal:2',
    ];

    public function origem()
    {
        return $this->hasOne(User::class, 'id', 'origem_id')->withTrashed();
    }

    public function destino()
    {
        return $this->hasOne(User::class, 'id', 'destino_id')->withTrashed();
    }

    public function getTipoLabelAttribute(): string
    {
        return match ($this->tipo) {
            'MASTER_VENDEDOR' => 'Master → Vendedor',
            'MASTER_CLIENTE' => 'Master → Cliente',
            'VENDEDOR_CLIENTE' => 'Vendedor → Cliente',
            default => $this->tipo ?? 'Transferência',
        };
    }

    public function getDestinoArrobaAttribute(): string
    {
        if ($this->destino_login) {
            return '@' . $this->destino_login;
        }

        return $this->destino?->arroba ?? '@usuario';
    }

    public function formatarSaldo($valor, bool $infinito = false): string
    {
        if ($infinito) {
            return '∞';
        }

        if ($valor === null || $valor === '') {
            return '---';
        }

        return number_format((float) $valor, 2, ',', '.');
    }
}
