<div id='storeModal' class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel3" aria-hidden="true"
    wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title mt-0" id="myModalLabel3">Cadastrar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form wire:submit.prevent='store'>
                <div class="modal-body ">

                    <div class="row ">

                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="text" wire:model='plano.nome'
                                        class="form-control @error('plano.nome') invalid @enderror" placeholder="Nome"
                                        required>
                                    <label>Nome </label>
                                    @error('plano.nome')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="text" wire:model='plano.valor'
                                        class="form-control money @error('plano.valor') invalid @enderror" placeholder="Valor"
                                        required>
                                    <label>Valor </label>
                                    @error('plano.valor')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="number" wire:model='plano.periodo'
                                        class="form-control @error('plano.periodo') invalid @enderror" placeholder="Período"
                                        required>
                                    <label>Período (em dias) </label>
                                    @error('plano.periodo')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                       

                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="number" wire:model='plano.limite_consultas_diario'
                                        class="form-control @error('plano.limite_consultas_diario') invalid @enderror"
                                        placeholder="Limite diário de consultas" min="0">
                                    <label>Limite diário de consultas (0 = ilimitado)</label>
                                    @error('plano.limite_consultas_diario')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="number" wire:model='plano.ordem'
                                        class="form-control @error('plano.ordem') invalid @enderror" placeholder="Ordem de exibição"
                                        required>
                                    <label>Ordem de exibição </label>
                                    @error('plano.ordem')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>


                       







                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-primary waves-effect waves-light" type="submit" wire:target='store'>
                        <span wire:target='store' wire:loading.attr='disabled' wire:loading.remove>Cadastrar</span>
                        <span wire:target='store' wire:loading.attr='disabled' wire:loading> Cadastrando
                            <div class="spinner-border spinner-border-sm text-secundary me-2" role="status">
                            </div>
                        </span>
                    </button>


                </div>

            </form>
        </div>
        <!-- /.modal-content -->
    </div>
    <!-- /.modal-dialog -->
</div>
