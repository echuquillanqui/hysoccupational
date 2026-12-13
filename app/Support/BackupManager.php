<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

class BackupManager
{
    public const FREQUENCIES = ['disabled' => 'Desactivado', 'daily' => 'Diario', 'weekly' => 'Semanal', 'monthly' => 'Mensual'];

    public function create(string $type, string $frequency = 'manual'): string
    {
        abort_unless(in_array($type, ['database', 'files'], true), 404);
        $directory = storage_path("app/private/backups/$type/$frequency");
        File::ensureDirectoryExists($directory, 0750, true);
        $stamp = now('America/Lima')->format('Y-m-d_His');
        $path = "$directory/{$type}_{$stamp}.zip";

        $type === 'database' ? $this->database($path, $stamp) : $this->files($path);

        return $path;
    }

    public function due(?string $lastRun, string $frequency): bool
    {
        if ($frequency === 'disabled') {
            return false;
        }
        if (! $lastRun) {
            return true;
        }
        $last = Carbon::parse($lastRun, config('app.timezone'))->setTimezone('America/Lima');
        $now = now('America/Lima');

        return match ($frequency) {
            'daily' => ! $last->isSameDay($now),
            'weekly' => $last->diffInDays($now) >= 7,
            'monthly' => ! $last->isSameMonth($now),
            default => false,
        };
    }

    public function records(): array
    {
        $base = storage_path('app/private/backups');
        if (! is_dir($base)) {
            return [];
        }
        $records = [];
        foreach (File::allFiles($base) as $file) {
            if (strtolower($file->getExtension()) !== 'zip') {
                continue;
            }
            $relative = str_replace('\\', '/', $file->getRelativePathname());
            [$type, $frequency] = array_pad(explode('/', $relative, 3), 3, '');
            $records[] = (object) ['type' => $type, 'frequency' => $frequency, 'file' => $file->getFilename(),
                'size' => $file->getSize(), 'created_at' => Carbon::createFromTimestamp($file->getMTime(), 'America/Lima')];
        }
        usort($records, fn ($a, $b) => $b->created_at <=> $a->created_at);

        return $records;
    }

    public function path(string $type, string $frequency, string $file): string
    {
        abort_unless(in_array($type, ['database', 'files'], true) && preg_match('/^[a-z]+$/', $frequency)
            && preg_match('/^[A-Za-z0-9_.-]+\.zip$/', $file), 404);
        $base = realpath(storage_path('app/private/backups'));
        $path = realpath(storage_path("app/private/backups/$type/$frequency/$file"));
        abort_unless($base && $path && str_starts_with($path, $base.DIRECTORY_SEPARATOR), 404);

        return $path;
    }

    private function database(string $zipPath, string $stamp): void
    {
        $sqlPath = tempnam(sys_get_temp_dir(), 'hys-db-');
        $handle = fopen($sqlPath, 'wb');
        if (! $handle) {
            throw new RuntimeException('No se pudo preparar el respaldo de base de datos.');
        }
        try {
            $driver = DB::connection()->getDriverName();
            fwrite($handle, "-- HYS Occupational database backup\n-- {$stamp}\n");
            if ($driver === 'mysql') {
                fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");
            }
            foreach ($this->tables($driver) as $table) {
                $quoted = $this->identifier($table, $driver);
                $generated = $this->generatedColumns($table, $driver);
                if ($driver === 'mysql') {
                    $create = (array) DB::selectOne("SHOW CREATE TABLE $quoted");
                    $statement = array_values($create)[1] ?? null;
                } else {
                    $statement = DB::table('sqlite_master')->where('type', 'table')->where('name', $table)->value('sql');
                }
                if (! $statement) {
                    continue;
                }
                fwrite($handle, "DROP TABLE IF EXISTS $quoted;\n$statement;\n");
                DB::table($table)->orderByRaw('1')->chunk(500, function ($rows) use ($handle, $quoted, $driver, $generated) {
                    foreach ($rows as $row) {
                        $row = array_diff_key((array) $row, array_flip($generated));
                        $values = array_map(fn ($value) => $this->literal($value), array_values($row));
                        $columns = implode(', ', array_map(fn ($column) => $this->identifier($column, $driver), array_keys($row)));
                        fwrite($handle, "INSERT INTO $quoted ($columns) VALUES (".implode(', ', $values).");\n");
                    }
                });
                fwrite($handle, "\n");
            }
            if ($driver === 'mysql') {
                fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            }
            fclose($handle);
            $handle = null;
            $zip = $this->openZip($zipPath);
            $zip->addFile($sqlPath, 'database_'.$stamp.'.sql');
            $zip->close();
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
            @unlink($sqlPath);
        }
    }

    private function files(string $zipPath): void
    {
        $zip = $this->openZip($zipPath);
        $root = storage_path('app/private/auxiliary-exams');
        if (is_dir($root)) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                $zip->addFile($file->getPathname(), 'auxiliary-exams/'.$relative);
            }
        }
        $zip->close();
    }

    private function tables(string $driver): array
    {
        if ($driver === 'mysql') {
            return array_map(fn ($row) => array_values((array) $row)[0], DB::select('SHOW TABLES'));
        }

        return DB::table('sqlite_master')->where('type', 'table')->whereNot('name', 'sqlite_sequence')->orderBy('name')->pluck('name')->all();
    }

    private function identifier(string $value, string $driver): string
    {
        $quote = $driver === 'mysql' ? '`' : '"';

        return $quote.str_replace($quote, $quote.$quote, $value).$quote;
    }

    private function generatedColumns(string $table, string $driver): array
    {
        if ($driver === 'mysql') {
            $quoted = $this->identifier($table, $driver);

            return collect(DB::select("SHOW COLUMNS FROM $quoted"))
                ->filter(fn ($column) => str_contains(strtoupper((string) $column->Extra), 'GENERATED'))
                ->pluck('Field')->all();
        }

        return collect(DB::select('PRAGMA table_xinfo('.$this->identifier($table, $driver).')'))
            ->filter(fn ($column) => (int) $column->hidden > 1)->pluck('name')->all();
    }

    private function literal(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        return DB::connection()->getPdo()->quote((string) $value);
    }

    private function openZip(string $path): ZipArchive
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el archivo ZIP del respaldo.');
        }

        return $zip;
    }
}
