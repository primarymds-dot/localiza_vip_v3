<!-- Modal -->
<div class="modal fade" id="solicitarCodigoModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true"
    data-bs-backdrop="static" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title fs-5" id="exampleModalLabel">Recuperação de senha </h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form wire:submit.prevent='solicitarCodigoRecuperacao'>
                <div class="modal-body breadcrumb-theme">
                    <div class="row">
                        <div class="col-12">
                            <p>Ao solicitar, será enviado um código de confirmação para seu E-mail.</p>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-3">

                                <div class="form-floating">
                                    <input type="email" wire:model='Email' required
                                        class="form-control @error('Email') invalid @enderror"
                                        placeholder="Entre com e-mail">
                                    <label>E-mail </label>
                                    @error('Email')
                                    <div class="text-invalid">{{ $message }}</div>
                                @enderror
                                </div>

                              
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer">

                    <button class="btn btn-primary waves-effect waves-light" type="submit"
                        wire:target='solicitarCodigoRecuperacao'>
                        <span wire:target='solicitarCodigoRecuperacao' wire:loading.attr='disabled' wire:loading.remove>
                            Recupera </span>
                        <span wire:target='solicitarCodigoRecuperacao' wire:loading.attr='disabled' wire:loading>
                            Enviando Código
                            <div class="spinner-border spinner-border-sm text-secundary me-2" role="status"></div>
                        </span>
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
