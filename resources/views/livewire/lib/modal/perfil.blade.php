<div id='perfilModal' class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true"
    wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title mt-0" id="myModalLabel">Perfil</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form wire:submit.prevent='submit'>
                <div class="modal-body ">


                    <div class="row ">
                        <div class='col-12 text-center'>

                            <div class="">
                                <label for="imagem" class="mb-3">
                                    <figure wire:loading.remove wire:target='imgInput' style="width: 150px">
                                        @if ($imgInput && in_array($imgInput->getClientOriginalExtension(), ['png', 'jpeg', 'jpg', 'ico']))
                                            <img src="{{ $imgInput->temporaryUrl() }}"
                                                class="avatar-lg mx-auto img-thumbnail rounded-circle">
                                        @elseif(isset($perfil) && $perfil['img'])
                                            <img src="{{ asset('storage/user/' . $perfil['img']) }}"
                                                class="avatar-lg mx-auto img-thumbnail rounded-circle" />
                                        @else
                                            <img src="storage/user/padrao.jpg"
                                                class="avatar-lg mx-auto img-thumbnail rounded-circle">
                                        @endif
                                    </figure>
                                </label>
                                <figure
                                    class="avatar avatar-160 coverimg rounded-circle border-3 border-light shadow-md"
                                    wire:loading wire:target='imgInput' style="width: 150px">
                                    <div class="spinner-border spinner-border-md text-primary me-2" role="status">
                                    </div>
                                </figure>




                                <input type="file" hidden id="imagem" accept="image/*" capture
                                    wire:model="imgInput">
                            </div>

                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="text" wire:model='perfil.nome'
                                        class="form-control @error('perfil.nome') invalid @enderror" placeholder="Nome"
                                        required>
                                    <label>Nome </label>
                                    @error('perfil.nome')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="text" wire:model='perfil.cpf_cnpj'
                                        class="form-control cpf @error('perfil.cpf_cnpj') invalid @enderror"
                                        placeholder="CPF">
                                    <label>CPF </label>
                                    @error('perfil.cpf_cnpj')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>


                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="text" wire:model='perfil.telefone'
                                        class="form-control telefone @error('perfil.telefone') invalid @enderror"
                                        placeholder="Whatsapp">
                                    <label>Whatsapp </label>
                                    @error('perfil.telefone')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>


                        </div>

                        <div class="col-md-6">

                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="email" wire:model='perfil.email'
                                        class="form-control @error('perfil.email') invalid @enderror"
                                        placeholder="E-mail" required>
                                    <label>E-mail </label>
                                    @error('perfil.email')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="text" wire:model='perfil.password'
                                        class="form-control @error('perfil.password') invalid @enderror"
                                        placeholder="Senha">
                                    <label>Senha </label>
                                    @if ($role === 'Master')
                                        <small class="text-muted d-block mt-1">Mín. 16 caracteres, maiúsculas, minúsculas, números e símbolos.</small>
                                    @endif
                                    @error('perfil.password')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                        </div>








                    </div>


                </div>
                <div class="modal-footer">
                    <button class="btn btn-primary waves-effect waves-light" type="submit" wire:target='submit'>
                        <span wire:target='submit' wire:loading.attr='disabled' wire:loading.remove>Atualizar</span>
                        <span wire:target='submit' wire:loading.attr='disabled' wire:loading> Atualizando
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
