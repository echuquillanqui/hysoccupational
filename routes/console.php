<?php

\Illuminate\Support\Facades\Artisan::command('access:admin {email} {--username=}', function () {
    $user = \App\Models\User::where('email', $this->argument('email'))->first();
    if (!$user) {
        $this->error('No existe una cuenta con ese correo.');
        return 1;
    }
    if (($username = $this->option('username')) !== null) {
        if (!preg_match('/^[a-z0-9._-]{1,40}$/', $username)
            || \App\Models\User::where('username', $username)->whereKeyNot($user->id)->exists()) {
            $this->error('El nombre de usuario es inválido o ya está en uso.');
            return 1;
        }
        $user->username = $username;
    }
    $user->is_system_admin = true;
    $user->save();
    $this->info('Administrador habilitado.');
    return 0;
})->purpose('Otorga administración del sistema a una cuenta existente');

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('backups:run', function (\App\Support\BackupManager $backups) {
    $settings = DB::table('backup_settings')->find(1);
    if (!$settings) return 0;
    foreach (['database', 'files'] as $type) {
        $frequency = $settings->{$type.'_frequency'};
        if (!$backups->due($settings->{$type.'_last_run_at'}, $frequency)) continue;
        $backups->create($type, $frequency);
        DB::table('backup_settings')->where('id', 1)->update([$type.'_last_run_at' => now(), 'updated_at' => now()]);
        $this->info("Respaldo de $type creado.");
    }
    return 0;
})->purpose('Genera los respaldos automáticos programados');

Schedule::command('backups:run')->dailyAt('02:00')->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
