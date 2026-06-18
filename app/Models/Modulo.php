<?php

namespace App\Models;

use App\Support\CobrancaConsultaModulo;
use App\Support\ModuloImagem;
use App\Support\ModulosDataCube;
use App\Support\ModulosVeiculares;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Modulo extends Model
{
    use HasFactory;

    protected $fillable = [
        'nome',
        'titulo',
        'descricao',
        'ordem',
        'valor',
        'status',
        'qtd_diaria',
        'qtd_mensal',
        'tipo_cobranca',
        'img',
        'token',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
    ];

    public function estaEmManutencao(): bool
    {
        return $this->status === 'Manutenção';
    }

    public function limiteDiario(): int
    {
        return (int) $this->qtd_diaria;
    }

    public function limiteMensal(): int
    {
        return (int) ($this->qtd_mensal ?? 0);
    }

    public function limiteDiarioIlimitado(): bool
    {
        return $this->limiteDiario() < 1;
    }

    public function limiteMensalIlimitado(): bool
    {
        return $this->limiteMensal() < 1;
    }

    public function ehPrePago(): bool
    {
        return CobrancaConsultaModulo::ehPrePago($this);
    }

    public function ehInclusoPlano(): bool
    {
        return ! $this->ehPrePago();
    }

    public function custoEmCreditos(): float
    {
        return CobrancaConsultaModulo::custoCreditos($this);
    }

    public function getTipoCobrancaLabelAttribute(): string
    {
        return $this->ehPrePago() ? 'Pré-pago' : 'Incluso no plano';
    }

    public function getStatusMuterAttribute(): string
    {
        $result = '<span class="text-success">Ativado</span>';
        switch ($this->status) {
            case 'Ativado':
                $result = '<span class="text-success">Ativado</span>';
                break;
            case 'Desativado':
                $result = '<span class="text-danger">Desativado</span>';
                break;
            default:
                $result = '<span class="text-warning">Manutenção</span>';
                break;
        }

        return "{$result}";
    }

    public function getImagemUrlAttribute(): string
    {
        return ModuloImagem::url($this->nome, $this->img);
    }

    public function getTituloExibicaoAttribute(): string
    {
        if (filled($this->titulo)) {
            return (string) $this->titulo;
        }

        return ModulosVeiculares::tituloPadrao($this->nome)
            ?? ModulosDataCube::tituloPadrao($this->nome)
            ?? ucfirst((string) $this->nome);
    }

    public function getDescricaoExibicaoAttribute(): ?string
    {
        if (filled($this->descricao)) {
            return (string) $this->descricao;
        }

        return ModulosVeiculares::descricaoPadrao($this->nome)
            ?? ModulosDataCube::descricaoPadrao($this->nome);
    }

    public function planos(): BelongsToMany
    {
        return $this->belongsToMany(Plano::class, 'modulo_plano', 'modulo_id', 'plano_id')
            ->withTimestamps();
    }
}
