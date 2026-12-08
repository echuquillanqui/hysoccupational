<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_change_their_password_from_the_profile(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->actingAs($user)->get(route('profile.show'))->assertOk()->assertSee('Mi perfil')->assertDontSee('Sello profesional');
        $this->put(route('profile.password.update'), [
            'current_password' => 'incorrecta', 'password' => 'Nueva-clave-2026', 'password_confirmation' => 'Nueva-clave-2026',
        ])->assertSessionHasErrors(['current_password'], null, 'password');
        $this->put(route('profile.password.update'), [
            'current_password' => 'password', 'password' => 'Nueva-clave-2026', 'password_confirmation' => 'Nueva-clave-2026',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Nueva-clave-2026', $user->fresh()->password));
    }

    public function test_only_medical_and_nursing_roles_can_manage_their_own_stamp(): void
    {
        Storage::fake('local');
        $doctor = User::factory()->create(['role_id' => Role::create(['name' => 'Médico', 'permissions' => []])->id]);
        $this->actingAs($doctor)->get(route('profile.show'))->assertOk()->assertSee('Sello profesional');
        $this->post(route('profile.stamp.store'), ['stamp' => UploadedFile::fake()->image('sello.png', 300, 150)])
            ->assertRedirect()->assertSessionHasNoErrors();
        Storage::disk('local')->assertExists($doctor->fresh()->medical_stamp_path);
        $this->get(route('profile.stamp.show'))->assertOk();

        $administrative = User::factory()->create(['role_id' => Role::create(['name' => 'Admisión', 'permissions' => []])->id]);
        $this->actingAs($administrative)->get(route('profile.show'))->assertOk()->assertDontSee('Sello profesional');
        $this->post(route('profile.stamp.store'), ['stamp' => UploadedFile::fake()->image('ajeno.png')])->assertForbidden();
        $this->get(route('profile.stamp.show'))->assertForbidden();
    }
}
