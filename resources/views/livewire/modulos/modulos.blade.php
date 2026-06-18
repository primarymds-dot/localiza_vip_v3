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
                                                <button class="btn btn-primary waves-effect waves-light"
                                                    type="button" data-bs-toggle="modal" data-bs-target="#storeModal">
                                                    <span>Adicionar</span>

                                                </button>
                                            </div>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-hover mb-0">

                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Imagem</th>
                                                        <th>Módulo</th>
                                                        <th>Título</th>
                                                        <th>Ordem</th>
                                                        <th>Limite diário</th>
                                                        <th>Limite mensal</th>
                                                        <th>Cobrança</th>
                                                        <th>Custo (créditos)</th>
                                                        <th>Status</th>
                                                        <th>Ação</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($dados as $item)
                                                        <tr wire:key='adm-{{$item->id}}'>
                                                            <th scope="row">{{ $item->id }}</th>
                                                            <td class="tr-img tr-card-img"> <img src="{{ $item->imagem_url }}"
                                                                alt="{{ $item->nome }}"
                                                                class="avatar-sm img-thumbnail rounded-circle modulo-card-img modulo-card-img--sm" />
                                                        </td>
                                                            <td>{{ $item->nome }}</td>
                                                            <td>{{ $item->titulo_exibicao }}</td>
                                                            <td>{{ $item->ordem ?? 0 }}</td>
                                                            <td>{{ $item->limiteDiarioIlimitado() ? 'Ilimitado' : $item->qtd_diaria }}</td>
                                                            <td>{{ $item->limiteMensalIlimitado() ? 'Ilimitado' : ($item->qtd_mensal ?? 0) }}</td>
                                                            <td>{{ $item->tipo_cobranca_label }}</td>
                                                            <td>
                                                                @if ($item->ehPrePago())
                                                                    {{ number_format($item->custoEmCreditos(), 2, ',', '.') }}
                                                                @else
                                                                    —
                                                                @endif
                                                            </td>
                                                            <td>{!! $item->statusMuter !!}</td>
                                                            <td>

                                                                <button type="button"
                                                                    class="btn btn-sm btn-outline-secondary"
                                                                    wire:click="show({{ $item->id }})"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="show({{ $item->id }})"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#updateModal">
                                                                    <i class="fa fa-edit" wire:loading.remove wire:target="show({{ $item->id }})"></i>
                                                                    <span wire:loading wire:target="show({{ $item->id }})"
                                                                        class="spinner-border spinner-border-sm" role="status"></span>
                                                                </button>

                                                                <button class="btn btn-sm btn-outline-danger"
                                                                    wire:click='deleteConfirm({{ $item->id }})'
                                                                    wire:loading.remove wire:target='deleteConfirm'>
                                                                    <i class="fa fa-trash"></i>
                                                                </button>

                                                                <button class="btn btn-sm btn-outline-danger"
                                                                    wire:loading wire:target='deleteConfirm'>
                                                                    <div class="spinner-border spinner-border-sm text-danger" role="status">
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
    @include('livewire.modulos.modal.update')
                        @include('livewire.modulos.modal.store')

</div>


