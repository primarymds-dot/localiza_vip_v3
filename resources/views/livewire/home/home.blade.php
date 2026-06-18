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

                        <div class="card">
                            <div class="card-body">
                            <div class="row">
                                @if ($vencimento)
                                    <div class="col-12">
                                        <div class="alert alert-danger light-alert" role="alert">
                                            Seu plano está vencendo, não deixe de renovar, Data de Vencimento: <strong>
                                                {{ date('d-m-Y H:i', strtotime(auth()->user()->data_vencimento)) }}
                                            </strong>
                                        </div>
                                    </div>
                                @endif

                                <x-saudacao-painel :saudacao="$saudacao" />

                                <x-notificacao-global :notificacao="$notificacaoGlobal" />

                                <div class="col-12">
                                    <div class="mb-3">
                                        <div class="form-floating">
                                            <input type="text" wire:model.live='search'
                                                class="form-control @error('search') invalid @enderror"
                                                placeholder="Buscar por nome do módulo">
                                            <label>Buscar por nome do módulo</label>
                                        </div>
                                    </div>
                                </div>

                                @foreach ($dados as $item)
                                    <x-modulo.card-home
                                        :modulo="$item"
                                        :resumo="$item->card_resumo ?? []"
                                    />
                                @endforeach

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
