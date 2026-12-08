<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_critical_changes_capture_user_origin_and_before_after_values(): void
    {
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa auditada']);
        $site = $company->sites()->create(['name' => 'Sede principal']);
        $role = Role::create(['name' => 'Logística', 'permissions' => ['logistics.view', 'logistics.edit']]);
        $user = User::factory()->create(['role_id' => $role->id]);
        $user->sites()->attach($site);
        $medication = DB::table('medications')->insertGetId([
            'site_id' => $site->id, 'code' => 'MED-001', 'description' => 'Paracetamol 500 mg',
            'presentation' => 'Tableta', 'minimum_stock' => 10, 'stock' => 50, 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($user)->withHeader('User-Agent', 'Mozilla/5.0 Chrome/120.0.0.0')
            ->put(route('logistics.update', [$site, $medication]), [
                'description' => 'Paracetamol 1 g', 'presentation' => 'Tableta', 'minimum_stock' => 15,
            ])->assertRedirect()->assertSessionHasNoErrors();

        $log = AuditLog::sole();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($site->id, $log->site_id);
        $this->assertSame('Logística', $log->module);
        $this->assertSame('actualizar', $log->action);
        $this->assertSame('Paracetamol 500 mg', $log->old_values['description']);
        $this->assertSame('Paracetamol 1 g', $log->new_values['description']);
        $this->assertStringContainsString('Google Chrome', $log->browser);

        $admin = User::factory()->create(['is_system_admin' => true]);
        $this->actingAs($admin)->get(route('audit.index'))->assertOk()->assertSee('Logística')->assertSee($user->name)
            ->assertSee('Cambiar estado')->assertSee('Desde')->assertSee('Hasta')->assertDontSee('Fecha exacta')
            ->assertSee('data-catalog-picker', false)->assertSee('Todos los usuarios')->assertSee('Todos los módulos');
        $this->get(route('audit.index', ['from' => today('America/Lima')->toDateString()]))
            ->assertOk()->assertSee('name="to" value="'.today('America/Lima')->toDateString().'"', false);
        $this->getJson(route('audit.show', $log))->assertOk()->assertJsonPath('new_values.description', 'Paracetamol 1 g');
        $this->actingAs($user)->get(route('audit.index'))->assertForbidden();
    }

    public function test_passwords_are_never_stored_in_the_audit_log(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'password', 'password' => 'Nueva-clave-2026', 'password_confirmation' => 'Nueva-clave-2026',
        ])->assertRedirect();

        $payload = json_encode(AuditLog::sole()->new_values);
        $this->assertStringNotContainsString('password', $payload);
        $this->assertStringNotContainsString('Nueva-clave-2026', $payload);
    }
}
