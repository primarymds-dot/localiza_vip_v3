<div id="tabelaApiModal" class="modal fade" tabindex="0" role="dialog" aria-labelledby="tabelaApiModalLabel" aria-hidden="true" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <div>
                    <h5 class="modal-title mb-0" id="tabelaApiModalLabel">Plano de API</h5>
                    <p class="text-muted small mb-0 mt-1">Um único cadastro: valor, vencimento e limite valem para todos os módulos abaixo.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <form wire:submit.prevent="salvarPlanoApi">
                <div class="modal-body pt-2">
                    <p class="text-muted small mb-3">
                        O cliente paga o <strong>valor do plano</strong> (ex.: R$ 500) com acesso aos módulos marcados;
                        o <strong>limite diário</strong> reúne <strong>todas</strong> as requisições da API no dia, em qualquer módulo.
                    </p>

                    <div class="mb-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <span class="form-label mb-0 fw-semibold">Módulos liberados</span>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                    wire:click="selecionarTodosPlano" wire:loading.attr="disabled">
                                    <span class="d-inline-flex align-items-center gap-1">Marcar todos</span>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                    wire:click="limparPlanoModulos" wire:loading.attr="disabled">Limpar</button>
                            </div>
                        </div>

                        <div
                            class="api-modulos-grid rounded-3 p-3 border border-secondary border-opacity-25 position-relative">
                            <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-5 g-2">
                                @foreach ($todosModulos as $m)
                                    <div class="col" wire:key="plano-mod-{{ $m }}">
                                        <label
                                            class="d-flex align-items-center gap-2 w-100 mb-0 api-modulo-item px-2 py-2 rounded-2 border border-secondary border-opacity-25 cursor-pointer"
                                            for="plano-modulo-{{ $m }}">
                                            <input class="form-check-input m-0 flex-shrink-0" type="checkbox"
                                                wire:model="user.modulos_api" value="{{ $m }}"
                                                id="plano-modulo-{{ $m }}">
                                            <span
                                                class="text-break small user-select-none flex-grow-1">{{ $m }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @error('user.modulos_api')
                            <div class="text-invalid small mt-2">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6 col-lg-3">
                            <div class="form-floating">
                                <input type="text" wire:model="user.valor_api"
                                    class="form-control money @error('user.valor_api') invalid @enderror"
                                    placeholder=" " id="valorApiPlano" autocomplete="off">
                                <label for="valorApiPlano">Valor (R$)</label>
                                @error('user.valor_api')
                                    <div class="text-invalid small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-sm-6 col-lg-3">
                            <div class="form-floating">
                                <input type="number" wire:model="user.limite_api"
                                    class="form-control @error('user.limite_api') invalid @enderror" placeholder=" "
                                    id="limiteApiPlano" min="1" autocomplete="off">
                                <label for="limiteApiPlano">Req. / dia (total API)</label>
                                @error('user.limite_api')
                                    <div class="text-invalid small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-sm-6 col-lg-3">
                            <div class="form-floating">
                                <input type="datetime-local" wire:model="user.vencimento_api"
                                    class="form-control @error('user.vencimento_api') invalid @enderror" id="vencApiPlano">
                                <label for="vencApiPlano">Vencimento</label>
                                @error('user.vencimento_api')
                                    <div class="text-invalid small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-sm-6 col-lg-3">
                            <div class="form-floating">
                                <select class="form-select @error('user.status_api') invalid @enderror"
                                    wire:model="user.status_api" id="statusApiPlano">
                                    <option value="Inativo">Inativo</option>
                                    <option value="Ativado">Ativado</option>
                                </select>
                                <label for="statusApiPlano">Status</label>
                                @error('user.status_api')
                                    <div class="text-invalid small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
                    <button type="submit" class="btn btn-primary px-4" wire:target="salvarPlanoApi">
                        <span wire:loading.remove wire:target="salvarPlanoApi">Salvar plano</span>
                        <span wire:loading wire:target="salvarPlanoApi" class="spinner-border spinner-border-sm" role="status" aria-label="Carregando"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

    <style>
        #tabelaApiModal .api-modulo-item {
            transition: background-color .15s ease, border-color .15s ease, box-shadow .15s ease;
            min-height: 2.5rem;
        }

        #tabelaApiModal .api-modulo-item:hover {
            background: rgba(13, 110, 253, 0.06);
            border-color: rgba(13, 110, 253, 0.35) !important;
        }

        [data-bs-theme="dark"] #tabelaApiModal .api-modulo-item:hover,
        .dark #tabelaApiModal .api-modulo-item:hover,
        .page-container.dark #tabelaApiModal .api-modulo-item:hover {
            background: rgba(13, 202, 240, 0.08);
            border-color: rgba(13, 202, 240, 0.35) !important;
        }

        #tabelaApiModal .api-modulo-item:has(:checked) {
            background: rgba(13, 110, 253, 0.12);
            border-color: rgba(13, 110, 253, 0.45) !important;
            box-shadow: 0 0 0 1px rgba(13, 110, 253, 0.2);
        }

        [data-bs-theme="dark"] #tabelaApiModal .api-modulo-item:has(:checked),
        .dark #tabelaApiModal .api-modulo-item:has(:checked) {
            background: rgba(13, 202, 240, 0.12);
            border-color: rgba(13, 202, 240, 0.45) !important;
            box-shadow: 0 0 0 1px rgba(13, 202, 240, 0.25);
        }
    </style>
