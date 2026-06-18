@props([
    'resultado',
    'resultadoVeicular' => null,
    'resultadoConsultaCompleta' => null,
    'resultadoDebitosRestricoes' => null,
    'resultadoComunicacaoVenda' => null,
    'resultadoModuloExpandido' => null,
    'resultadoPublico' => null,
])

<div class="consulta-resultado-padrao">
    @if ($resultadoModuloExpandido)
        <x-consulta.resultado-modulo-secoes :dados="$resultadoModuloExpandido" />
    @elseif ($resultadoComunicacaoVenda)
        <x-consulta.resultado-comunicacao-venda :dados="$resultadoComunicacaoVenda" />
    @elseif ($resultadoDebitosRestricoes)
        <x-consulta.resultado-debitos-restricoes :dados="$resultadoDebitosRestricoes" />
    @elseif ($resultadoConsultaCompleta)
        <x-consulta.resultado-consulta-completa :dados="$resultadoConsultaCompleta" />
    @elseif ($resultadoVeicular)
        <x-consulta.resultado-veicular :dados="$resultadoVeicular" />
    @elseif (! empty($resultadoPublico['dados']))
        @php $dadosPublicos = $resultadoPublico['dados']; @endphp
        @switch(strtolower($resultadoPublico['modulo'] ?? ''))
            @case('cep')
                <x-consulta.resultado-cep :dados="$dadosPublicos" />
                @break
            @case('cnpj')
                <x-consulta.resultado-cnpj :dados="$dadosPublicos" />
                @break
            @case('ip')
                <x-consulta.resultado-ip :dados="$dadosPublicos" />
                @break
            @default
                <x-consulta.resultado-payload :texto="$resultado" />
        @endswitch
    @else
        <x-consulta.resultado-payload :texto="$resultado" />
    @endif
</div>
