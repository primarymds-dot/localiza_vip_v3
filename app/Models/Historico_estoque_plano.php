<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Historico_estoque_plano extends Model
{
    protected $table = 'historico_estoque_planos';

    protected $fillable = [
        'vendedor_id',
        'plano_id',
        'cliente_id',
        'pedido_id',
        'tipo',
        'delta',
        'quantidade_antes',
        'quantidade_depois',
        'data',
    ];

    protected $casts = [
        'data' => 'datetime',
    ];

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendedor_id');
    }

    public function plano(): BelongsTo
    {
        return $this->belongsTo(Plano::class, 'plano_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cliente_id');
    }

    public function getTipoLabelAttribute(): string
    {
        return match ($this->tipo) {
            'COMPRA_MASTER' => 'Compra do Master',
            'VENDA_CLIENTE' => 'Venda ao cliente',
            default => $this->tipo,
        };
    }
}
