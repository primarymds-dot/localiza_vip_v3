<div id="enviarCreditosModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="enviarCreditosModalLabel"
    aria-hidden="true" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title mt-0" id="enviarCreditosModalLabel">Enviar Créditos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form wire:submit.prevent="enviarCreditos">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="text" wire:model="credito_email"
                                        class="form-control @error('credito_email') invalid @enderror"
                                        placeholder="E-mail ou @usuário" required>
                                    <label>E-mail ou @usuário do destinatário</label>
                                    @error('credito_email')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="text" wire:model="credito_quantidade"
                                        class="form-control @error('credito_quantidade') invalid @enderror"
                                        placeholder="0,00" required>
                                    <label>Quantidade de créditos</label>
                                    @error('credito_quantidade')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-success waves-effect waves-light" type="submit"
                        wire:target="enviarCreditos">
                        <span wire:target="enviarCreditos" wire:loading.attr="disabled" wire:loading.remove>Enviar</span>
                        <span wire:target="enviarCreditos" wire:loading.attr="disabled" wire:loading>
                            Enviando
                            <div class="spinner-border spinner-border-sm text-secundary me-2" role="status"></div>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
