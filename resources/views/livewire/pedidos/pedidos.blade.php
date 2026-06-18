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
                                            <div class='col-12 col-md-3 '>
                                                <input type="text" class="form-control" wire:model.live='search'
                                                    placeholder="Buscar">
                                            </div>

                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-hover mb-0">

                                                <thead>
                                                    <tr>
                                                        <th># ID</th>
                                                        <th>Vendedor</th>
                                                        <th>Valor</th>
                                                        <th>Período</th>
                                                        <th>Vencimento</th>
                                                        <th>Data Pagamento</th>
                                                        <th>Status </th>
                                                        <th>Utilizado ? </th>
                                                        <th>Visualizar</th>
                                                        @if($role == 'Master')
                                                        <th>Deletar</th>
                                                        @endif
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($dados as $item)
                                                        <tr wire:key='pedidos-{{ $item->id }}'>
                                                            <th scope="row">
                                                                {{ $item->identificador_pagamento }}
                                                            </th>

                                                            <td>{{ $item->vendedor?->nome }} </td>
                                                            <td>{{ number_format($item->valor, 2, ',', '.') }}</td>
                                                            <td>{{ $item->periodo }}</td>
                                                            <td>
                                                                @if ($item->tipo_recebimento == 'Manual')
                                                                    ----
                                                                @else
                                                                    {{ date('d-m-Y H:i', strtotime($item->vencimento)) }}
                                                                @endif
                                                            </td>
                                                            <td>

                                                                {{ $item->data_pagamento ? date('d-m-Y H:i', strtotime($item->data_pagamento)) : '---' }}


                                                            </td>
                                                            <td>
                                                                {!! $item->statusMuter !!}
                                                                @if ($item->tipo_recebimento == 'Manual' && $item->status == 'Aguardando' && $role == 'Master')
                                                                    <br>
                                                                    <button
                                                                        class="btn btn-sm btn-outline-primary waves-effect waves-light"
                                                                        wire:click='marcaPago({{ $item->id }})'>Marca
                                                                        como pago</button>
                                                                @endif

                                                            </td>
                                                            <td>{{ $item->utilizado }}  <br>
                                                                {{ $item->cliente ? $item->cliente?->nome : ''}}
                                                            </td>
                                                            <td>
                                                                <a class="btn btn-sm btn-outline-secondary"
                                                                    href="{{ route('pedido', $item->id) }}">
                                                                    <i class="fa fa-eye"></i>
                                                                </a>

                                                            </td>
                                                            @if($role == 'Master')
                                                            <td>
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
                                                            @endif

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


</div>
