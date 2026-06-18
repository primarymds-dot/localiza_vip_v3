@props(['texto'])

@php
    $linhas = preg_split('/\r\n|\r|\n/', trim((string) $texto)) ?: [];
    $secoes = [];
    $secaoAtual = 'Dados';
    $secaoAtualEmoji = null;

    foreach ($linhas as $linha) {
        $linha = trim($linha);

        if ($linha === '') {
            continue;
        }

        if (preg_match('/^===\s*(.+?)\s*===$/', $linha, $matchSecao)) {
            $secaoAtual = trim($matchSecao[1]);
            $secaoAtualEmoji = null;
            $secoes[$secaoAtual] = $secoes[$secaoAtual] ?? [];

            continue;
        }

        if (preg_match('/^([\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]+)\s+(.+)$/u', $linha, $matchEmoji)
            && ! str_contains($linha, ':')) {
            $secaoAtualEmoji = $matchEmoji[1];
            $secaoAtual = trim($matchEmoji[2]);
            $secoes[$secaoAtual] = $secoes[$secaoAtual] ?? [];

            continue;
        }

        if (preg_match('/^([^:]+):\s*(.+)$/', $linha, $matchCampo)) {
            $label = trim($matchCampo[1]);
            $valor = trim($matchCampo[2]);

            if ($label !== '' && $valor !== '') {
                $secoes[$secaoAtual] = $secoes[$secaoAtual] ?? [];
                $secoes[$secaoAtual][$label] = $valor;
            }

            continue;
        }

        $secoes[$secaoAtual] = $secoes[$secaoAtual] ?? [];
        $secoes[$secaoAtual]['Informação'] = ($secoes[$secaoAtual]['Informação'] ?? '')
            ? ($secoes[$secaoAtual]['Informação'] . ' ' . $linha)
            : $linha;
    }

    $secoes = array_filter(
        $secoes,
        fn (array $campos) => $campos !== []
    );
@endphp

<div class="consulta-publica-resultado consulta-texto-resultado">
    @if ($secoes !== [])
        <div class="row g-3">
            @foreach ($secoes as $titulo => $campos)
                <div class="col-12 col-md-6">
                    <x-consulta.secao :titulo="$titulo" largura="col-12">
                        <x-consulta.campos-linha :campos="$campos" />
                    </x-consulta.secao>
                </div>
            @endforeach
        </div>
    @else
        <x-consulta.secao titulo="Resultado" icone="fas fa-list" largura="col-12">
            <x-consulta.campo label="Conteúdo" :valor="$texto" />
        </x-consulta.secao>
    @endif
</div>
