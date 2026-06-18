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
                                                        <th>Nome</th>
                                                        <th>Valor</th>
                                                        <th>Período</th>
                                                        <th>Consultas/dia</th>
                                                        <th>Ordem</th>
                                                        <th>Status</th>
                                                        <th>Ação</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($dados as $item)
                                                        <tr wire:key='adm-{{ $item->id }}'>
                                                            <th scope="row">{{ $item->id }}</th>
                                                           
                                                            <td>{{ $item->nome }}</td>
                                                            <td>R$ {{ number_format($item->valor,2,',','.') }}</td>
                                                            <td>{{ $item->periodo }}</td>
                                                            <td>{{ $item->limiteConsultasDiario() > 0 ? $item->limiteConsultasDiario() : 'Ilimitado' }}</td>
                                                            <td>{{ $item->ordem }}</td>
                                                            <td>
                                                                @if ($item->estaAtivo())
                                                                    <span class="badge bg-success">Ativo</span>
                                                                @else
                                                                    <span class="badge bg-secondary">Inativo</span>
                                                                @endif
                                                            </td>
                                                          
                                                            <td>

                                                                <button class="btn btn-sm btn-outline-secondary"
                                                                    wire:click='show({{ $item->id }})'
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#updateModal">
                                                                    <i class="fa fa-edit"></i>
                                                                </button>

                                                                @if ($item->estaAtivo())
                                                                    <button class="btn btn-sm btn-outline-warning"
                                                                        wire:click='inativarConfirm({{ $item->id }})'
                                                                        wire:loading.remove wire:target='inativarConfirm'
                                                                        title="Inativar plano">
                                                                        <i class="fa fa-ban"></i>
                                                                    </button>
                                                                @endif

                                                                <button class="btn btn-sm btn-outline-danger"
                                                                    wire:click='deleteConfirm({{ $item->id }})'
                                                                    wire:loading.remove wire:target='deleteConfirm'>
                                                                    <i class="fa fa-trash"></i>
                                                                </button>

                                                                <button class="btn btn-sm btn-outline-danger"
                                                                    wire:loading wire:target='deleteConfirm,inativarConfirm'>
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
    @include('livewire.planos-master.modal.update')
    @include('livewire.planos-master.modal.store')

</div>
