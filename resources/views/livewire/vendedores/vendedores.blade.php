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
                                                <button class="btn btn-success waves-effect waves-light me-2" type="button"
                                                    data-bs-toggle="modal" data-bs-target="#enviarCreditosModal">
                                                    <span>Enviar Créditos</span>
                                                </button>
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
                                                        <th>Saldo</th>
                                                        <th>Recebidos</th>
                                                        <th>Distribuídos</th>
                                                        <th>Utilizados</th>
                                                        <th>Clientes</th>
                                                        <th>Status</th>
                                                        <th>Ação</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($dados as $item)
                                                        @php($resumo = $resumosRepasse[$item->id] ?? null)
                                                        <tr wire:key='adm-{{ $item->id }}'>
                                                            <th scope="row">{{ $item->id }}</th>
                                                            <td class="tr-img tr-card-img"> <img
                                                                    src="{{ asset('storage/user/' . $item->img) }}"
                                                                    class="avatar-sm  img-thumbnail rounded-circle" />
                                                            </td>
                                                            <td>{{ $item->nome }}</td>
                                                            <td>{{ $item->email }}</td>
                                                            <td>{{ $item->telefone }}</td>
                                                            <td>{{ number_format($resumo['saldo'] ?? $item->saldo, 2, ',', '.') }}</td>
                                                            <td>{{ number_format($resumo['creditos_recebidos'] ?? 0, 2, ',', '.') }}</td>
                                                            <td>{{ number_format($resumo['creditos_distribuidos'] ?? 0, 2, ',', '.') }}</td>
                                                            <td>{{ number_format($resumo['creditos_utilizados'] ?? 0, 2, ',', '.') }}</td>
                                                            <td>{{ $resumo['clientes'] ?? 0 }}</td>
                                                            <td>
                                                                {!! $item->status_vendedor == 'Ativado'
                                                                    ? '<span class="text-success">Ativado</span>'
                                                                    : '<span class="text-danger">Desativado</span>' !!}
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

    @include('livewire.vendedores.modal.update')
    @include('livewire.vendedores.modal.store')
    @include('livewire.lib.modal.enviar-creditos')

</div>
