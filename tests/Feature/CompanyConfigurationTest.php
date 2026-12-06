<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_logo_can_be_uploaded_and_replaced(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_system_admin' => true]));
        $data = ['ruc' => '20123456789', 'legal_name' => 'Empresa de prueba'];
        $this->post(route('configuration.companies.store'), $data + ['logo' => UploadedFile::fake()->image('logo.png')])
            ->assertRedirect()->assertSessionHasNoErrors();

        $company = Company::where('ruc', $data['ruc'])->sole();
        $original = $company->logo_path;
        $disk->assertExists($original);
        $this->get(route('configuration.companies.logo', $company))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('configuration.index'))->assertOk()->assertSee(route('configuration.companies.logo', $company));

        $this->post(route('configuration.companies.update', $company), $data + ['_method' => 'PUT', 'logo' => UploadedFile::fake()->image('nuevo.jpg')])
            ->assertRedirect()->assertSessionHasNoErrors();
        $disk->assertMissing($original);
        $disk->assertExists($company->fresh()->logo_path);
    }

    public function test_admin_can_register_companies_and_their_sites(): void
    {
        $this->actingAs(User::factory()->create(['is_system_admin' => true]));
        $this->get(route('configuration.index'))->assertOk()->assertSee('Registrar empresa');

        $data = ['ruc' => '20123456789', 'legal_name' => 'Empresa de prueba'];
        $this->followingRedirects()->post(route('configuration.companies.store'), $data)
            ->assertOk()->assertSee('data-toast-success', false)->assertSee('Empresa registrada.');
        $company = Company::where('ruc', $data['ruc'])->sole();

        $url = route('configuration.sites.store', $company);
        $this->post($url, ['name' => 'Sede Lima'])->assertRedirect()->assertSessionHas('status', 'Sede registrada.');
        $this->post($url, ['name' => 'Sede Lima'])->assertSessionHasErrorsIn('site', ['name']);
        $this->assertDatabaseHas('sites', ['company_id' => $company->id, 'name' => 'Sede Lima']);
        $this->get(route('configuration.index', ['company' => $company->id]))
            ->assertOk()->assertSee('Sede Lima');

        $site = $company->sites()->sole();
        $this->put(route('configuration.sites.update', [$company, $site]), ['name' => 'Sede Sur'])
            ->assertRedirect()->assertSessionHas('status', 'Sede actualizada.');
        $this->assertDatabaseHas('sites', ['id' => $site->id, 'name' => 'Sede Sur']);
        $this->put(route('configuration.companies.update', $company), array_replace($data, ['legal_name' => 'Empresa actualizada']))->assertRedirect();
        $this->assertSame('Empresa actualizada', $company->fresh()->legal_name);
        $this->delete(route('configuration.companies.destroy', $company))->assertSessionHasErrors('company');
        $this->delete(route('configuration.sites.destroy', [$company, $site]))->assertRedirect();
        $this->delete(route('configuration.companies.destroy', $company))->assertRedirect();
        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    }

    public function test_read_only_role_cannot_register_companies(): void
    {
        $role = Role::create(['name' => 'Consulta', 'permissions' => ['configuration.view']]);
        $this->actingAs(User::factory()->create(['role_id' => $role->id]));
        $this->get(route('configuration.index'))->assertOk()->assertDontSee('Registrar empresa');
        $this->post(route('configuration.companies.store'))->assertForbidden();
    }
}
