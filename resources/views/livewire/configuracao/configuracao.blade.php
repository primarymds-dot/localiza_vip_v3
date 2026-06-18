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

                        <form wire:submit.prevent="update" novalidate>
                            <!-- contete -->
                            <div class="row ">
                                <div class='col-md-6'>
                                    <div class="row">
                                        <div class="col-12">
                                            <div class="card ">
                                                <div class="card-body ">
                                                    <h4 class="card-title mb-4">Dados</h4>
                                                    <div class="row ">

                                                        <div class='col-12 text-center'>

                                                            <div class="">

                                                                <label for="imagem3" class="mb-3">
                                                                    <figure wire:loading.remove wire:target='imgInput'
                                                                        style="width: 150px">
                                                                        @if ($imgInput && in_array(strtolower($imgInput->getClientOriginalExtension()), ['png', 'jpeg', 'jpg', 'webp', 'ico']))
                                                                            <img src="{{ $imgInput->temporaryUrl() }}"
                                                                                class="avatar-lg mx-auto img-thumbnail rounded-circle ">
                                                                        @elseif(isset($configuracao) && $configuracao['logo'])
                                                                            <img src="{{ asset('storage/config/' . $configuracao['logo']) }}"
                                                                                class="avatar-lg mx-auto img-thumbnail rounded-circle" />
                                                                        @else
                                                                            <img src="storage/config/padrao.jpg"
                                                                                class="avatar-lg mx-auto img-thumbnail rounded-circle">
                                                                        @endif
                                                                    </figure>
                                                                </label>
                                                                <figure
                                                                    class="avatar avatar-160 coverimg rounded-circle border-3 border-light shadow-md"
                                                                    wire:loading wire:target='imgInput'>
                                                                    <div class="spinner-border spinner-border-md text-primary me-2"
                                                                        role="status">
                                                                    </div>
                                                                </figure>



                                                                <input type="file" hidden id="imagem3"
                                                                    accept="image/*" capture wire:model="imgInput">
                                                            </div>

                                                        </div>


                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <div class="form-floating">
                                                                    <input type="text" wire:model='configuracao.nome'
                                                                        class="form-control @error('configuracao.nome') invalid @enderror"
                                                                        placeholder="Nome">
                                                                    <label>Nome </label>
                                                                    @error('configuracao.nome')
                                                                        <div class="text-invalid">{{ $message }}</div>
                                                                    @enderror
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <div class="form-floating">
                                                                    <input type="text"
                                                                        wire:model='configuracao.descricao'
                                                                        class="form-control @error('configuracao.descricao') invalid @enderror"
                                                                        placeholder="Descrição">
                                                                    <label>Descrição </label>
                                                                    @error('configuracao.descricao')
                                                                        <div class="text-invalid">{{ $message }}</div>
                                                                    @enderror
                                                                </div>
                                                            </div>
                                                        </div>


                                                    </div>

                                                </div>

                                            </div>

                                        </div>

                                    </div>

                                </div>

                                <div class='col-md-6'>
                                    <div class='row'>
                                        <div class="col-12">
                                            <div class="card ">
                                                <div class="card-body ">
                                                    <div class="row">
                                                        <h4 class="card-title mb-4">Recebimento</h4>
                                                        <hr>

                                                        <div class="col-12 col-md-12">
                                                            <div class="form-floating mb-3">
                                                                <select
                                                                    class="form-select @error('configuracao.tipo_recebimento') invalid @enderror"
                                                                    wire:model="configuracao.tipo_recebimento"
                                                                    aria-label="Floating label select example">
                                                                    <option value="">Selecione</option>
                                                                    <option value="Manual">Manual</option>
                                                                    <option value="Mercado Pago">Mercado Pago</option>
                                                                    <option value="Asaas">Asaas</option>
                                                                </select>
                                                                <label>Modulo de Recebimento</label>
                                                                @error('configuracao.tipo_recebimento')
                                                                    <div class="text-invalid">{{ $message }}
                                                                    </div>
                                                                @enderror
                                                            </div>

                                                        </div>

                                                    </div>


                                                    <h4 class="card-title mb-4">Token MP</h4>
                                                    <hr>
                                                    <div class="row ">

                                                        <div class="col-12">
                                                            <div class="mb-3">
                                                                <div class="form-floating">
                                                                    <input type="text"
                                                                        wire:model='configuracao.acess_token_mp'
                                                                        class="form-control @error('configuracao.acess_token_mp') invalid @enderror"
                                                                        placeholder="Token MP">
                                                                    <label>Token MP</label>
                                                                    @error('configuracao.acess_token_mp')
                                                                        <div class="text-invalid">{{ $message }}</div>
                                                                    @enderror
                                                                </div>
                                                            </div>
                                                        </div>


                                                    </div>
                                                    <h4 class="card-title mb-4">Token ASAAS</h4>
                                                    <hr>
                                                    <div class="row ">

                                                        <div class="col-12">
                                                            <div class="mb-3">
                                                                <div class="form-floating">
                                                                    <input type="text"
                                                                        wire:model='configuracao.token_asaas'
                                                                        class="form-control @error('configuracao.token_asaas') invalid @enderror"
                                                                        placeholder="Token ASAAS">
                                                                    <label>Token ASAAS</label>
                                                                    @error('configuracao.token_asaas')
                                                                        <div class="text-invalid">{{ $message }}</div>
                                                                    @enderror
                                                                </div>
                                                            </div>
                                                        </div>


                                                    </div>
                                                    <h4 class="card-title mb-4">Manual</h4>
                                                    <hr>
                                                    <div class="row ">

                                                        <div class="col-12 col-md-4">
                                                            <div class="mb-3">
                                                                <div class="form-floating">
                                                                    <input type="text"
                                                                        wire:model='configuracao.beneficiario'
                                                                        class="form-control @error('configuracao.beneficiario') invalid @enderror"
                                                                        placeholder="Beneficiário">
                                                                    <label>Beneficiário</label>
                                                                    @error('configuracao.beneficiario')
                                                                        <div class="text-invalid">{{ $message }}</div>
                                                                    @enderror
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="col-12 col-md-4">
                                                            <div class="form-floating mb-3">
                                                                <select
                                                                    class="form-select @error('configuracao.tipo') invalid @enderror"
                                                                    wire:model="configuracao.tipo"
                                                                    aria-label="Floating label select example">
                                                                    <option value="">Selecione</option>
                                                                    <option value="E-mail">E-mail</option>
                                                                    <option value="Telefone">Telefone</option>
                                                                    <option value="Documento">Documento</option>
                                                                    <option value="Chave">Chave Aleatória</option>
                                                                </select>
                                                                <label>Tipo de Chave</label>
                                                                @error('configuracao.tipo')
                                                                    <div class="text-invalid">{{ $message }}
                                                                    </div>
                                                                @enderror
                                                            </div>

                                                        </div>


                                                        <div class="col-12 col-md-4">
                                                            <div class="mb-3">
                                                                <div class="form-floating">
                                                                    <input type="text"
                                                                        wire:model='configuracao.chave'
                                                                        class="form-control @error('configuracao.chave') invalid @enderror"
                                                                        placeholder="Chave">
                                                                    <label>Chave</label>
                                                                    @error('configuracao.chave')
                                                                        <div class="text-invalid">{{ $message }}</div>
                                                                    @enderror
                                                                </div>
                                                            </div>
                                                        </div>


                                                    </div>



                                                </div>

                                            </div>
                                        </div>


                                    </div>

                                </div>
                            </div>

                            <div class="row mt-3">
                                @include('livewire.configuracao.notificacao-global')
                            </div>

                            <div class='text-right'>

                                <button class="btn btn-primary waves-effect waves-light" type="submit"
                                    wire:target='update'>
                                    <span wire:target='update' wire:loading.attr='disabled'
                                        wire:loading.remove>Atualizar</span>
                                    <span wire:target='update' wire:loading.attr='disabled' wire:loading>
                                        Atualizando
                                        <div class="spinner-border spinner-border-sm text-secundary me-2"
                                            role="status">
                                        </div>
                                    </span>
                                </button>
                            </div>
                        </form>

                    </div>

                    <!-- FOOTER -->
                    @include('livewire.lib.footer')
                    <!-- END: FOOTER -->
            </div>

    </div>

    <div class="activity-sidebar-overlay"></div>


</div>
