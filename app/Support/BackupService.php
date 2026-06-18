<?php

namespace App\Support;

use App\Models\BackupRegistro;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\Process\Process;

class BackupService
{
    public static function directory(): string
    {
        $path = (string) config('backup.path', storage_path('backups'));

        if (! is_dir($path)) {
            File::makeDirectory($path, 0755, true);
        }

        return $path;
    }

    public static function pathFor(string $filename): string
    {
        $filename = basename($filename);

        if (! str_ends_with(strtolower($filename), '.sql')) {
            throw new RuntimeException('Arquivo de backup invalido.');
        }

        return static::directory().DIRECTORY_SEPARATOR.$filename;
    }

    /**
     * @return array{registro: BackupRegistro, resumo: array<string, mixed>}
     */
    public static function run(bool $automatico = false, ?int $userId = null): array
    {
        $filename = 'localiza_vip_'.now()->format('Y-m-d_His').'.sql';
        $filepath = static::pathFor($filename);

        $registro = BackupRegistro::create([
            'arquivo' => $filename,
            'tamanho' => 0,
            'tipo' => $automatico ? 'automatico' : 'manual',
            'status' => 'processando',
            'user_id' => $userId,
        ]);

        try {
            $metodo = static::dumpDatabase($filepath);
            $resumo = static::buildResumo($metodo);

            $registro->update([
                'tamanho' => filesize($filepath) ?: 0,
                'status' => 'concluido',
                'metodo' => $metodo,
                'resumo' => $resumo,
            ]);

            static::pruneOldBackups();

            return [
                'registro' => $registro->fresh(),
                'resumo' => $resumo,
            ];
        } catch (\Throwable $e) {
            if (file_exists($filepath)) {
                @unlink($filepath);
            }

            $registro->update([
                'status' => 'falhou',
                'mensagem_erro' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public static function restore(string $filename): void
    {
        $filepath = static::pathFor($filename);

        if (! file_exists($filepath)) {
            throw new RuntimeException('Arquivo de backup nao encontrado.');
        }

        if (! static::restoreWithMysqlCli($filepath)) {
            static::restoreWithPhp($filepath);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public static function delete(string $filename): void
    {
        $filepath = static::pathFor($filename);

        if (file_exists($filepath)) {
            unlink($filepath);
        }

        BackupRegistro::where('arquivo', basename($filename))->delete();
    }

    public static function pruneOldBackups(): int
    {
        $days = (int) config('backup.retention_days', 30);

        if ($days <= 0) {
            return 0;
        }

        $limit = now()->subDays($days);
        $removed = 0;

        BackupRegistro::where('created_at', '<', $limit)->each(function (BackupRegistro $registro) use (&$removed) {
            static::delete($registro->arquivo);
            $removed++;
        });

        return $removed;
    }

    protected static function dumpDatabase(string $filepath): string
    {
        if (static::dumpWithMysqldump($filepath)) {
            return 'mysqldump';
        }

        static::dumpWithPhp($filepath);

        return 'php';
    }

    protected static function dumpWithMysqldump(string $filepath): bool
    {
        if (config('database.default') !== 'mysql') {
            return false;
        }

        $binary = static::resolveBinary((string) config('backup.mysqldump_binary', 'mysqldump'));

        if ($binary === null) {
            return false;
        }

        $connection = config('database.connections.mysql');
        $database = $connection['database'] ?? null;

        if (! $database) {
            return false;
        }

        $command = [
            $binary,
            '--host='.($connection['host'] ?? '127.0.0.1'),
            '--port='.($connection['port'] ?? '3306'),
            '--user='.($connection['username'] ?? 'root'),
            '--password='.($connection['password'] ?? ''),
            '--single-transaction',
            '--routines',
            '--triggers',
            '--result-file='.$filepath,
            $database,
        ];

        $process = new Process($command);
        $process->setTimeout(3600);
        $process->run();

        return $process->isSuccessful() && file_exists($filepath) && filesize($filepath) > 0;
    }

    protected static function dumpWithPhp(string $filepath): void
    {
        $handle = fopen($filepath, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Nao foi possivel criar o arquivo de backup.');
        }

        try {
            fwrite($handle, "-- Localiza VIP backup\n");
            fwrite($handle, '-- Gerado em: '.now()->toDateTimeString()."\n");
            fwrite($handle, "SET NAMES utf8mb4;\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            foreach (config('backup.tables', []) as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                static::exportTableToHandle($table, $handle);
            }

            fwrite($handle, "\nSET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }

        if (! file_exists($filepath) || filesize($filepath) === 0) {
            throw new RuntimeException('Backup PHP gerou arquivo vazio.');
        }
    }

    protected static function exportTableToHandle(string $table, $handle): void
    {
        $create = DB::selectOne('SHOW CREATE TABLE `'.$table.'`');
        $createSql = $create->{'Create Table'} ?? null;

        if (! $createSql) {
            return;
        }

        fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
        fwrite($handle, $createSql.";\n\n");

        $columns = Schema::getColumnListing($table);
        $columnList = implode('`, `', $columns);

        DB::table($table)->orderBy($columns[0])->chunk(200, function ($rows) use ($handle, $table, $columnList) {
            foreach ($rows as $row) {
                $values = collect((array) $row)->map(function ($value) {
                    if ($value === null) {
                        return 'NULL';
                    }

                    if (is_bool($value)) {
                        return $value ? '1' : '0';
                    }

                    if (is_int($value) || is_float($value)) {
                        return (string) $value;
                    }

                    return "'".str_replace(["\\", "'"], ["\\\\", "\\'"], (string) $value)."'";
                })->implode(', ');

                fwrite($handle, "INSERT INTO `{$table}` (`{$columnList}`) VALUES ({$values});\n");
            }
        });

        fwrite($handle, "\n");
    }

    protected static function restoreWithMysqlCli(string $filepath): bool
    {
        if (config('database.default') !== 'mysql') {
            return false;
        }

        $binary = static::resolveBinary((string) config('backup.mysql_binary', 'mysql'));

        if ($binary === null) {
            return false;
        }

        $connection = config('database.connections.mysql');
        $database = $connection['database'] ?? null;

        if (! $database) {
            return false;
        }

        $command = [
            $binary,
            '--host='.($connection['host'] ?? '127.0.0.1'),
            '--port='.($connection['port'] ?? '3306'),
            '--user='.($connection['username'] ?? 'root'),
            '--password='.($connection['password'] ?? ''),
            $database,
        ];

        $process = new Process($command);
        $process->setInput(file_get_contents($filepath) ?: '');
        $process->setTimeout(3600);
        $process->run();

        return $process->isSuccessful();
    }

    protected static function restoreWithPhp(string $filepath): void
    {
        $sql = file_get_contents($filepath);

        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('Arquivo SQL vazio ou ilegivel.');
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        foreach (static::splitSqlStatements($sql) as $statement) {
            $statement = trim($statement);

            if ($statement === '' || str_starts_with($statement, '--')) {
                continue;
            }

            DB::unprepared($statement);
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    /**
     * @return array<int, string>
     */
    protected static function splitSqlStatements(string $sql): array
    {
        $sql = preg_replace('/^--.*$/m', '', $sql) ?? $sql;

        return preg_split('/;\s*[\r\n]+/', $sql) ?: [];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function buildResumo(string $metodo): array
    {
        $tables = [
            'configuracoes' => 'configuracoes',
            'modulos' => 'modulos',
            'planos' => 'planos',
            'usuarios' => 'users',
        ];

        $counts = [];

        foreach ($tables as $label => $table) {
            $counts[$label] = Schema::hasTable($table) ? DB::table($table)->count() : 0;
        }

        return [
            'metodo' => $metodo,
            'banco' => config('database.connections.mysql.database'),
            'registros' => $counts,
            'escopo' => $metodo === 'mysqldump'
                ? 'banco_mysql_completo'
                : 'configuracoes_modulos_planos_usuarios_permissoes',
        ];
    }

    protected static function resolveBinary(string $binary): ?string
    {
        if ($binary !== '' && file_exists($binary)) {
            return $binary;
        }

        $finder = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? 'where' : 'which';
        $process = new Process([$finder, $binary]);
        $process->run();

        if (! $process->isSuccessful()) {
            return null;
        }

        $path = trim($process->getOutput());

        return $path !== '' ? strtok($path, PHP_EOL) : null;
    }
}
