<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductionAccessSeeder extends Seeder
{
    public function run(): void
    {
        $passwords = [
            'rchuquillanqui' => env('TOPICO_PRODUCTION_ADMIN_PASSWORD'),
            'doctor1' => env('TOPICO_PRODUCTION_DOCTOR1_PASSWORD'),
        ];

        foreach ($passwords as $username => $password) {
            if (!is_string($password) || strlen($password) < 12) {
                throw new RuntimeException("Define una contraseña de al menos 12 caracteres para {$username}.");
            }
        }

        DB::transaction(function () use ($passwords) {
            $roles = collect([
                'Médico' => [],
                'Técnico asistencial' => [],
                'Admisión' => [
                    'patients.view',
                    'patients.create',
                    'patients.edit',
                    'attention-orders.view',
                    'attention-orders.create',
                    'attention-orders.edit',
                ],
                'Seguridad y salud ocupacional' => [],
                'Recursos humanos' => [],
                'Logística' => [
                    'logistics.view',
                    'logistics.create',
                    'logistics.edit',
                    'logistics.export',
                    'logistics.status',
                    'logistics.movement',
                    'logistics.request',
                ],
            ])->mapWithKeys(fn (array $permissions, string $name) => [
                $name => Role::updateOrCreate(['name' => $name], ['permissions' => $permissions]),
            ]);

            $company = Company::updateOrCreate(['ruc' => '20486863626'], [
                'legal_name' => 'HEALTH AND SAFETY OCCUPATIONAL SAC',
                'trade_name' => 'H&S OCCUPATIONAL SAC',
                'address' => 'Jr. Arequipa 655, El tambo, Huancayo, Junín',
                'email' => 'cotizaciones@hysoccupational.com',
                'phone' => '991528444',
            ]);

            Company::updateOrCreate(['ruc' => '20608165372'], [
                'legal_name' => 'HEMOSALUD SAC',
                'trade_name' => 'HEMOSALUD SAC',
                'address' => '.',
                'email' => 'hemosalud@gmail.com',
                'phone' => '.',
            ]);

            $reliquias = $company->sites()->updateOrCreate(['name' => 'TOPICO RELIQUIAS'], [
                'address' => '.',
                'phone' => '.',
            ]);

            $company->sites()->updateOrCreate(['name' => 'TOPICO RELIQUIAS 2'], [
                'address' => '.',
                'phone' => '.',
            ]);

            $admin = $this->user([
                'name' => 'RAUL EDUARDO CHUQUILLANQUI YUPANQUI',
                'username' => 'rchuquillanqui',
                'email' => '46589634@continental.edu.pe',
                'role_id' => null,
                'is_system_admin' => true,
                'is_enabled' => true,
            ], $passwords['rchuquillanqui']);
            $admin->sites()->sync([]);

            $doctor = $this->user([
                'name' => 'doctor 1',
                'username' => 'doctor1',
                'email' => 'doctor1@gmail.com',
                'role_id' => $roles['Admisión']->id,
                'is_system_admin' => false,
                'is_enabled' => true,
            ], $passwords['doctor1']);
            $doctor->sites()->sync([$reliquias->id]);
        });
    }

    private function user(array $attributes, string $initialPassword): User
    {
        $user = User::withTrashed()->firstOrNew(['email' => $attributes['email']]);

        if (User::withTrashed()
            ->where('username', $attributes['username'])
            ->where('email', '!=', $attributes['email'])
            ->exists()) {
            throw new RuntimeException("El usuario {$attributes['username']} ya pertenece a otra cuenta.");
        }

        $isNew = !$user->exists;
        $user->forceFill($attributes);
        $user->deleted_at = null;

        if ($isNew) {
            $user->password = $initialPassword;
            $user->remember_token = null;
        }

        $user->save();

        return $user;
    }
}
