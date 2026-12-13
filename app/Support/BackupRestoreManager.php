<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

class BackupRestoreManager
{
    public function __construct(private readonly BackupManager $backups) {}

    public function restore(string $type, UploadedFile $file, User $administrator): void
    {
        if (! in_array($type, ['database', 'files'], true)) {
            throw new RuntimeException('Tipo de respaldo no válido.');
        }

        $this->backups->create('database', 'manual');
        $this->backups->create('files', 'manual');

        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath()) !== true) {
            throw new RuntimeException('El archivo ZIP no se pudo abrir.');
        }
        try {
            $type === 'database'
                ? $this->restoreDatabase($zip, $administrator)
                : $this->restoreFiles($zip);
        } finally {
            $zip->close();
        }
    }

    private function restoreDatabase(ZipArchive $zip, User $administrator): void
    {
        if ($zip->numFiles !== 1) {
            throw new RuntimeException('El respaldo de base de datos debe contener un único archivo SQL.');
        }
        $name = $zip->getNameIndex(0);
        if (! $name || basename($name) !== $name || ! str_ends_with(strtolower($name), '.sql')) {
            throw new RuntimeException('El ZIP no corresponde a un respaldo de base de datos válido.');
        }
        $sql = $zip->getFromIndex(0);
        if ($sql === false || ! str_starts_with($sql, '-- HYS Occupational database backup')) {
            throw new RuntimeException('El SQL no fue generado por este sistema.');
        }
        $driver = DB::connection()->getDriverName();
        $backupDriver = str_contains($sql, 'SET FOREIGN_KEY_CHECKS=0') ? 'mysql' : 'sqlite';
        if ($driver !== $backupDriver) {
            throw new RuntimeException('El respaldo pertenece a un motor de base de datos diferente.');
        }

        $admin = $administrator->getAttributes();
        foreach ($this->statements($sql) as $statement) {
            DB::unprepared($statement);
        }
        DB::table('users')->updateOrInsert(['id' => $admin['id']], [
            'name' => $admin['name'], 'username' => $admin['username'], 'email' => $admin['email'],
            'password' => $admin['password'], 'is_system_admin' => true, 'is_enabled' => true,
            'deleted_at' => null, 'updated_at' => now(),
        ]);
    }

    private function statements(string $sql): \Generator
    {
        $statement = '';
        $quote = null;
        $length = strlen($sql);
        for ($index = 0; $index < $length; $index++) {
            $character = $sql[$index];
            $statement .= $character;
            if ($quote !== null) {
                if ($character === '\\' && $index + 1 < $length) {
                    $statement .= $sql[++$index];
                } elseif ($character === $quote) {
                    if ($index + 1 < $length && $sql[$index + 1] === $quote) {
                        $statement .= $sql[++$index];
                    } else {
                        $quote = null;
                    }
                }

                continue;
            }
            if (in_array($character, ["'", '"', '`'], true)) {
                $quote = $character;
            } elseif ($character === ';') {
                if (trim($statement) !== ';') {
                    yield $statement;
                }
                $statement = '';
            }
        }
        if (trim($statement) !== '') {
            yield $statement;
        }
    }

    private function restoreFiles(ZipArchive $zip): void
    {
        $entries = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($index));
            if ($name === '' || str_contains($name, '../') || str_starts_with($name, '/') || ! str_starts_with($name, 'auxiliary-exams/')) {
                throw new RuntimeException('El ZIP contiene una ruta no permitida.');
            }
            if (! str_ends_with($name, '/')) {
                $entries[] = [$index, $name];
            }
        }

        $root = storage_path('app/private/auxiliary-exams');
        File::deleteDirectory($root);
        File::ensureDirectoryExists($root, 0750, true);
        foreach ($entries as [$index, $name]) {
            $relative = substr($name, strlen('auxiliary-exams/'));
            $destination = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
            File::ensureDirectoryExists(dirname($destination), 0750, true);
            $source = $zip->getStream($name);
            $target = fopen($destination, 'wb');
            if (! $source || ! $target) {
                throw new RuntimeException('No se pudo restaurar uno de los archivos.');
            }
            stream_copy_to_stream($source, $target);
            fclose($source);
            fclose($target);
        }
    }
}
