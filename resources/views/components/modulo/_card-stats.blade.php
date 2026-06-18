@php
    $tipoBadge = $resumo['tipo_badge'] ?? $resumo['tipo_label'] ?? null;
    $tipoBadgeClass = $resumo['tipo_badge_class'] ?? (($resumo['prepago'] ?? false) ? 'prepago' : 'plano');
    $custoLabel = $resumo['custo_label'] ?? null;
    $limiteConfigurado = $resumo['limite_configurado'] ?? null;
    $consumoLabel = $resumo['consumo_label'] ?? null;
    $restantesLabel = $resumo['restantes_label'] ?? null;
    $statusLabel = $resumo['status_label'] ?? null;
    $statusClass = match ($statusLabel) {
        'Em Manutenção' => 'modulo-card-meta__status--manutencao',
        'Limite Atingido' => 'modulo-card-meta__status--limite',
        default => 'modulo-card-meta__status--ativo',
    };
@endphp

<div class="modulo-card-meta">
    @if ($tipoBadge)
        <div class="modulo-card-meta__tipo">
            <span class="modulo-tipo-badge modulo-tipo-badge--{{ $tipoBadgeClass }}">{{ $tipoBadge }}</span>
        </div>
    @endif

    @if ($custoLabel)
        <div class="modulo-card-meta__custo">{{ $custoLabel }}</div>
    @endif

    @if ($limiteConfigurado)
        <div class="modulo-card-meta__limite">Limite: {{ $limiteConfigurado }}</div>
    @endif

    @if ($consumoLabel)
        <div class="modulo-card-meta__consumo">{{ $consumoLabel }}</div>
    @endif

    @if ($restantesLabel && ! ($resumo['limite_atingido'] ?? false))
        <div class="modulo-card-meta__restantes">{{ $restantesLabel }}</div>
    @endif

    @if ($statusLabel)
        <div class="modulo-card-meta__status {{ $statusClass }}">Status: {{ $statusLabel }}</div>
    @endif
</div>
