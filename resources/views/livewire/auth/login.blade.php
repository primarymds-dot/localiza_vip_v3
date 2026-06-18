<div>
    @section('style')
        <title>{{ $nomeSistema }}</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="{{ $nomeSistema }}">
        <meta name="keywords" content="{{ $nomeSistema }}">
        <meta name="generator" content="{{ $nomeSistema }}">
    @endsection

    <div class="container">
        <div class="row justify-content-md-center">
            <div class="col-md-12 col-lg-4">
                <div class="card login-box-container">
                    <div class="card-body">
                        <div class="authent-logo">
                            <x-marca.localiza-vip variant="login" />
                        </div>

                        <form wire:submit='submit'>
                            @if ($pendente2fa)
                                <div class="mb-3">
                                    <p class="text-muted">Informe o código do aplicativo autenticador.</p>
                                    <div class="form-floating">
                                        <input type="text" wire:model="codigo2fa" required maxlength="6"
                                            class="form-control" id="floating2fa" placeholder="000000"
                                            inputmode="numeric" autocomplete="one-time-code">
                                        <label for="floating2fa">Código 2FA</label>
                                        @error('codigo2fa')
                                            <div class="text-invalid">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="d-grid gap-2">
                                    <button class="btn btn-primary" type="submit" wire:target='submit'>
                                        <span wire:target='submit' wire:loading.remove>Verificar</span>
                                        <span wire:target='submit' wire:loading>Verificando...</span>
                                    </button>
                                    <button class="btn btn-outline-secondary" type="button" wire:click='cancelar2fa'>
                                        Voltar
                                    </button>
                                </div>
                            @else
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="email" wire:model="Email" required class="form-control"
                                        id="floatingInput" placeholder="Entre com e-mail">
                                    <label for="floatingInput">E-mail</label>
                                    @error('Email')
                                    <div class="text-invalid">{{ $message }}</div>
                                @enderror
                                </div>
                              
                            </div>
                            <div class="mb-3">
                                <div class="form-floating position-relative login-password-field"
                                    x-data="{ showPassword: false }">
                                    <input :type="showPassword ? 'text' : 'password'" wire:model="Senha" required
                                        class="form-control" id="floatingPassword" placeholder="Entre com a senha"
                                        autocomplete="current-password">
                                    <label for="floatingPassword">Senha</label>
                                    <button type="button" class="login-password-toggle"
                                        @click="showPassword = !showPassword"
                                        :aria-label="showPassword ? 'Ocultar senha' : 'Mostrar senha'"
                                        :aria-pressed="showPassword ? 'true' : 'false'">
                                        <i class="far" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"
                                            aria-hidden="true"></i>
                                    </button>
                                    @error('Senha')
                                    <div class="text-invalid">{{ $message }}</div>
                                @enderror
                                </div>

                            </div>
                            @if ($this->production)
                                <div class="mb-3 text-center" >
                                    <div class="form-floating">
                                        <x-turnstile 
                                        data-theme="dark"
                                        wire:model="cf_turnstile" />
                                    </div>
                                </div>
                            @endif
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="exampleCheck1"
                                    wire:model.live="lembrarMe">
                                <label class="form-check-label" for="exampleCheck1">Lembrar-me</label>
                            </div>

                            <div class="d-grid">

                                <button class="btn btn-primary " type="submit" wire:target='submit'>
                                    <span wire:target='submit' wire:loading.attr='disabled' wire:loading.remove>Logar <i
                                            class="fas fa-sign-in-alt ms-1"></i></span>
                                    <span wire:target='submit' wire:loading.attr='disabled' wire:loading> Logando <i
                                            class="bi bi-arrow-right"></i>
                                        <div class="spinner-border spinner-border-sm text-secundary me-2"
                                            role="status">
                                        </div>
                                    </span>
                                </button>

                            </div>
                            @endif
                        </form>
                        <div class="authent-reg">
                            <p>Esqueceu a senha ? <a href="!#" data-bs-toggle="modal"
                                    data-bs-target="#solicitarCodigoModal">Recuperar</a></p>
                        </div>
                        <div class="d-flex justify-content-center mb-1 mt-5">
                            <a type='button' data-bs-toggle="modal" data-bs-target="#termoModal" class="text-muted">
                                Termos de Usuário
                            </a> &nbsp;&nbsp;|&nbsp;&nbsp; <a type='button' data-bs-toggle="modal"
                                data-bs-target="#politicaModal" class="text-muted">
                                Politica de Privacidade
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>





    @include('livewire.auth.modal.termo')
    @include('livewire.auth.modal.politica')
    @include('livewire.auth.modal.solicitar-codigo')
    @include('livewire.auth.modal.recuperar')

    @push('scripts')
        <script>
            function fecharAbriModal() {

                $('#solicitarCodigoModal').modal('hide');
                $('#recuperarModal').modal('show');

            }

            function minimizarModal() {
                $('#recuperarModal').modal('hide');
            }
        </script>
    @endpush
</div>
