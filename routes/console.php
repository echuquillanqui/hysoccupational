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

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
