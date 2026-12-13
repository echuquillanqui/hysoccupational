<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SystemResetManager
{
    public function __construct(private readonly BackupManager $backups) {}

    public function reset(User $administrator, ?string $sessionId = null): void
    {
        $this->backups->create('database', 'manual');
        $this->backups->create('files', 'manual');

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $tables = $this->tables($driver);
        $preserved = ['migrations', 'users', 'backup_settings', 'sessions'];

        $this->foreignKeys($driver, false);
        try {
            foreach (array_diff($tables, $preserved) as $table) {
                DB::table($table)->delete();
                $this->resetSequence($driver, $table);
            }

            DB::table('users')->where('id', '!=', $administrator->id)->delete();
            DB::table('users')->where('id', $administrator->id)->update([
                'role_id' => null,
                'medical_stamp_path' => null,
                'is_system_admin' => true,
                'is_enabled' => true,
                'deleted_at' => null,
                'remember_token' => null,
                'updated_at' => now(),
            ]);
            if (in_array('sessions', $tables, true)) {
                DB::table('sessions')->when($sessionId, fn ($query) => $query->where('id', '!=', $sessionId))->delete();
            }
            DB::table('backup_settings')->updateOrInsert(['id' => 1], [
                'database_frequency' => 'disabled',
                'files_frequency' => 'disabled',
                'database_last_run_at' => null,
                'files_last_run_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } finally {
            $this->foreignKeys($driver, true);
        }

        foreach (['auxiliary-exams', 'medical-stamps'] as $directory) {
            File::deleteDirectory(storage_path("app/private/$directory"));
        }
    }

    private function tables(string $driver): array
    {
        if ($driver === 'mysql') {
            return array_map(fn ($row) => array_values((array) $row)[0], DB::select('SHOW TABLES'));
        }

        return DB::table('sqlite_master')->where('type', 'table')->whereNot('name', 'sqlite_sequence')->pluck('name')->all();
    }

    private function foreignKeys(string $driver, bool $enabled): void
    {
        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS='.($enabled ? '1' : '0'));
            return;
        }
        if (!$enabled && DB::connection()->transactionLevel() > 0) {
            DB::statement('PRAGMA defer_foreign_keys=ON');
            return;
        }
        if (DB::connection()->transactionLevel() === 0) {
            DB::statement('PRAGMA foreign_keys='.($enabled ? 'ON' : 'OFF'));
        }
    }

    private function resetSequence(string $driver, string $table): void
    {
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE `'.str_replace('`', '``', $table).'` AUTO_INCREMENT = 1');
        } else {
            DB::table('sqlite_sequence')->where('name', $table)->delete();
        }
    }
}
