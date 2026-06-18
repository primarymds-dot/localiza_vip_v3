<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;

class Plano extends Model
{
    use HasFactory;

    protected $fillable = [
        'nome',
        'periodo',
        'limite_consultas_diario',
        'valor',
        'ordem',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function scopeAtivos(Builder $query): Builder
    {
        if (Schema::hasColumn($this->getTable(), 'ativo')) {
            return $query->where('ativo', true);
        }

        return $query;
    }

    public function estaAtivo(): bool
    {
        if (! Schema::hasColumn($this->getTable(), 'ativo')) {
            return true;
        }

        return (bool) ($this->ativo ?? true);
    }

    public function limiteConsultasDiario(): int
    {
        return max(0, (int) ($this->limite_consultas_diario ?? 0));
    }

    public function modulos(): BelongsToMany
    {
        return $this->belongsToMany(Modulo::class, 'modulo_plano', 'plano_id', 'modulo_id')
            ->withTimestamps();
    }
}
