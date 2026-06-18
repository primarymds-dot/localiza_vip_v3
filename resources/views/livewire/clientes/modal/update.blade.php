<div id='updateModal' class="modal fade updateModal" tabindex="-2" role="dialog" aria-labelledby="myModalLabel2"
    aria-hidden="true" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered" wire:key='update'>
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title mt-0" id="myModalLabel2">Atualizar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form wire:submit.prevent='update'>
                <div class="modal-body ">

                    <div class="row ">

                        @if ($role == 'Master')
                            <div class="col-6">
                                <div class="form-floating mb-3">
                                    <select class="form-select @error('user.vendedor_id') invalid @enderror"
                                        wire:model="user.vendedor_id" aria-label="Floating label select example">
                                        <option value="">Selecione</option>
                                        @foreach ($vendedores as $item)
                                            <option value="{{ $item->id }}" wire:key='adm-{{ $item->id }}'>
                                                {{ $item->nome }}</option>
                                        @endforeach
                                    </select>
                                    <label>Vendedores</label>
                                    @error('user.vendedor_id')
                                        <div class="text-invalid">{{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            </div>
                        @endif

                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="text" wire:model='user.nome'
                                        class="form-control @error('user.nome') invalid @enderror" placeholder="Nome"
                                        required>
                                    <label>Nome </label>
                                    @error('user.nome')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="text" wire:model='user.cpf_cnpj'
                                        class="form-control cpf @error('user.cpf_cnpj') invalid @enderror"
                                        placeholder="CPF">
                                    <label>CPF </label>
                                    @error('user.cpf_cnpj')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>


                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="text" wire:model='user.telefone'
                                        class="form-control telefone @error('user.telefone') invalid @enderror"
                                        placeholder="Whatsapp">
                                    <label>Whatsapp </label>
                                    @error('user.telefone')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>


                        </div>

                        <div class="col-md-6">

                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="email" wire:model='user.email'
                                        class="form-control @error('user.email') invalid @enderror" placeholder="E-mail"
                                        required>
                                    <label>E-mail </label>
                                    @error('user.email')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="text" wire:model='user.password'
                                        class="form-control @error('user.password') invalid @enderror"
                                        placeholder="Senha">
                                    <label>Senha </label>
                                    @error('user.password')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                        </div>


                        @if ($role == 'Master')
                            <div class="col-12">
                                <hr>
                                Área Master
                            </div>

                            <div class="col-md-12">
                                <div class="mb-3">
                                    <div class="form-floating">
                                        <input type="datetime-local" wire:model='user.data_vencimento'
                                            class="form-control @error('user.data_vencimento') invalid @enderror"
                                            placeholder="Whatsapp">
                                        <label>Data e Hora do vencimento </label>
                                        @error('user.data_vencimento')
                                            <div class="text-invalid">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        @endif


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
