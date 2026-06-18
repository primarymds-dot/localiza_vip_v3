@props([
    'titulo',
    'icone' => null,
    'emoji' => null,
    'largura' => 'col-12',
])

<div class="{{ $largura }}">
    <div class="card card-bg consulta-publica-card h-100">
        <div class="card-body">
            <h6 class="consulta-publica-card__titulo">
                @if (filled($emoji))
                    <span class="me-2" aria-hidden="true">{{ $emoji }}</span>
                @endif
                @if (filled($icone))
                    <i class="{{ $icone }} me-2" aria-hidden="true"></i>
                @endif
                {{ $titulo }}
            </h6>
            <x-consulta.tabela-campos>
                {{ $slot }}
            </x-consulta.tabela-campos>
        </div>
    </div>
</div>
