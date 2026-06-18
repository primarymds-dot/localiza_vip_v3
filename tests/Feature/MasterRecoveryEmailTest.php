<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\EnsureMasterUser;
use App\Support\MasterRoleAccess;
use App\Support\RolesCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MasterRecoveryEmailTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL_PRINCIPAL = 'modelismoaerohobby@gmail.com';

    protected function setUp(): void
    {
        parent::setUp();

        config(['master.email' => self::EMAIL_PRINCIPAL]);
    }

    public function test_email_principal_vem_da_configuracao(): void
    {
        $this->assertSame(self::EMAIL_PRINCIPAL, MasterRoleAccess::emailPrincipal());
        $this->assertSame(self::EMAIL_PRINCIPAL, EnsureMasterUser::recoveryEmail());
    }

    public function test_resolver_conta_principal_encontra_master_pelo_email_configurado(): void
    {
        RolesCatalog::seed();

        $master = User::create([
            'nome' => 'Master',
            'email' => self::EMAIL_PRINCIPAL,
            'login' => 'master',
            'password' => Hash::make('SenhaForteCom16+Caracteres!'),
            'status' => 'Ativado',
        ]);
        $master->syncRoles(['Master']);

        $resolvido = MasterRoleAccess::resolverContaPrincipal();

        $this->assertNotNull($resolvido);
        $this->assertSame(self::EMAIL_PRINCIPAL, $resolvido->email);
    }

    public function test_update_master_reconhece_email_configurado_como_conta_principal(): void
    {
        RolesCatalog::seed();

        $master = User::create([
            'nome' => 'Master',
            'email' => 'master@gmail.com',
            'login' => 'master',
            'password' => Hash::make('SenhaForteCom16+Caracteres!'),
            'status' => 'Ativado',
        ]);
        $master->syncRoles(['Master']);

        $this->artisan('app:update-master', [
            '--email' => self::EMAIL_PRINCIPAL,
            '--current-email' => 'master@gmail.com',
        ])->assertSuccessful();

        $master->refresh();

        $this->assertSame(self::EMAIL_PRINCIPAL, $master->email);
        $this->assertSame(self::EMAIL_PRINCIPAL, MasterRoleAccess::resolverContaPrincipal()?->email);
    }

    public function test_recuperacao_envia_codigo_para_email_do_usuario_master(): void
    {
        Mail::fake();
        RolesCatalog::seed();

        $master = User::create([
            'nome' => 'Master',
            'email' => self::EMAIL_PRINCIPAL,
            'login' => 'master',
            'password' => Hash::make('SenhaForteCom16+Caracteres!'),
            'status' => 'Ativado',
        ]);
        $master->syncRoles(['Master']);

        \Livewire\Livewire::test(\App\Livewire\Auth\Login::class)
            ->set('Email', self::EMAIL_PRINCIPAL)
            ->call('solicitarCodigoRecuperacao')
            ->assertHasNoErrors();

        Mail::assertSent(\App\Mail\SendCodigo::class, function ($mail) {
            return $mail->hasTo(self::EMAIL_PRINCIPAL);
        });
    }
}
