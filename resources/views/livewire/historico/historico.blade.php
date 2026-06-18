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
                                            <div class='col-6 col-md-2'>
                                                <label for="">De:</label>
                                                <input type="date" class="form-control" wire:model.live='de'>

                                            </div>
                                            <div class='col-6 col-md-2 t'>
                                                <label for="">Até:</label>
                                                <input type="date" class="form-control text-righ"
                                                    wire:model.live='ate'>

                                            </div>


                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-hover mb-0">

                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        @if ($role != 'Cliente')
                                                            <th>Vendedor</th>
                                                        @endif
                                                        <th>Consultante</th>
                                                        <th>Modulo</th>
                                                        <th>Data</th>
                                                        <th>Status</th>
                                                        <th>Ref:</th>
                                                        <th>Mensagem</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($dados as $item)
                                                        <tr wire:key='consulta-{{ $item->id }}'>
                                                            <th scope="row">{{ $item->id }}</th>

                                                            @if ($role != 'Cliente')
                                                                <td>{{ $item->vendedor?->nome }}</td>
                                                            @endif
                                                            <td>{{ $item->consultante?->nome }}</td>
                                                            <td class="maiusculo">
                                                                {{ $item->modulo == 'veicular' ? 'PLACA' : $item->modulo }}
                                                            </td>
                                                            <td>{{ date('d-m-Y H:i', strtotime($item->data)) }}</td>
                                                            <td> {!! $item->statusMuter !!}</td>
                                                            <td>{{ $item->mensagem }}</td>
                                                            <td>{!! $item->painel_ou_api == 'API' ? '<span class="text-warning "> API </span>' : '<span class="text-primary "> Painel </span>'!!}</td>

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

                                        <hr class="my-5">

                                        <h5 class="mb-3">Transferências de Créditos</h5>

                                        <div class="row mb-4">
                                            <div class="col-12">
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <button type="button"
                                                        class="btn {{ $filtro_transferencias === 'hoje' ? 'btn-primary' : 'btn-outline-secondary' }}"
                                                        wire:click="filtrarTransferencias('hoje')">Hoje</button>
                                                    <button type="button"
                                                        class="btn {{ $filtro_transferencias === '7' ? 'btn-primary' : 'btn-outline-secondary' }}"
                                                        wire:click="filtrarTransferencias('7')">Últimos 7 dias</button>
                                                    <button type="button"
                                                        class="btn {{ $filtro_transferencias === '30' ? 'btn-primary' : 'btn-outline-secondary' }}"
                                                        wire:click="filtrarTransferencias('30')">Últimos 30 dias</button>
                                                    <button type="button"
                                                        class="btn {{ $filtro_transferencias === '' ? 'btn-primary' : 'btn-outline-secondary' }}"
                                                        wire:click="filtrarTransferencias('')">Todos</button>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-hover mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Data</th>
                                                        <th>Origem</th>
                                                        <th>Destino</th>
                                                        <th>E-mail</th>
                                                        <th>@</th>
                                                        <th>Quantidade</th>
                                                        <th>Tipo</th>
                                                        <th>Saldo origem</th>
                                                        <th>Saldo destino</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse ($transferencias as $item)
                                                        <tr wire:key="transferencia-{{ $item->id }}">
                                                            <th scope="row">{{ $item->id }}</th>
                                                            <td>{{ date('d/m/Y H:i', strtotime($item->data)) }}</td>
                                                            <td>
                                                                @if ($role === 'Cliente')
                                                                    —
                                                                @else
                                                                    {{ $item->origem?->nome }} ({{ $item->origem?->arroba }})
                                                                @endif
                                                            </td>
                                                            <td>{{ $item->destino?->nome }}</td>
                                                            <td>{{ $item->destino_email ?? $item->destino?->email }}</td>
                                                            <td>{{ $item->destino_arroba }}</td>
                                                            <td class="text-success">{{ number_format($item->valor, 2, ',', '.') }}</td>
                                                            <td><span class="badge bg-secondary">{{ $item->tipo_label }}</span></td>
                                                            <td>
                                                                @if ($item->tipo && str_starts_with($item->tipo, 'MASTER_'))
                                                                    ∞
                                                                @else
                                                                    {{ $item->formatarSaldo($item->saldo_origem_antes) }}
                                                                    →
                                                                    {{ $item->formatarSaldo($item->saldo_origem_depois) }}
                                                                @endif
                                                            </td>
                                                            <td>
                                                                {{ $item->formatarSaldo($item->saldo_destino_antes) }}
                                                                →
                                                                {{ $item->formatarSaldo($item->saldo_destino_depois) }}
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="10" class="text-center">Nenhuma transferência encontrada.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="col-12 mt-4 text-center">
                                            <div class="btn-group">
                                                {{ $transferencias->links() }}
                                            </div>
                                        </div>

                                        @if (\Illuminate\Support\Facades\Schema::hasTable('historico_estoque_planos'))
                                            <hr class="my-5">
                                            <h5 class="mb-3">Movimentações de Estoque de Planos</h5>
                                            <div class="table-responsive">
                                                <table class="table table-hover mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>#</th>
                                                            <th>Data</th>
                                                            @if ($role === 'Master')
                                                                <th>Vendedor</th>
                                                            @endif
                                                            <th>Plano</th>
                                                            <th>Tipo</th>
                                                            <th>Cliente</th>
                                                            <th>Qtd.</th>
                                                            <th>Estoque</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse ($movimentosEstoque as $item)
                                                            <tr wire:key="estoque-{{ $item->id }}">
                                                                <th scope="row">{{ $item->id }}</th>
                                                                <td>{{ date('d/m/Y H:i', strtotime($item->data)) }}</td>
                                                                @if ($role === 'Master')
                                                                    <td>{{ $item->vendedor?->nome }}</td>
                                                                @endif
                                                                <td>{{ $item->plano?->nome }}</td>
                                                                <td><span class="badge bg-secondary">{{ $item->tipo_label }}</span></td>
                                                                <td>{{ $item->cliente?->nome ?? '—' }}</td>
                                                                <td class="{{ $item->delta > 0 ? 'text-success' : 'text-danger' }}">
                                                                    {{ $item->delta > 0 ? '+' : '' }}{{ $item->delta }}
                                                                </td>
                                                                <td>{{ $item->quantidade_antes }} → {{ $item->quantidade_depois }}</td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="{{ $role === 'Master' ? 8 : 7 }}" class="text-center">
                                                                    Nenhuma movimentação de estoque encontrada.
                                                                </td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="col-12 mt-4 text-center">
                                                <div class="btn-group">
                                                    {{ $movimentosEstoque->links() }}
                                                </div>
                                            </div>
                                        @endif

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
