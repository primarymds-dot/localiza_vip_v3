<?php

namespace Tests\Feature;

use App\Models\BackupRegistro;
use App\Models\Configuracao;
use App\Models\Modulo;
use App\Models\Plano;
use App\Support\BackupService;
use App\Support\EnsureMasterUser;
use App\Support\RolesCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RolesCatalog::seed();
        EnsureMasterUser::run();
        Configuracao::current();

        Modulo::create([
            'nome' => 'Modulo Teste',
            'valor' => 1.50,
            'status' => 'Ativado',
            'qtd_diaria' => 10,
        ]);

        Plano::create([
            'nome' => 'Plano Teste',
            'periodo' => 30,
            'valor' => 99.90,
            'ordem' => '1',
        ]);
    }

    public function test_backup_php_export_creates_sql_file_and_history(): void
    {
        config(['backup.mysqldump_binary' => 'mysqldump_inexistente_123']);

        $result = BackupService::run(automatico: false, userId: 1);

        $registro = $result['registro'];

        $this->assertSame('concluido', $registro->status);
        $this->assertSame('php', $registro->metodo);
        $this->assertFileExists(BackupService::pathFor($registro->arquivo));
        $this->assertGreaterThan(0, $registro->tamanho);

        $conteudo = file_get_contents(BackupService::pathFor($registro->arquivo));
        $this->assertStringContainsString('INSERT INTO `users`', $conteudo);
        $this->assertStringContainsString('INSERT INTO `configuracoes`', $conteudo);
        $this->assertStringContainsString('INSERT INTO `modulos`', $conteudo);
        $this->assertStringContainsString('INSERT INTO `planos`', $conteudo);
    }

    public function test_backup_restore_roundtrip_preserves_users(): void
    {
        config(['backup.mysqldump_binary' => 'mysqldump_inexistente_123']);

        $email = 'backup-teste@example.com';
        DB::table('users')->insert([
            'nome' => 'Usuario Backup',
            'email' => $email,
            'login' => 'backup-teste',
            'password' => bcrypt('secret'),
            'status' => 'Ativado',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = BackupService::run();
        $arquivo = $result['registro']->arquivo;

        DB::table('users')->where('email', $email)->delete();
        $this->assertDatabaseMissing('users', ['email' => $email]);

        BackupService::restore($arquivo);

        $this->assertDatabaseHas('users', ['email' => $email]);
    }

    public function test_master_can_access_backup_section_in_configuracao(): void
    {
        $master = EnsureMasterUser::run();

        $this->actingAs($master)
            ->get(route('configuracao'))
            ->assertOk()
            ->assertSee('Backup do Sistema')
            ->assertSee('Gerar Backup');
    }

    public function test_backup_route_redirects_to_configuracao(): void
    {
        $master = EnsureMasterUser::run();

        $this->actingAs($master)
            ->get(route('backup'))
            ->assertRedirect('/configuracao#backup-sistema');
    }

    public function test_backup_registro_model_formats_size(): void
    {
        $registro = new BackupRegistro(['tamanho' => 2048]);

        $this->assertSame('2,00 KB', $registro->tamanhoFormatado());
    }

    public function test_prune_old_backups_removes_expired_records(): void
    {
        config(['backup.retention_days' => 7, 'backup.mysqldump_binary' => 'mysqldump_inexistente_123']);

        $result = BackupService::run(automatico: true);
        $registro = $result['registro'];
        $registro->update(['created_at' => now()->subDays(10)]);

        $removed = BackupService::pruneOldBackups();

        $this->assertSame(1, $removed);
        $this->assertDatabaseMissing('backup_registros', ['id' => $registro->id]);
        $this->assertFileDoesNotExist(BackupService::pathFor($registro->arquivo));
    }
}
