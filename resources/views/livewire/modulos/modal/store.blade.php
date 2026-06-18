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
                                <select class="form-select @error('modulo.nome') invalid @enderror"
                                    wire:model="modulo.nome" aria-label="Floating label select example">
                                    <option value="">Selecione</option>
                                    @foreach ($array as $opcao)
                                        @php
                                            $existe = false;
                                            foreach ($dados as $item) {
                                                if ($item->nome == $opcao) {
                                                    $existe = true;
                                                    break;
                                                }
                                            }
                                        @endphp

                                        @if (!$existe)
                                            <option value="{{ $opcao }}">{{ $opcao }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                <label>Nome</label>
                                @error('modulo.nome')
                                    <div class="text-invalid">{{ $message }}
                                    </div>
                                @enderror
                            </div>

                        </div>


                        <div class="col-12 col-md-6">
                            <div class="form-floating mb-3">
                                <select class="form-select @error('modulo.status') invalid @enderror"
                                    wire:model="modulo.status" aria-label="Floating label select example">
                                    <option value="">Selecione</option>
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
