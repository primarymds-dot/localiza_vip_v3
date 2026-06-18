@props(['dados'])



<div class="consulta-publica-resultado consulta-debitos-restricoes-resultado">

    <div class="row g-3">

        @foreach ($dados['secoes'] ?? [] as $secao)

            <x-consulta.secao

                :titulo="$secao['titulo']"

                :emoji="$secao['emoji'] ?? null"

                :icone="$secao['icone'] ?? null"

                :largura="$secao['largura'] ?? 'col-12'"

            >

                <x-consulta.campos-linha :campos="$secao['campos'] ?? []" />

            </x-consulta.secao>

        @endforeach

    </div>



    @if (config('app.debug') && ! empty($dados['raw']))

        <details class="consulta-debitos-restricoes-debug mt-3">

            <summary class="text-muted small">Ver JSON completo (debug)</summary>

            <pre class="consulta-debug-pre mt-2">{{ json_encode($dados['raw'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>

        </details>

    @endif

</div>


