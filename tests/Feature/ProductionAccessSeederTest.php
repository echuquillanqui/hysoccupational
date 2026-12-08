<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\ProductionAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionAccessSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_recreates_local_users_permissions_and_site_assignment(): void
    {
        $this->environment('TOPICO_PRODUCTION_ADMIN_PASSWORD', 'Admin-production-2026');
        $this->environment('TOPICO_PRODUCTION_DOCTOR1_PASSWORD', 'Doctor-production-2026');

        try {
            $this->seed(ProductionAccessSeeder::class);

            $admin = User::where('username', 'rchuquillanqui')->sole();
            $doctor = User::where('username', 'doctor1')->sole();

            $this->assertTrue($admin->is_system_admin);
            $this->assertTrue(Hash::check('Admin-production-2026', $admin->password));
            $this->assertSame('Admisión', $doctor->role->name);
            $this->assertSame([
                'support.request',
                'patients.view',
                'patients.create',
                'patients.edit',
                'patients.status',
                'attention-orders.view',
                'attention-orders.create',
                'attention-orders.edit',
                'attention-orders.cancel',
                'contractors.view',
                'contractors.create',
            ], Role::where('name', 'Admisión')->sole()->permissions);
            $this->assertSame(['TOPICO RELIQUIAS'], $doctor->sites()->pluck('name')->all());
            $this->assertTrue(Hash::check('Doctor-production-2026', $doctor->password));
        } finally {
            $this->environment('TOPICO_PRODUCTION_ADMIN_PASSWORD');
            $this->environment('TOPICO_PRODUCTION_DOCTOR1_PASSWORD');
        }
    }

    private function environment(string $key, ?string $value = null): void
    {
        if ($value === null) {
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);

            return;
        }

        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
        putenv("{$key}={$value}");
    }
}
