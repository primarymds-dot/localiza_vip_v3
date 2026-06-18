<div class="col-12" id="backup-sistema">
    <div class="card">
        <div class="card-body">
            <div class="row mb-4 align-items-center">
                <div class="col-md-8">
                    <h4 class="card-title mb-1">Backup do Sistema</h4>
                    <p class="text-muted mb-0">
                        Gera arquivo <code>.sql</code> com banco MySQL, configuracoes, modulos, planos e usuarios.
                        Armazenamento: <code>{{ $diretorio }}</code>
                    </p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <button class="btn btn-primary waves-effect waves-light"
                        type="button"
                        wire:click="gerarBackup"
                        wire:loading.attr="disabled"
                        wire:target="gerarBackup">
                        <span wire:loading.remove wire:target="gerarBackup">
                            <i class="fa fa-database me-1"></i> Gerar Backup
                        </span>
                        <span wire:loading wire:target="gerarBackup">
                            <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                            Gerando...
                        </span>
                    </button>
                </div>
            </div>

            <div class="alert alert-info mb-4">
                Backups automaticos sao executados diariamente via agendador Laravel
                (<code>php artisan schedule:run</code>). Retencao padrao: 30 dias.
            </div>

            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Arquivo</th>
                            <th>Tipo</th>
                            <th>Metodo</th>
                            <th>Tamanho</th>
                            <th>Status</th>
                            <th>Gerado em</th>
                            <th>Por</th>
                            <th>Acao</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($backups as $item)
                            <tr wire:key="backup-{{ $item->id }}">
                                <th scope="row">{{ $item->id }}</th>
                                <td>{{ $item->arquivo }}</td>
                                <td>
                                    <span class="badge {{ $item->tipo === 'automatico' ? 'bg-secondary' : 'bg-primary' }}">
                                        {{ ucfirst($item->tipo) }}
                                    </span>
                                </td>
                                <td>{{ $item->metodo ?? '-' }}</td>
                                <td>{{ $item->tamanhoFormatado() }}</td>
                                <td>
                                    @if ($item->status === 'concluido')
                                        <span class="badge bg-success">Concluido</span>
                                    @elseif ($item->status === 'falhou')
                                        <span class="badge bg-danger" title="{{ $item->mensagem_erro }}">Falhou</span>
                                    @else
                                        <span class="badge bg-warning text-dark">{{ ucfirst($item->status) }}</span>
                                    @endif
                                </td>
                                <td>{{ $item->created_at?->format('d/m/Y H:i') }}</td>
                                <td>{{ $item->usuario?->nome ?? ($item->tipo === 'automatico' ? 'Sistema' : '-') }}</td>
                                <td class="text-nowrap">
                                    @if ($item->status === 'concluido')
                                        <button class="btn btn-sm btn-outline-primary"
                                            wire:click="download({{ $item->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="download({{ $item->id }})"
                                            title="Download .sql">
                                            <i class="fa fa-download"></i>
                                        </button>

                                        <button class="btn btn-sm btn-outline-warning"
                                            wire:click="restoreConfirm({{ $item->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="restoreConfirm({{ $item->id }})"
                                            title="Restaurar backup">
                                            <i class="fa fa-undo"></i>
                                        </button>
                                    @endif

                                    <button class="btn btn-sm btn-outline-danger"
                                        wire:click="deleteConfirm({{ $item->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="deleteConfirm({{ $item->id }})"
                                        title="Excluir backup">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    Nenhum backup registrado. Clique em "Gerar Backup" para criar o primeiro.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $backups->links() }}
            </div>
        </div>
    </div>
</div>
