<?php

namespace Tests\Feature;

use App\Models\Cie10Code;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Cie10ConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_lists_creates_searches_and_updates_cie10_codes(): void
    {
        $this->actingAs(User::factory()->create(['is_system_admin' => true]));

        $this->post(route('configuration.cie10.store'), ['code' => 'a00.0', 'description' => 'Cólera debido a Vibrio cholerae'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $code = Cie10Code::sole();
        $this->assertSame('A00.0', $code->code);

        $this->get(route('configuration.cie10.index', ['q' => 'Cólera']))
            ->assertOk()->assertSee('A00.0')->assertSee('Cólera debido a Vibrio cholerae')->assertSee('Editar');

        $this->put(route('configuration.cie10.update', $code), ['code' => 'A00.0', 'description' => 'Cólera confirmado'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cie10_codes', ['id' => $code->id, 'code' => 'A00.0', 'description' => 'Cólera confirmado']);
    }

    public function test_read_only_configuration_role_cannot_create_or_update_cie10_codes(): void
    {
        $code = Cie10Code::create(['code' => 'B00', 'description' => 'Infección viral']);
        $role = Role::create(['name' => 'Consulta', 'permissions' => ['configuration.view']]);
        $this->actingAs(User::factory()->create(['role_id' => $role->id]));

        $this->get(route('configuration.cie10.index'))->assertOk()->assertSee('B00')->assertDontSee('Nuevo código')->assertDontSee('Editar');
        $this->post(route('configuration.cie10.store'), ['code' => 'C00', 'description' => 'No permitido'])->assertForbidden();
        $this->put(route('configuration.cie10.update', $code), ['code' => 'B01', 'description' => 'No permitido'])->assertForbidden();
    }
}
