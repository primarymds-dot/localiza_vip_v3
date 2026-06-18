<div id='updateModal' class="modal fade updateModal" tabindex="-2" role="dialog" aria-labelledby="myModalLabel2"
    aria-hidden="true" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered modal-lg" wire:key="update-modulo-{{ $modulo['id'] ?? '0' }}">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title mt-0" id="myModalLabel2">Atualizar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form wire:submit.prevent='update'>
                <div class="modal-body ">

                    <div class="row ">


                        <div class='col-12 text-center'>

                            <div class="">
                                <label for="imagem4" class="mb-3">
                                    <figure wire:loading.remove wire:target='imgInput' style="width: 150px">
                                        @if ($imgInput4 && in_array($imgInput4->getClientOriginalExtension(), ['png', 'jpeg', 'jpg', 'ico']))
                                            <img src="{{ $imgInput4->temporaryUrl() }}"
                                                class="avatar-lg mx-auto img-thumbnail rounded-circle">
                                        @elseif(isset($modulo) && isset($modulo['img']))
                                            <img src="{{ asset('storage/user/' . $modulo['img']) }}"
                                                class="avatar-lg mx-auto img-thumbnail rounded-circle" />
                                        @else
                                            <img src="storage/user/padrao.jpg"
                                                class="avatar-lg mx-auto img-thumbnail rounded-circle">
                                        @endif
                                    </figure>
                                </label>
                                <figure
                                    class="avatar avatar-160 coverimg rounded-circle border-3 border-light shadow-md"
                                    wire:loading wire:target='imgInput4' style="width: 150px">
                                    <div class="spinner-border spinner-border-md text-primary me-2" role="status">
                                    </div>
                                </figure>


                                <input type="file" hidden id="imagem4" accept="image/*" capture
                                    wire:model="imgInput4">
                            </div>

                        </div>

                        <div class="col-12 col-md-6">
                            <div class="form-floating mb-3">
                                <input type="text"
                                    class="form-control maiusculo"
                                    id="moduloNomeAtual"
                                    value="{{ $modulo['nome'] ?? '' }}"
                                    readonly
                                    disabled>
                                <label for="moduloNomeAtual">Módulo</label>
                            </div>
                        </div>


                        <div class="col-12 col-md-6">
                            <div class="form-floating mb-3">
                                <select class="form-select @error('modulo.status') invalid @enderror"
                                    wire:model.live="modulo.status" id="moduloStatusAtual"
                                    aria-label="Status do módulo">
                                    <option value="Ativado">Ativado</option>
                                    <option value="Desativado">Desativado</option>
                                    <option value="Manutenção">Manutenção</option>
                                </select>
                                <label>Status</label>
                                @error('modulo.status')
                                    <div class="text-invalid">{{ $message }}
                                    </div>
                                @enderror
                            </div>

                        </div>

                        @include('livewire.modulos.modal._campos-limites')
                        @include('livewire.modulos.modal._campos-cobranca')
                        @include('livewire.modulos.modal._campos-metadata')
                        @include('livewire.modulos.modal._campos-planos')





                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-primary waves-effect waves-light" type="submit" wire:target='update'>
                        <span wire:target='update' wire:loading.attr='disabled' wire:loading.remove>Atualizar</span>
                        <span wire:target='update' wire:loading.attr='disabled' wire:loading> Atualizando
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
