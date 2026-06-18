<div>
    <div class="page-container">
        <!-- Menu -->
        <livewire:lib.menu :$active>
            <!-- Menu -->

            <div class="page-content">
                <!-- HEADER -->
                <livewire:lib.header>

                    <!-- END: HEADER -->

                    <div class="main-wrapper">

                        <div class="card-body">

                            <div class="row">
                                <div class="col-12 col-md-4"></div>
                                <div class="col-12 col-md-4">
                                    <div class="card">
                                        <div class="card-body">
                                            <h4 class="card-title maiusculo text-center">

                                                {{ $modulo->titulo_exibicao ?? $modulo->nome }}

                                            </h4>

                                            @if (($rule ?? '') !== 'Master')
                                                @if (!empty($resumoLimitePlano['ativo']))
                                                    <div class="consulta-limites-resumo small mb-2 @if(!empty($resumoLimitePlano['limite_atingido'])) text-warning @else text-muted @endif">
                                                        Consultas hoje: {{ $resumoLimitePlano['usado'] }}/{{ $resumoLimitePlano['limite'] }}
                                                        @if (!empty($resumoLimitePlano['limite_atingido']))
                                                            · Limite diário atingido.
                                                        @endif
                                                    </div>
                                                @endif
                                                @if (!empty($resumoLimites))
                                                    <div class="consulta-limites-resumo small text-muted mb-2">
                                                        @if (!($resumoLimites['diario']['ilimitado'] ?? true))
                                                            <span class="me-3">
                                                                Diário:
                                                                {{ $resumoLimites['diario']['usado'] }}/{{ $resumoLimites['diario']['limite'] }}
                                                            </span>
                                                        @endif
                                                        @if (!($resumoLimites['mensal']['ilimitado'] ?? true))
                                                            <span>
                                                                Mensal:
                                                                {{ $resumoLimites['mensal']['usado'] }}/{{ $resumoLimites['mensal']['limite'] }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endif
                                                @if (!empty($resumoCobranca['prepago']))
                                                    <div class="consulta-cobranca-resumo small text-muted mb-3">
                                                        Cobrança: Pré-pago ·
                                                        Custo: {{ number_format($resumoCobranca['custo'], 2, ',', '.') }} créditos
                                                        @if ($resumoCobranca['saldo'] !== null)
                                                            · Saldo: {{ number_format($resumoCobranca['saldo'], 2, ',', '.') }}
                                                        @endif
                                                    </div>
                                                @endif
                                            @endif

                                            <p class="card-title-desc"></p>
                                            <form wire:submit.prevent='buscar'>
                                                <div class="row">


                                                    <div class="col-12">
                                                        <div class="mb-3">
                                                            <input type="text" wire:model='campo'
                                                                class="form-control maiusculo @error('campo') invalid @enderror"
                                                                placeholder="{{ \App\Support\PlaceholderConsultaModulo::paraModulo($modulo->nome) }}">
                                                            @error('campo')
                                                                <div class="text-invalid">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>


                                                    <div class="col-5">
                                                        <a class="btn btn-danger" href="{{ route('home') }}">
                                                            <i class="fas fa-arrow-left"></i> Voltar</a>
                                                    </div>
                                                    <div class="col-7 text-end">

                                                        <button onclick="contador()"
                                                            class="btn btn-primary waves-effect waves-light text-white"
                                                            type="submit" wire:target='buscar'>
                                                            <span wire:target='buscar' wire:loading.attr='disabled'
                                                                wire:loading.remove>Buscar <i
                                                                    class="fas fa-search"></i></span>
                                                            <span wire:target='buscar' wire:loading.attr='disabled'
                                                                wire:loading> Buscando Aguarde ...
                                                                <div class="spinner-border spinner-border-sm text-secundary me-2"
                                                                    role="status">
                                                                </div>
                                                            </span>
                                                        </button>

                                                    </div>
                                                </div>
                                            </form>

                                        </div>


                                    </div>
                                    <!-- end card -->
                                </div>

                            </div>


                        </div>


                        <div class="card-body">

                            <div class="row">
                                <div class="col-12 col-md-2"></div>
                                <div class="col-12 col-md-8">
                                    @if (isset($resultado) && $resultado)
                                        <div class="card card-bg">
                                            <div class="card-body">
                                                <div class="mb-3 text-center">
                                                    <button type="button"
                                                        class="btn btn-outline-primary waves-effect waves-light"
                                                        wire:click.prevent='downloadPdfFile()'>Baixar Consulta <i
                                                            class="fas fa-file-pdf"></i></button>
                                                    <button type="button"
                                                        class="btn btn-outline-primary waves-effect waves-light"
                                                        wire:click.prevent='downloadTxtFile()'>Salvar <i
                                                            class="fas fa-save"></i></button>
                                                    <button type="button"
                                                        class="btn btn-outline-primary waves-effect waves-light"
                                                        wire:click.prevent='copiar()'>Copiar <i
                                                            class="fas fa-copy"></i></button>
                                                </div>
                                                <hr>

                                                <x-consulta.resultado
                                                    :resultado="$resultado"
                                                    :resultado-veicular="$resultadoVeicular"
                                                    :resultado-consulta-completa="$resultadoConsultaCompleta"
                                                    :resultado-debitos-restricoes="$resultadoDebitosRestricoes"
                                                    :resultado-comunicacao-venda="$resultadoComunicacaoVenda"
                                                    :resultado-modulo-expandido="$resultadoModuloExpandido"
                                                    :resultado-publico="$resultadoPublico"
                                                />
                                                <pre class="visually-hidden" id="copia">{{ $resultado }}</pre>
                                            </div>
                                        </div>
                                    @endif


                                </div>
                            </div>

                        </div>


                    </div>

                    <!-- FOOTER -->
                    @include('livewire.lib.footer')
                    <!-- END: FOOTER -->
            </div>

    </div>

    <div class="activity-sidebar-overlay"></div>
    @push('scripts')
        <script>
            function copiarJs() {
                const campoDeEntrada = document.getElementById('copia');
                const textoParaCopiar = campoDeEntrada.textContent || campoDeEntrada.innerText;

                const selecionar = document.createRange();
                selecionar.selectNodeContents(campoDeEntrada);

                const selecao = window.getSelection();
                selecao.removeAllRanges();
                selecao.addRange(selecionar);

                document.execCommand('copy');

                selecao.removeAllRanges();
            }
        </script>
    @endpush

</div>
