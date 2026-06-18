<!-- Modal -->
<div class="modal fade" id="recuperarModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true"
    data-bs-backdrop="static" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title fs-5" id="exampleModalLabel">Recuperação </h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form wire:submit.prevent='recuperar'>
                <div class="modal-body breadcrumb-theme mb-2">
                    <div class="row">
                        <div class="col-12">
                            <p>Digite o código enviando ao seu E-mail, após clicaer em recuperar será enviado a sua nova
                                senha temporária</p>
                        </div>
                        <div class="col-md-12 ">

                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="text" wire:model='codigo' required
                                        class="form-control @error('codigo') invalid @enderror"
                                        placeholder="Entre com  o código">
                                    <label>Código </label>
                                    @error('codigo')
                                    <div class="text-invalid">{{ $message }}</div>
                                @enderror
                                </div>
                               
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer ">

                    <button class="btn btn-primary waves-effect waves-light" type="submit" wire:target='recuperar'>
                        <span wire:target='recuperar' wire:loading.attr='disabled' wire:loading.remove> Recupera </span>
                        <span wire:target='recuperar' wire:loading.attr='disabled' wire:loading> Enviando Código de
                            recuperação...
                            <div class="spinner-border spinner-border-sm text-secundary me-2" role="status"></div>
                        </span>
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
