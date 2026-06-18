<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventoSeguranca extends Model
{
    public $timestamps = false;

    protected $table = 'eventos_seguranca';

    protected $fillable = [
        'tipo',
        'user_id',
        'email',
        'ip',
        'dispositivo',
        'detalhes',
        'created_at',
    ];

    protected $casts = [
        'detalhes' => 'array',
        'created_at' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
