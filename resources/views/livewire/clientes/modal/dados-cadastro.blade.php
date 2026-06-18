<div id="dadosCadastroModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="dadosCadastroLabel"
    aria-hidden="true" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title mt-0" id="dadosCadastroLabel">Dados do Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            @if (! empty($dadosClienteCadastro))
                @php
                    $textoCompleto = "Cliente: {$dadosClienteCadastro['nome']}\n\n"
                        . "Link de acesso:\n{$dadosClienteCadastro['link']}\n\n"
                        . "Usuário:\n{$dadosClienteCadastro['usuario']}\n\n"
                        . "Senha:\n{$dadosClienteCadastro['senha']}\n\n"
                        . "Criado em:\n{$dadosClienteCadastro['criado_em']}\n\n"
                        . "Expira em:\n{$dadosClienteCadastro['expira_em']}\n\n"
                        . "Plano:\n{$dadosClienteCadastro['plano']}";
                @endphp
                <div class="modal-body">
                    <p class="text-muted mb-3">Compartilhe os dados de acesso com o cliente.</p>

                    <div class="mb-3">
                        <label class="form-label text-muted mb-1">Nome</label>
                        <p class="mb-0 fw-semibold">{{ $dadosClienteCadastro['nome'] }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted mb-1">Link de acesso</label>
                        <p class="mb-0 fw-semibold text-break">{{ $dadosClienteCadastro['link'] }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted mb-1">Usuário</label>
                        <p class="mb-0 fw-semibold">{{ $dadosClienteCadastro['usuario'] }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted mb-1">Senha</label>
                        <p class="mb-0 fw-semibold">{{ $dadosClienteCadastro['senha'] }}</p>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted mb-1">Criado em</label>
                            <p class="mb-0 fw-semibold">{{ $dadosClienteCadastro['criado_em'] }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted mb-1">Expira em</label>
                            <p class="mb-0 fw-semibold">{{ $dadosClienteCadastro['expira_em'] }}</p>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label text-muted mb-1">Plano</label>
                        <p class="mb-0 fw-semibold">{{ $dadosClienteCadastro['plano'] }}</p>
                    </div>

                    <textarea id="dadosClienteCadastroTexto" class="d-none">{{ $textoCompleto }}</textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary"
                        onclick="copiarDadosClienteCadastro('dadosClienteCadastroTexto')">
                        Copiar Dados
                    </button>
                    <button type="button" class="btn btn-primary"
                        onclick="copiarLinkClienteCadastro('{{ $dadosClienteCadastro['link'] }}')">
                        Copiar Link de Acesso
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>
