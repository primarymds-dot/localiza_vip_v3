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
                                            <div class='col-6 text-'>
                                                <input type="text" class="form-control" wire:model.live='search'
                                                    placeholder="Buscar por nome">
                                            </div>
                                            <div class="col-6 text-end">
                                                @if ($role == 'Master' || $role == 'Vendedor')
                                                    <button class="btn btn-success waves-effect waves-light me-2" type="button"
                                                        data-bs-toggle="modal" data-bs-target="#enviarCreditosModal">
                                                        <span>Enviar Créditos</span>
                                                    </button>
                                                @endif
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
                                                        @if ($role != 'Cliente')
                                                            <th>Ref.Vendedor</th>
                                                        @endif
                                                        <th>Avatar</th>
                                                        <th>Nome</th>
                                                        <th>E-mail</th>
                                                        <th>Expiração</th>
                                                        <th>Status</th>
                                                        <td>{{ ($usaEstoquePlanos ?? false) && $role === 'Vendedor' ? 'Aplicar Plano' : 'Add. Período' }}</td>
                                                        <th>Ação</th>
                                                      
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($dados as $item)
                                                        <tr wire:key='adm-{{ $item->id }}'>
                                                            <th scope="row">{{ $item->id }}</th>
                                                            @if ($role != 'Cliente')
                                                                <td>{{ $item->vendedor?->nome }}</td>
                                                            @endif

                                                            <td class="tr-img tr-card-img"> <img
                                                                    src="{{ asset('storage/user/' . $item->img) }}"
                                                                    class="avatar-sm  img-thumbnail rounded-circle" />
                                                            </td>
                                                            <td>{{ $item->nome }}</td>
                                                            <td>{{ $item->email }}</td>
                                                            <td>{{ $item->data_vencimento ? date('d-m-Y H:m', strtotime($item->data_vencimento)) : '---' }}
                                                            </td>
                                                            <td>
                                                                @if ($role == 'Vendedor')
                                                                    <x-cliente.badge-vencimento :data-vencimento="$item->data_vencimento" />
                                                                @elseif (!$item->data_vencimento)
                                                                    <span class="text-warning">----</span>
                                                                @elseif($item->data_vencimento < date('Y-m-d H:i'))
                                                                    <span class="text-danger">Desativado</span>
                                                                @else
                                                                    <span class="text-success">Ativado</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if ($role == 'Vendedor')
                                                                    <button class="btn btn-sm btn-outline-secondary"
                                                                        wire:click='show({{ $item->id }})'
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#addSaldoModal">
                                                                        <i class="fa fa-plus"></i>
                                                                    </button>
                                                                @endif
                                                            </td>
                                                            <td>

                                                                <button class="btn btn-sm btn-outline-secondary"
                                                                    wire:click='show({{ $item->id }})'
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#updateModal">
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

                    </div>

                    <!-- FOOTER -->
                    @include('livewire.lib.footer')
                    <!-- END: FOOTER -->
            </div>

    </div>

    <div class="activity-sidebar-overlay"></div>
    @include('livewire.clientes.modal.update')
    @include('livewire.clientes.modal.store')
    @include('livewire.clientes.modal.dados-cadastro')
    @include('livewire.clientes.modal.add-periodo')
    @include('livewire.lib.modal.enviar-creditos')

</div>
