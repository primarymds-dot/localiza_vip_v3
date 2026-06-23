<?php

namespace App\Livewire\Auth;

use App\Mail\SendCodigo;
use App\Mail\SendRecuperacaoSenha;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use App\Models\Configuracao;
use App\Models\User;
use App\Support\LimiteTentativasLogin;
use App\Support\MasterRoleAccess;
use App\Support\NotificacaoGlobalSessao;
use App\Support\ControleAcesso;
use App\Support\EventoSeguranca;
use App\Support\SenhaMaster;
use App\Support\SessaoMaster;
use App\Support\SessaoUnica;
use App\Support\TotpAutenticacao;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class Login extends Component
{
    use LivewireAlert;

    private const LEMBRAR_STORAGE_KEY = 'localiza_vip_lembrar';

    public $Email;
    public $Senha;
    public string $nomeSistema = '';
    public string $termos = '';
    public string $politicas = '';
    public $logo;
    public $codigo;
    public $cf_turnstile;
    public $production = true;
    public bool $pendente2fa = false;
    public string $codigo2fa = '';
    public bool $lembrarMe = false;

    public function hydrate(): void
    {
        $this->resetValidation();
    }

    public function mount()
    {
        MasterRoleAccess::ensure();

        $configuracao = Configuracao::current();
        $this->nomeSistema = $configuracao->nome;
        $this->termos = $configuracao->termos ?? '';
        $this->politicas = $configuracao->politicas ?? '';

        if (app()->environment('local')) {
            $this->production = false;
        }

        if (auth()->check()) {
            return redirect()->route('home');
        }

        if (session()->has('login_pendente_2fa')) {
            $this->pendente2fa = true;
            $this->lembrarMe = (bool) session('login_lembrar_me', false);
        }

        if ($mensagem = session()->pull('login_error')) {
            $this->alert('error', $mensagem, [
                'position' => 'center',
            ]);
        }

        $this->restaurarCredenciaisLembradas();
    }

    public function recuperar()
    {
        $email = strtolower(trim((string) $this->Email));

        if (LimiteTentativasLogin::excedido(LimiteTentativasLogin::TIPOS['recuperacao_confirmar'], null, $email)) {
            $this->alertarLimite(LimiteTentativasLogin::TIPOS['recuperacao_confirmar'], $email);

            return;
        }

        $this->validate([
            'Email' => 'required|email|max:250',
            'codigo' => 'required|max:250',
        ]);

        $user = User::where('codigo_recuperacao', $this->codigo)
            ->where('email', $email)
            ->first();

        if (! $user || $this->codigoRecuperacaoExpirado($user)) {
            LimiteTentativasLogin::registrarFalha(
                LimiteTentativasLogin::TIPOS['recuperacao_confirmar'],
                null,
                $email,
                $user?->id,
                ['motivo' => 'codigo_invalido_ou_expirado']
            );

            $this->alert('error', 'Código inválido ou expirado.', [
                'position' => 'center',
            ]);

            return;
        }

        $senha = SenhaMaster::usuarioEhMaster($user)
            ? SenhaMaster::gerar()
            : $this->generatePassword(12);

        if (SenhaMaster::usuarioEhMaster($user)) {
            $erros = SenhaMaster::validar($senha);

            if ($erros !== []) {
                $this->alert('error', 'Não foi possível gerar uma senha segura. Tente novamente.', [
                    'position' => 'center',
                ]);

                return;
            }
        }

        Mail::to($user->email)->send(new SendRecuperacaoSenha($user, $senha));

        $user->password = $senha;
        $user->codigo_recuperacao = null;
        $user->codigo_recuperacao_expira_em = null;
        $user->save();

        EventoSeguranca::registrar('recuperacao_senha', $user->id, $user->email, [
            'master' => SenhaMaster::usuarioEhMaster($user),
        ]);

        LimiteTentativasLogin::limpar(LimiteTentativasLogin::TIPOS['recuperacao_confirmar'], null, $email);

        $this->alert('success', 'Nova senha enviada para seu e-mail.', [
            'position' => 'center',
        ]);

        $this->js('minimizarModal()');
    }

    public function solicitarCodigoRecuperacao()
    {
        $email = strtolower(trim((string) $this->Email));

        if (LimiteTentativasLogin::excedido(LimiteTentativasLogin::TIPOS['recuperacao_solicitar'], null, $email)) {
            $this->alertarLimite(LimiteTentativasLogin::TIPOS['recuperacao_solicitar'], $email);

            return;
        }

        $this->validate([
            'Email' => 'required|email|max:250',
        ]);

        $user = User::where('email', $email)->first();

        if (! $user) {
            LimiteTentativasLogin::registrarFalha(
                LimiteTentativasLogin::TIPOS['recuperacao_solicitar'],
                null,
                $email,
                null,
                ['motivo' => 'email_nao_encontrado']
            );

            $this->alert('error', 'Se o e-mail existir, um código será enviado em instantes.', [
                'position' => 'center',
            ]);

            return;
        }

        $codigo = $this->generatePassword(8);
        $user->codigo_recuperacao = $codigo;
        $user->codigo_recuperacao_expira_em = now()->addMinutes(
            (int) config('security.recovery_code_ttl_minutes', 15)
        );
        $user->save();

        Mail::to($user->email)->send(new SendCodigo($user, $codigo));

        EventoSeguranca::registrar('recuperacao_codigo', $user->id, $user->email);

        LimiteTentativasLogin::limpar(LimiteTentativasLogin::TIPOS['recuperacao_solicitar'], null, $email);

        $this->alert('success', 'Código enviado para seu e-mail.', [
            'position' => 'center',
        ]);

        $this->js('fecharAbriModal()');
    }

    public function submit()
    {
        if ($this->pendente2fa) {
            return $this->verificar2fa();
        }

        $email = strtolower(trim((string) $this->Email));

        if (LimiteTentativasLogin::excedido(LimiteTentativasLogin::TIPOS['login'], null, $email)) {
            $this->alertarLimite(LimiteTentativasLogin::TIPOS['login'], $email);

            return;
        }

        if ($this->production) {
            $this->validate([
                'Email' => 'required|email|max:250',
                'Senha' => 'required|max:250',
                'cf_turnstile' => ['required', Rule::turnstile()],
            ]);
        } else {
            $this->validate([
                'Email' => 'required|email|max:250',
                'Senha' => 'required|max:250',
            ]);
        }

        $resultado = $this->authenticate();

        if ($resultado['erro'] !== null) {
            LimiteTentativasLogin::registrarFalha(
                LimiteTentativasLogin::TIPOS['login'],
                null,
                $email,
                $resultado['user_id'] ?? null,
                ['motivo' => $resultado['motivo'] ?? 'falha_login']
            );

            $this->alert('error', $resultado['erro'], [
                'position' => 'center',
            ]);

            return;
        }

        if ($resultado['pendente_2fa'] ?? false) {
            $this->pendente2fa = true;

            return;
        }

        $this->finalizarLogin($resultado['user'], (bool) ($resultado['via_attempt'] ?? false));

        return $this->redirectRoute('home');
    }

    public function verificar2fa()
    {
        $userId = session('login_pendente_2fa');
        $email = strtolower(trim((string) $this->Email));

        if (LimiteTentativasLogin::excedido(LimiteTentativasLogin::TIPOS['dois_fatores'], null, $email)) {
            $this->alertarLimite(LimiteTentativasLogin::TIPOS['dois_fatores'], $email);

            return;
        }

        $this->validate([
            'codigo2fa' => 'required|digits:6',
        ]);

        $user = User::find($userId);

        if (! $user || ! $user->two_factor_enabled || ! $user->two_factor_secret) {
            session()->forget(['login_pendente_2fa', 'login_lembrar_me']);
            $this->pendente2fa = false;
            $this->alert('error', 'Sessão de verificação expirada. Faça login novamente.', [
                'position' => 'center',
            ]);

            return;
        }

        if (! TotpAutenticacao::validar((string) $user->two_factor_secret, $this->codigo2fa)) {
            LimiteTentativasLogin::registrarFalha(
                LimiteTentativasLogin::TIPOS['dois_fatores'],
                null,
                $user->email,
                $user->id,
                ['motivo' => 'codigo_2fa_invalido']
            );

            $this->alert('error', 'Código de autenticação inválido.', [
                'position' => 'center',
            ]);

            return;
        }

        session()->forget('login_pendente_2fa');
        $this->pendente2fa = false;
        LimiteTentativasLogin::limpar(LimiteTentativasLogin::TIPOS['dois_fatores'], null, $user->email);
        LimiteTentativasLogin::limpar(LimiteTentativasLogin::TIPOS['login'], null, $user->email);

        $this->finalizarLogin($user);

        return $this->redirectRoute('home');
    }

    public function cancelar2fa(): void
    {
        session()->forget(['login_pendente_2fa', 'login_lembrar_me']);
        $this->pendente2fa = false;
        $this->codigo2fa = '';
    }

    /**
     * @return array{erro: ?string, user_id?: int, motivo?: string, pendente_2fa?: bool, user?: User, via_attempt?: bool}
     */
    private function authenticate(): array
    {
        $email = strtolower(trim((string) $this->Email));
        $password = (string) $this->Senha;
        $remember = $this->lembrarMe;

        if ($password === '') {
            return ['erro' => 'Senha não informada.', 'motivo' => 'senha_vazia'];
        }

        if ($email === MasterRoleAccess::emailPrincipal()) {
            MasterRoleAccess::ensure();
        }

        $usuarioExcluido = User::withTrashed()->where('email', $email)->first();

        if ($usuarioExcluido?->trashed()) {
            return [
                'erro' => 'Usuário excluído. Contate o administrador do sistema.',
                'user_id' => $usuarioExcluido->id,
                'motivo' => 'usuario_excluido',
            ];
        }

        $credentials = ['email' => $email, 'password' => $password];

        if (! Auth::validate($credentials)) {
            $user = User::where('email', $email)->first();

            return [
                'erro' => 'E-mail ou senha inválidos.',
                'user_id' => $user?->id,
                'motivo' => $user ? 'senha_invalida' : 'usuario_nao_encontrado',
            ];
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            return [
                'erro' => 'E-mail ou senha inválidos.',
                'motivo' => 'usuario_nao_encontrado',
            ];
        }

        $bloqueio = $this->validarRegrasAcesso($user);

        if ($bloqueio !== null) {
            return $bloqueio;
        }

        if (SenhaMaster::usuarioEhMaster($user) && $user->two_factor_enabled && $user->two_factor_secret) {
            session([
                'login_pendente_2fa' => $user->id,
                'login_lembrar_me' => $remember,
            ]);

            return [
                'erro' => null,
                'pendente_2fa' => true,
                'user' => $user,
            ];
        }

        if (! Auth::attempt($credentials, $remember)) {
            return [
                'erro' => 'E-mail ou senha inválidos.',
                'user_id' => $user->id,
                'motivo' => 'falha_attempt',
            ];
        }

        return [
            'erro' => null,
            'user' => Auth::user(),
            'via_attempt' => true,
        ];
    }

    /**
     * @return array{erro: string, user_id: int, motivo: string}|null
     */
    private function validarRegrasAcesso(User $user): ?array
    {
        $user->loadMissing('roles');
        $role = $user->roles->first()?->name;

        if (! $role) {
            return [
                'erro' => 'Usuário sem perfil de acesso configurado.',
                'user_id' => $user->id,
                'motivo' => 'sem_role',
            ];
        }

        $bloqueioAcesso = ControleAcesso::mensagemBloqueio($user);

        if ($bloqueioAcesso !== null) {
            return [
                'erro' => $bloqueioAcesso,
                'user_id' => $user->id,
                'motivo' => 'acesso_bloqueado',
            ];
        }

        if (! in_array($role, ['Vendedor', 'Master'], true) && $user->status === 'Desativado') {
            return [
                'erro' => 'Usuário desativado. Contate o administrador do sistema.',
                'user_id' => $user->id,
                'motivo' => 'usuario_desativado',
            ];
        }

        if ($role === 'API') {
            return [
                'erro' => 'Perfil API não possui acesso ao painel web.',
                'user_id' => $user->id,
                'motivo' => 'perfil_api',
            ];
        }

        return null;
    }

    private function finalizarLogin(User $user, bool $viaAttempt = false): void
    {
        NotificacaoGlobalSessao::limpar();

        $remember = $this->deveLembrarLogin();
        session()->forget('login_lembrar_me');

        if (! $viaAttempt || Auth::id() !== $user->id) {
            Auth::login($user->fresh(), $remember);
        }

        $user = Auth::user()->fresh() ?? $user->fresh();

        SessaoUnica::registrar($user);

        if (SenhaMaster::usuarioEhMaster($user)) {
            SessaoMaster::iniciar();
        }

        $user->forceFill([
            'tentativas_login_falhas' => 0,
            'ultimo_acesso_em' => now(),
            'ultimo_acesso_ip' => request()->ip(),
            'ultimo_acesso_dispositivo' => EventoSeguranca::resumirDispositivo(request()),
        ])->save();

        EventoSeguranca::registrar('login_sucesso', $user->id, $user->email);
        LimiteTentativasLogin::limpar(LimiteTentativasLogin::TIPOS['login'], null, $user->email);

        $this->persistirCredenciaisLembradas();
    }

    private function restaurarCredenciaisLembradas(): void
    {
        $this->js(<<<'JS'
            (() => {
                const key = 'localiza_vip_lembrar';

                try {
                    const saved = JSON.parse(localStorage.getItem(key) || 'null');

                    if (! saved?.lembrar) {
                        return;
                    }

                    $wire.set('Email', saved.email || '');
                    $wire.set('Senha', saved.senha || '');
                    $wire.set('lembrarMe', true);
                } catch (e) {}
            })()
        JS);
    }

    private function persistirCredenciaisLembradas(): void
    {
        $chave = self::LEMBRAR_STORAGE_KEY;

        if ($this->deveLembrarLogin()) {
            $payload = json_encode([
                'lembrar' => true,
                'email' => strtolower(trim((string) $this->Email)),
                'senha' => (string) $this->Senha,
            ], JSON_THROW_ON_ERROR);

            $this->js('localStorage.setItem(' . json_encode($chave) . ', ' . json_encode($payload) . ')');

            return;
        }

        $this->js('localStorage.removeItem(' . json_encode($chave) . ')');
    }

    private function deveLembrarLogin(): bool
    {
        return $this->lembrarMe || (bool) session('login_lembrar_me', false);
    }

    private function codigoRecuperacaoExpirado(User $user): bool
    {
        if (! $user->codigo_recuperacao_expira_em) {
            return false;
        }

        return Carbon::parse($user->codigo_recuperacao_expira_em)->isPast();
    }

    private function alertarLimite(string $tipo, ?string $email = null): void
    {
        $segundos = LimiteTentativasLogin::segundosRestantes($tipo, null, $email);
        $this->alert('error', "Muitas tentativas. Aguarde {$segundos} segundos.", [
            'position' => 'center',
        ]);
    }

    #[Layout('components.layouts.applogin')]
    public function render()
    {
        return view('livewire.auth.login');
    }

    public function generatePassword($qtyCaraceters = 6): string
    {
        $smallLetters = str_shuffle('abcdefghijklmnopqrstuvwxyz');
        $numbers = (((date('Ymd') / 12) * 24) + mt_rand(800, 9999));
        $numbers .= '1234567890';
        $characters = $smallLetters . $numbers;
        $password = substr(str_shuffle($characters), 0, $qtyCaraceters);

        return $password;
    }
}
