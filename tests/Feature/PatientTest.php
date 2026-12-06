<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_registration_edit_search_and_deactivation(): void
    {
        $site = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa'])->sites()->create(['name' => 'Principal']);
        $admin = User::factory()->create(['is_system_admin' => true]);
        $this->actingAs($admin)->get(route('patients.create'))->assertOk()->assertSee('Antecedentes declarados');

        $data = $this->patientData($site->id);
        $this->post(route('patients.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $patient = Patient::sole();
        $this->assertSame($site->company_id, $patient->company_id);
        $this->assertSame($admin->id, $patient->created_by);
        $this->get(route('patients.show', $patient))->assertOk()->assertSee('Paciente Prueba')->assertSee('Alergia de prueba');
        $this->get(route('patients.edit', $patient))->assertOk()->assertSee('Editar paciente');
        $this->put(route('patients.update', $patient), array_replace($data, ['job_title' => 'Operador']))
            ->assertRedirect(route('patients.show', $patient));
        $this->assertSame('Operador', $patient->refresh()->job_title);
        $this->get(route('patients.index', ['q' => 'Prueba Paciente']))->assertOk()->assertSee('12345678');
        $this->patch(route('patients.status', $patient), ['active' => '0'])->assertRedirect();
        $this->assertFalse($patient->refresh()->active);
        $this->get(route('patients.index'))->assertOk()->assertDontSee('12345678');
        $this->get(route('patients.index', ['status' => 'inactive']))->assertOk()->assertSee('12345678');
    }

    public function test_documents_are_unique_per_company_and_sites_limit_access(): void
    {
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa']);
        $site = $company->sites()->create(['name' => 'Principal']);
        $other = $company->sites()->create(['name' => 'Otra sede']);
        $outside = Company::create(['ruc' => '20123456780', 'legal_name' => 'Otra empresa'])->sites()->create(['name' => 'Tercera sede']);
        $admin = User::factory()->create(['is_system_admin' => true]);
        $this->actingAs($admin)->post(route('work-site.select'), ['site_id' => $other->id])->assertRedirect(route('home'));
        $this->post(route('patients.store'), $this->patientData($other->id))->assertRedirect();
        $patient = Patient::sole();
        $this->post(route('work-site.select'), ['site_id' => $site->id])->assertRedirect(route('home'));
        $this->post(route('patients.store'), $this->patientData($site->id))->assertSessionHasErrors('document_number');
        $this->post(route('work-site.select'), ['site_id' => $outside->id])->assertRedirect(route('home'));
        $this->post(route('patients.store'), $this->patientData($outside->id))->assertRedirect()->assertSessionHasNoErrors();

        $role = Role::create(['name' => 'Admisión', 'permissions' => ['patients.view', 'patients.create']]);
        $user = User::factory()->create(['role_id' => $role->id]);
        $user->sites()->attach($site);
        $this->actingAs($user)->get(route('patients.index'))->assertOk()->assertDontSee('12345678');
        $this->get(route('patients.show', $patient))->assertNotFound();
        $this->post(route('patients.store'), $this->patientData($other->id))->assertSessionHasErrors('site_id');
    }

    private function patientData(int $site): array
    {
        return [
            'site_id' => $site, 'document_type' => 'dni', 'document_number' => '12345678',
            'first_names' => 'Paciente', 'last_names' => 'Prueba', 'birth_date' => '1990-01-01',
            'sex' => 'unspecified', 'patient_type' => 'contractor', 'contractor' => 'Contrata',
            'allergy_status' => 'reported', 'allergies' => 'Alergia de prueba',
        ];
    }
}
