<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Cuenta externa',
            'username' => 'externo',
            'email' => 'externo@example.com',
            'password' => 'password-segura',
            'password_confirmation' => 'password-segura',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'externo@example.com']);
    }

    public function test_remember_me_issues_a_persistent_login_cookie_only_when_selected(): void
    {
        $user = User::factory()->create(['username' => 'recordarme', 'remember_token' => null]);
        $cookie = auth()->guard('web')->getRecallerName();
        $data = ['identity' => $user->username, 'password' => 'password'];

        $this->get(route('login'))->assertOk()->assertSee('name="remember"', false);
        $this->post(route('login'), $data)->assertRedirect('/home')->assertCookieMissing($cookie);
        $this->assertNull($user->refresh()->remember_token);
        $this->post(route('logout'))->assertRedirect('/');

        $this->post(route('login'), $data + ['remember' => '1'])
            ->assertRedirect('/home')->assertCookie($cookie);
        $this->assertNotNull($user->refresh()->remember_token);
    }

    public function test_disabling_account_blocks_new_and_existing_logins_until_enabled(): void
    {
        $admin = User::factory()->create(['is_system_admin' => true]);
        $user = User::factory()->create(['username' => 'cuenta-bloqueada', 'remember_token' => 'old-token']);
        $url = route('access.users.status', $user);
        $this->actingAs($admin)->patch($url, ['enabled' => '0'])->assertRedirect();
        $this->assertFalse($user->refresh()->is_enabled);
        $this->assertNull($user->remember_token);

        $this->actingAs($user)->get(route('home'))->assertRedirect(route('login'));
        $this->assertGuest();

        foreach ([$user->email, $user->username] as $identity) {
            $this->post(route('login'), ['identity' => $identity, 'password' => 'password'])->assertSessionHasErrors('identity');
            $this->assertGuest();
        }

        $this->actingAs($admin)->patch(route('access.users.status', $admin), ['enabled' => '0'])->assertForbidden();
        $this->patch($url, ['enabled' => '1'])->assertRedirect();
        $this->assertTrue($user->refresh()->is_enabled);
        $this->post(route('logout'))->assertRedirect('/');
        $this->post(route('login'), ['identity' => $user->username, 'password' => 'password'])->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_save_every_permission_in_the_matrix(): void
    {
        $admin = User::factory()->create(['is_system_admin' => true]);
        $this->actingAs($admin)->get(route('roles.index'))->assertOk()
            ->assertSee('Nuevo rol')->assertSee('Permisos asignados');
        $this->get(route('roles.create'))->assertOk()
            ->assertSee('Asignar todos los permisos')
            ->assertSee('Módulos del sistema')
            ->assertSee('Todo el módulo');

        $this->post(route('roles.store'), [
            'name' => 'Acceso completo',
            'permissions' => Role::permissionKeys(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(
            Role::permissionKeys(),
            Role::where('name', 'Acceso completo')->sole()->permissions,
        );
    }

    public function test_admin_can_create_assign_and_deactivate_a_user(): void
    {
        $admin = User::factory()->create(['is_system_admin' => true]);
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa de prueba']);
        $site = $company->sites()->create(['name' => 'Sede Lima']);
        $role = Role::create(['name' => 'Operador', 'permissions' => ['dashboard.view']]);
        $this->actingAs($admin)->get(route('access.users'))->assertOk()->assertSee('Nuevo usuario');
        $this->get(route('access.users'))->assertOk()->assertSee('Todas las sedes')
            ->assertSee('Seleccionar sede de trabajo')->assertDontSee('Sin asignar');
        $data = [
            'name' => 'Usuario de prueba', 'email' => 'operador@example.com', 'username' => 'operador',
            'password' => 'test-password', 'password_confirmation' => 'test-password',
            'role_id' => $role->id, 'sites' => [$site->id], 'permissions' => ['dashboard.export'],
        ];
        $response = $this->post(route('access.users.store'), $data);
        $user = User::where('username', 'operador')->sole();
        $response->assertRedirect(route('access.assignment', $user));
        $this->assertNull($user->role_id);
        $this->assertSame([], $user->permissions());
        $this->assertCount(0, $user->sites);
        $this->get(route('access.assignment', $user))->assertOk()->assertSee('Rol del usuario')->assertDontSee('Matriz de permisos');
        $this->patch(route('access.assign', $user), [
            'role_id' => $role->id, 'sites' => [$site->id], 'permissions' => ['dashboard.export'],
            'email' => 'ignorado@example.com',
        ])->assertRedirect(route('access.assignment', $user));
        $user = $user->fresh();
        $this->assertSame('operador@example.com', $user->email);
        $this->assertTrue($user->hasPermission('dashboard.view'));
        $this->assertFalse($user->hasPermission('dashboard.export'));
        $user->forceFill(['direct_permissions' => json_encode(['dashboard.export'])])->save();
        $this->assertFalse($user->fresh()->hasPermission('dashboard.export'));
        $role->update(['permissions' => ['dashboard.view', 'dashboard.export']]);
        $this->assertTrue($user->fresh()->hasPermission('dashboard.export'));
        $this->assertSame([$site->id], $user->sites()->get()->modelKeys());
        $this->get(route('access.users'))->assertOk()->assertSee('Sede Lima');
        $this->delete(route('configuration.sites.destroy', [$company, $site]))->assertSessionHasErrors('site');
        $this->delete(route('access.users.destroy', $user))->assertRedirect();
        $this->assertSoftDeleted($user);
        $this->assertDatabaseMissing('site_user', ['user_id' => $user->id]);
    }

    public function test_login_accepts_username_and_email(): void
    {
        $user = User::factory()->create(['username' => 'medico']);

        foreach (['MEDICO', $user->email] as $identity) {
            $this->post(route('login'), ['identity' => $identity, 'password' => 'password'])->assertRedirect('/home');
            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'))->assertRedirect('/');
        }
    }

    public function test_admin_can_create_edit_and_assign_a_role(): void
    {
        $admin = User::factory()->create(['is_system_admin' => true]);
        $account = User::factory()->create();
        $this->actingAs($admin)->get(route('roles.index'))->assertOk()->assertDontSee('Matriz de permisos');
        $this->get(route('roles.create'))->assertOk()->assertSee('Matriz de permisos');
        $this->post(route('roles.store'), ['name' => 'Reportes', 'permissions' => ['dashboard.view']])->assertRedirect();
        $role = Role::where('name', 'Reportes')->sole();
        $this->get(route('roles.edit', $role))->assertOk()->assertSee('Editar rol')->assertSee('Matriz de permisos');
        $this->put(route('roles.update', $role), [
            'name' => 'Reportes', 'permissions' => ['dashboard.view', 'dashboard.export'],
        ])->assertRedirect();
        $this->patch(route('access.assign', $account), ['username' => 'reportes', 'role_id' => $role->id])->assertRedirect();
        $this->assertTrue($account->fresh()->hasPermission('dashboard.export'));
        $this->actingAs($account->fresh())->get(route('roles.index'))->assertForbidden();
    }

    public function test_permission_editor_cannot_delegate_a_permission_they_do_not_hold(): void
    {
        $editor = User::factory()->create([
            'role_id' => Role::create(['name' => 'Editor', 'permissions' => ['roles.view', 'roles.edit']])->id,
        ]);
        $target = Role::create(['name' => 'Destino', 'permissions' => []]);
        $this->actingAs($editor)->put(route('roles.update', $target), [
            'name' => 'Destino', 'permissions' => ['users.assign'],
        ])->assertForbidden();
        $this->assertSame([], $target->fresh()->permissions);
    }
}
