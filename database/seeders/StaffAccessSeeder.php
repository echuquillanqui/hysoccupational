<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StaffAccessSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach ([
                'Gerencia' => ['dashboard.view', 'dashboard.export'],
                'Logística' => array_values(Role::MATRIX['Logística']),
                'Médico' => [],
                'Enfermería' => [],
                'Técnico asistencial' => [],
                'Admisión' => [],
                'Seguridad y salud ocupacional' => [],
                'Recursos humanos' => [],
            ] as $name => $permissions) {
                Role::firstOrCreate(['name' => $name], ['permissions' => $permissions]);
            }

            $password = env('TOPICO_INITIAL_ADMIN_PASSWORD');
            if (!is_string($password) || $password === '') {
                return;
            }

            if (!app()->environment('local') || strlen($password) < 8) {
                throw new RuntimeException('La cuenta inicial requiere entorno local y una clave de al menos ocho caracteres.');
            }

            $email = '46589634@continental.edu.pe';
            $username = 'rchuquillanqui';
            $user = User::firstOrNew(['email' => $email]);

            if (User::where('username', $username)->where('email', '!=', $email)->exists()) {
                throw new RuntimeException('El nombre de usuario inicial pertenece a otra cuenta.');
            }

            $user->forceFill([
                'name' => 'RAUL EDUARDO CHUQUILLANQUI YUPANQUI',
                'username' => $username,
                'is_system_admin' => true,
            ]);

            if (!$user->exists || $user->isDirty('is_system_admin')) {
                $user->password = $password;
                $user->remember_token = null;
            }

            $user->save();
        });
    }
}
