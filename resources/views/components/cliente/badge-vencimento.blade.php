@props(['dataVencimento' => null])

@php
    $status = \App\Support\StatusVencimentoCliente::resolver($dataVencimento);
@endphp

@if ($status)
    <span class="cliente-badge-vencimento cliente-badge-vencimento--{{ $status['chave'] }}">
        <span class="cliente-badge-vencimento__emoji" aria-hidden="true">{{ $status['emoji'] }}</span>
        {{ $status['rotulo'] }}
    </span>
@else
    <span class="text-muted">—</span>
@endif
