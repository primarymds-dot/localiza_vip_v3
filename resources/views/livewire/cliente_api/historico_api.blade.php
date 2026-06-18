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

                                            <div class="col-6 col-md-4">
                                                <div class="form-floating   mt-3">
                                                    <select class="form-select"
                                                        wire:model.live="id_consultante"
                                                        aria-label="Floating label select example">
                                                        <option value="">Todos</option>
                                                        @foreach ($consultantes as $consultante)
                                                        <option value="{{$consultante->id}}">{{$consultante->nome}}</option>
                                                        @endforeach
                                                    </select>
                                                    <label>Consultante </label>
                                                </div>
                                            </div>

                                            <div class="col-6 col-md-4">
                                                <div class="form-floating   mt-3">
                                                    <select class="form-select"
                                                        wire:model.live="modulo"
                                                        aria-label="Floating label select example">
                                                        <option value="">Todos</option>
                                                        @foreach ($modulos as $item)
                                                        <option value="{{$item}}">{{$item}}</option>
                                                        @endforeach
                                                    </select>
                                                    <label>Módulo </label>
                                                </div>
                                            </div>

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
                                                    
                                                        <th>Consultante</th>
                                                        <th>Data</th>
                                                        <th>Modulo</th>
                                                        <th>Total Consultas</th>
                                                     
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($dados as $item)
                                                        <tr wire:key='consulta-{{ $item->id }}'>
                                                         
                                                            <td>{{ $item->consultante?->nome }}</td>
                                                         
                                                            <td>{{ date('d-m-Y', strtotime($item->data)) }}</td>
                                                          
                                                            <td>{{ $item->modulo}}</td>
                                                            <td>{{ $item->total_consultas }}</td>
                                                            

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
