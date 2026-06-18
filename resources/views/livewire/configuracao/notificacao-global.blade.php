<div class="col-12">
    <div class="card">
        <div class="card-body">
            <h4 class="card-title mb-4">Notificação Global</h4>
            <p class="text-muted mb-4">
                Exibe um alerta no topo do painel, acima dos cards de consultas, para os perfis selecionados.
            </p>

            <div class="row">
                <div class="col-12 col-md-4">
                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" role="switch"
                            id="notificacaoAtiva" wire:model.live.boolean="notificacao.ativo">
                        <label class="form-check-label" for="notificacaoAtiva">Notificação ativa</label>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="mb-3">
                        <div class="form-floating">
                            <select class="form-select @error('notificacao.cor') invalid @enderror"
                                wire:model.live="notificacao.cor" id="notificacaoCor">
                                <option value="primary">Azul (Primary)</option>
                                <option value="success">Verde (Success)</option>
                                <option value="warning">Amarelo (Warning)</option>
                                <option value="danger">Vermelho (Danger)</option>
                                <option value="info">Ciano (Info)</option>
                            </select>
                            <label for="notificacaoCor">Cor do alerta</label>
                            @error('notificacao.cor')
                                <div class="text-invalid">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label d-block mb-2">Público-alvo</label>
                    <div class="d-flex flex-wrap gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="publicoTodos"
                                wire:model.live="notificacao.publico_alvo" value="todos">
                            <label class="form-check-label" for="publicoTodos">Todos</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="publicoMaster"
                                wire:model.live="notificacao.publico_alvo" value="Master">
                            <label class="form-check-label" for="publicoMaster">Master</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="publicoVendedor"
                                wire:model.live="notificacao.publico_alvo" value="Vendedor">
                            <label class="form-check-label" for="publicoVendedor">Vendedor</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="publicoRevendedor"
                                wire:model.live="notificacao.publico_alvo" value="Revendedor">
                            <label class="form-check-label" for="publicoRevendedor">Revendedor</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="publicoSubRevendedor"
                                wire:model.live="notificacao.publico_alvo" value="Sub-Revendedor">
                            <label class="form-check-label" for="publicoSubRevendedor">Sub-Revendedor</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="publicoCliente"
                                wire:model.live="notificacao.publico_alvo" value="Cliente">
                            <label class="form-check-label" for="publicoCliente">Cliente</label>
                        </div>
                    </div>
                    @error('notificacao.publico_alvo')
                        <div class="text-invalid">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <div class="mb-3">
                        <div class="form-floating">
                            <input type="text" wire:model.live="notificacao.titulo"
                                class="form-control @error('notificacao.titulo') invalid @enderror"
                                id="notificacaoTitulo" placeholder="Título">
                            <label for="notificacaoTitulo">Título</label>
                            @error('notificacao.titulo')
                                <div class="text-invalid">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="mb-3">
                        <div class="form-floating">
                            <textarea wire:model.live="notificacao.conteudo"
                                class="form-control @error('notificacao.conteudo') invalid @enderror"
                                id="notificacaoConteudo" placeholder="Conteúdo" style="height: 120px;"></textarea>
                            <label for="notificacaoConteudo">Conteúdo</label>
                            @error('notificacao.conteudo')
                                <div class="text-invalid">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label">Pré-visualização</label>
                    <div class="alert alert-{{ $notificacao['cor'] ?? 'warning' }} light-alert notificacao-global mb-0"
                        role="status">
                        @if (filled($notificacao['titulo'] ?? null))
                            <h5 class="alert-heading mb-2">{{ $notificacao['titulo'] }}</h5>
                        @else
                            <h5 class="alert-heading mb-2 text-muted">Título da notificação</h5>
                        @endif
                        @if (filled($notificacao['conteudo'] ?? null))
                            <div class="mb-0">{!! nl2br(e($notificacao['conteudo'])) !!}</div>
                        @else
                            <p class="mb-0 text-muted">Conteúdo da notificação aparecerá aqui.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
