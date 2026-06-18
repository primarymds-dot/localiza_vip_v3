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
                            <div class="col">
                                <div class="row">
                                    @foreach ($dados as $item)
                                        <div class="col-md-3 m-b-sm" wire:key='dados-pplano-{{ $item->id }}'>
                                            <ul class="list-group st-pricing-table">
                                                <li class="list-group-item">
                                                    <h3 class="st-pricing-table-header">{{ $item->nome }}</h3>
                                                </li>
                                                <li class="list-group-item">Período de {{ $item->periodo }}
                                                        
                                                    {{ ( $item->periodo > 1 ) ? 'dias' : 'dia'}}</li>
                                                <li class="list-group-item">Valor do plano: R$ {{ number_format($item->valor, 2, ',', '.') }}
                                                </li>

                                                <li class="list-group-item">
                                                    <button type="button" class="btn btn-success btn-lg" wire:click.prevent='adquirir({{$item->id}})'>
                                                        Adiquirir
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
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
