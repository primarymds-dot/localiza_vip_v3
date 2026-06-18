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

                        <div class="row">
                            <div class="col-lg-12">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="row mb-5">
                                            <div class='col-6 '>
                                                <input type="text" class="form-control" wire:model.live='search'
                                                    placeholder="Buscar por nome">
                                            </div>
                                            <div class="col-6 text-end">
                                                <button class="btn btn-primary waves-effect waves-light" type="button"
                                                    data-bs-toggle="modal" data-bs-target="#storeModal">
                                                    <span>Adicionar</span>

                                                </button>
                                            </div>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-hover mb-0">

                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Avatar</th>
                                                        <th>Nome</th>
                                                        <th>E-mail</th>
                                                        <th>Whatsapp</th>

                                                        <th>Ação</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($dados as $item)
                                                        <tr wire:key='adm-{{ $item->id }}'>
                                                            <th scope="row">{{ $item->id }}</th>
                                                            <td class="tr-img tr-card-img"> <img src="{{ asset('storage/user/' . $item->img) }}" 
                                                                    class="avatar-sm  img-thumbnail rounded-circle" />
                                                            </td>
                                                            <td>{{ $item->nome }}</td>
                                                            <td>{{ $item->email }}</td>
                                                            <td>{{ $item->telefone }}</td>

                                                            <td>

                                                                <button class="btn btn-sm btn-outline-secondary"
                                                                    wire:click='show({{ $item->id }})'
                                                                    data-bs-toggle="modal" data-bs-target="#updateModal">
                                                                    <i class="fa fa-edit"></i>
                                                                </button>

                                                                <button class="btn btn-sm btn-outline-danger"
                                                                    wire:click='deleteConfirm({{ $item->id }})'
                                                                    wire:loading.remove wire:target='deleteConfirm'>
                                                                    <i class="fa fa-trash"></i>
                                                                </button>

                                                                <button class="btn btn-sm btn-outline-danger"
                                                                    wire:loading wire:target='deleteConfirm'>
                                                                    <div class="spinner-border spinner-border-sm text-danger"
                                                                        role="status">
                                                                    </div>
                                                                </button>

                                                            </td>

                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="col-12 mt-4 text-center">
                                            <div class="btn-group">
                                                {{ $dados->links() }}
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>


                        </div>

                        <div class="row">
                            <div class="col-lg-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h4 class="card-title mb-4">Segurança da Conta Master</h4>

                                        <div class="mb-3">
                                            <label class="text-muted d-block">Último acesso</label>
                                            <strong>{{ $contaMaster?->ultimo_acesso_em?->format('d/m/Y H:i:s') ?? '—' }}</strong>
                                        </div>
                                        <div class="mb-3">
                                            <label class="text-muted d-block">IP do último acesso</label>
                                            <strong>{{ $contaMaster?->ultimo_acesso_ip ?? '—' }}</strong>
                                        </div>
                                        <div class="mb-3">
                                            <label class="text-muted d-block">Dispositivo</label>
                                            <strong class="small">{{ $contaMaster?->ultimo_acesso_dispositivo ?? '—' }}</strong>
                                        </div>
                                        <div class="mb-4">
                                            <label class="text-muted d-block">Tentativas de login falhas</label>
                                            <strong>{{ $contaMaster?->tentativas_login_falhas ?? 0 }}</strong>
                                        </div>

                                        <hr>

                                        <h5 class="mb-3">Autenticação em duas etapas (2FA)</h5>

                                        @if ($contaMaster?->two_factor_enabled)
                                            <p class="text-success mb-3">2FA ativo para sua conta.</p>
                                            <div class="mb-3">
                                                <div class="form-floating">
                                                    <input type="text" wire:model="twoFactorCodigo" maxlength="6"
                                                        class="form-control" placeholder="000000" inputmode="numeric">
                                                    <label>Código do autenticador</label>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-outline-danger btn-sm"
                                                wire:click="desativar2fa">
                                                Desativar 2FA
                                            </button>
                                        @else
                                            @if ($twoFactorSecretTemp)
                                                <p class="text-muted small">Adicione a chave no Google Authenticator ou app compatível:</p>
                                                <p class="fw-semibold text-break user-select-all">{{ $twoFactorSecretTemp }}</p>
                                                <p class="text-muted small text-break">{{ $twoFactorUri }}</p>
                                                <div class="mb-3">
                                                    <div class="form-floating">
                                                        <input type="text" wire:model="twoFactorCodigo" maxlength="6"
                                                            class="form-control" placeholder="000000" inputmode="numeric">
                                                        <label>Confirmar código</label>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn btn-primary btn-sm me-2"
                                                    wire:click="confirmar2fa">
                                                    Confirmar 2FA
                                                </button>
                                            @else
                                                <p class="text-warning mb-3">2FA desativado. Recomendado para contas Master.</p>
                                                <button type="button" class="btn btn-primary btn-sm"
                                                    wire:click="iniciar2fa">
                                                    Ativar 2FA
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h4 class="card-title mb-4">Eventos de Segurança</h4>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Tipo</th>
                                                        <th>E-mail</th>
                                                        <th>IP</th>
                                                        <th>Data/Hora</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse ($eventosSeguranca as $evento)
                                                        <tr wire:key="evento-seg-{{ $evento->id }}">
                                                            <td>{{ $evento->tipo }}</td>
                                                            <td>{{ $evento->email ?? '—' }}</td>
                                                            <td>{{ $evento->ip ?? '—' }}</td>
                                                            <td>{{ $evento->created_at?->format('d/m/Y H:i:s') }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="4" class="text-center text-muted py-3">
                                                                Nenhum evento registrado.
                                                            </td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-lg-12">
                                <div class="card">
                                    <div class="card-body">
                                        <h4 class="card-title mb-4">Últimos Acessos</h4>
                                        <div class="table-responsive">
                                            <table class="table table-hover mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Usuário</th>
                                                        <th>IP</th>
                                                        <th>Dispositivo</th>
                                                        <th>Data/Hora</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse ($ultimosAcessos as $acesso)
                                                        <tr wire:key="ultimo-acesso-{{ $acesso->id }}">
                                                            <td>{{ $acesso->usuario?->nome ?? '—' }}</td>
                                                            <td>{{ $acesso->ip }}</td>
                                                            <td class="small">{{ $acesso->dispositivo ?? '—' }}</td>
                                                            <td>{{ $acesso->created_at?->format('d/m/Y H:i:s') }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="4" class="text-center text-muted py-3">
                                                                Nenhum acesso registrado ainda.
                                                            </td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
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

    @include('livewire.masters.modal.update')
    @include('livewire.masters.modal.store')

</div>
