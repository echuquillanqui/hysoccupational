<?php

namespace Tests\Feature;

use App\Models\ManagementReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ManagementReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_can_build_save_export_and_delete_a_diagnosis_report(): void
    {
        $admin = User::factory()->create(['is_system_admin' => true]);
        $company = DB::table('companies')->insertGetId(['ruc' => '20123456789', 'legal_name' => 'Empresa', 'created_at' => now(), 'updated_at' => now()]);
        $site = DB::table('sites')->insertGetId(['company_id' => $company, 'name' => 'Principal', 'created_at' => now(), 'updated_at' => now()]);
        $patient = DB::table('patients')->insertGetId(['company_id' => $company, 'site_id' => $site, 'created_by' => $admin->id,
            'document_type' => 'dni', 'document_number' => '12345678', 'first_names' => 'Paciente', 'last_names' => 'Prueba',
            'birth_date' => '1990-01-01', 'sex' => 'male', 'patient_type' => 'employee', 'created_at' => now(), 'updated_at' => now()]);
        $order = DB::table('attention_orders')->insertGetId(['site_id' => $site, 'patient_id' => $patient, 'created_by' => $admin->id,
            'affiliation' => 'kolpa', 'reason' => 'Consulta', 'attention_date' => today('America/Lima')->toDateString(), 'care_type' => 'consultation', 'created_at' => now(), 'updated_at' => now()]);
        $entry = DB::table('clinical_entries')->insertGetId(['attention_order_id' => $order, 'created_by' => $admin->id,
            'occurred_at' => now(), 'is_draft' => false, 'created_at' => now(), 'updated_at' => now()]);
        $code = DB::table('cie10_codes')->insertGetId(['code' => 'J00', 'description' => 'Rinofaringitis aguda']);
        DB::table('clinical_diagnoses')->insert(['clinical_entry_id' => $entry, 'cie10_code_id' => $code, 'treatment' => 'Control']);

        $definition = ['source' => 'diagnoses', 'dimension' => 'diagnosis', 'metric' => 'records', 'chart_type' => 'bar',
            'date_from' => today('America/Lima')->startOfYear()->toDateString(), 'date_to' => today('America/Lima')->toDateString(), 'care_type' => '', 'limit' => 10];
        $this->actingAs($admin)->get(route('management-reports.index'))->assertOk()->assertSee('Constructor de reportes')->assertSee('Fuente');
        $this->postJson(route('management-reports.preview'), $definition)->assertOk()
            ->assertJsonPath('rows.0.label', 'J00 · Rinofaringitis aguda')->assertJsonPath('rows.0.value', 1);
        $this->postJson(route('management-reports.preview'), array_replace($definition, [
            'source' => 'attentions', 'dimension' => 'month', 'metric' => 'patients', 'chart_type' => 'line',
        ]))->assertOk()->assertJsonPath('rows.0.value', 1);
        $this->postJson(route('management-reports.preview'), array_replace($definition, [
            'source' => 'medications', 'dimension' => 'medication', 'metric' => 'cost',
        ]))->assertOk()->assertJsonCount(0, 'rows');
        $this->post(route('management-reports.store'), ['name' => 'Diagnósticos frecuentes'] + $definition)->assertRedirect()->assertSessionHasNoErrors();
        $report = ManagementReport::sole();
        $this->get(route('management-reports.export', $report))->assertOk()->assertDownload('reporte-gerencial-'.$report->id.'.xlsx');
        $this->patch(route('management-reports.publish', $report))->assertRedirect();
        $this->assertNotNull($report->fresh()->published_at);
        $this->get(route('home'))->assertOk()->assertSee('Reportes personalizados')->assertSee('Diagnósticos frecuentes');
        $this->get(route('management-reports.pdf', $report))->assertOk()->assertDownload('reporte-gerencial-'.$report->id.'.pdf');
        $this->delete(route('management-reports.destroy', $report))->assertRedirect();
        $this->assertDatabaseCount('management_reports', 0);
    }

    public function test_user_without_report_permission_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get(route('management-reports.index'))->assertForbidden();
    }
}
