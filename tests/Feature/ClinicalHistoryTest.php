<?php

namespace Tests\Feature;

use App\Models\ClinicalEntry;
use App\Models\Company;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use App\Support\AuxiliaryExamStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Tests\TestCase;
use RuntimeException;

class ClinicalHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_prepares_one_editable_clinical_history_and_authorizes_changes(): void
    {
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa']);
        $logo = 'company-logos/test.png';
        Storage::fake('local')->put($logo, file_get_contents(public_path('images/clinicas-hs.png')));
        $company->forceFill(['logo_path' => $logo])->save();
        $site = $company->sites()->create(['name' => 'Principal']);
        $admin = User::factory()->create(['is_system_admin' => true]);
        $this->actingAs($admin)->get(route('access.users'))->assertOk()->assertSee('Subir sello médico');
        $this->post(route('access.users.stamp.store', $admin), ['stamp' => UploadedFile::fake()->image('sello.png', 120, 60)])
            ->assertRedirect()->assertSessionHasNoErrors();
        $admin->refresh();
        $stampPath = $admin->medical_stamp_path;
        Storage::disk('local')->assertExists($stampPath);
        $this->get(route('access.users.stamp.show', $admin))->assertOk()->assertHeader('Content-Type', 'image/png');

        $patient = new Patient([
            'site_id' => $site->id, 'document_type' => 'dni', 'document_number' => '12345678',
            'first_names' => 'Paciente', 'last_names' => 'Prueba', 'birth_date' => '1990-01-01',
            'sex' => 'unspecified', 'medical_history' => 'Antecedente declarado',
        ]);
        $patient->forceFill(['company_id' => $company->id, 'created_by' => $admin->id])->save();
        $this->actingAs($admin)->post(route('attention-orders.store'), [
            'site_id' => $site->id, 'patient_id' => $patient->id, 'care_type' => 'consultation', 'affiliation' => 'kolpa',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $order = DB::table('attention_orders')->sole()->id;
        $entry = ClinicalEntry::sole();
        $this->assertTrue($entry->is_draft);
        $this->get(route('valuation.index', ['tab' => 'atenciones', 'status' => 'pendientes']))
            ->assertOk()->assertSee('OA-000001')->assertSee('Pendiente')->assertSee('S/ 0.00');
        $this->get(route('clinical-history.queue'))->assertOk()->assertSee('Atenciones pendientes')->assertSee('OA-000001')
            ->assertSee(route('clinical-history.edit', [$order, $entry]))->assertSee('Editar');
        $this->post(route('clinical-history.complete', $order))->assertSessionHasErrors('history');
        $this->get(route('clinical-history.edit', [$order, $entry]))->assertOk()->assertSee('Antecedente declarado')
            ->assertSee('col-lg-6 d-grid gap-3', false)->assertSee('Descanso médico')->assertSee('IMC (kg/m²)');
        $code = DB::table('cie10_codes')->insertGetId(['code' => 'A00.0', 'description' => 'Diagnóstico de catálogo']);
        $this->getJson(route('clinical-history.cie10', ['q' => 'A00']))->assertOk()->assertJsonPath('0.id', $code);

        $data = ['date' => today('America/Lima')->toDateString(), 'time' => '08:30', 'diagnosis' => 'Diagnóstico de prueba',
            'blood_pressure' => '120/80', 'weight' => '72', 'height' => '180', 'temperature' => '36.50', 'oxygen_saturation' => 97,
            'allergy_status' => 'denies', 'diagnoses_present' => '1',
            'diagnoses' => [['cie10_code_id' => $code, 'clinical_description' => 'Descripción clínica editable', 'treatment' => 'Tratamiento consignado']]];
        $this->put(route('clinical-history.update', [$order, $entry]), $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse($entry->refresh()->is_draft);
        $this->assertSame($stampPath, $entry->medical_stamp_path);
        $this->assertSame(1, ClinicalEntry::count());
        $this->assertSame('08:30', $entry->occurred_at->setTimezone('America/Lima')->format('H:i'));
        $this->assertDatabaseHas('clinical_diagnoses', ['clinical_entry_id' => $entry->id, 'cie10_code_id' => $code,
            'clinical_description' => 'Descripción clínica editable', 'treatment' => 'Tratamiento consignado']);
        $this->assertDatabaseHas('cie10_codes', ['id' => $code, 'description' => 'Diagnóstico de catálogo']);
        $this->get(route('clinical-history.show', [$order, $entry]))->assertOk()->assertSee('Diagnóstico de prueba')
            ->assertSee('120/80')->assertSee('22.22')->assertSee('A00.0')->assertSee('Descripción clínica editable')->assertSee('Tratamiento consignado')
            ->assertSee('Sello médico')->assertSee('data:image/png;base64,', false);
        $this->get(route('clinical-history.edit', [$order, $entry]))->assertOk()->assertSee('Editar evolución');
        $this->put(route('clinical-history.update', [$order, $entry]), array_replace($data, ['diagnosis' => 'Diagnóstico actualizado']))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clinical_entries', ['id' => $entry->id, 'diagnosis' => 'Diagnóstico actualizado', 'updated_by' => $admin->id]);
        $this->get(route('clinical-history.index', $order))->assertOk()->assertSee('08:30')->assertDontSee('Nueva evolución')
            ->assertSee('N.° DE HCL: 12345678')->assertSee('TIPO DE ATENCIÓN: CONSULTA');
        $this->get(route('clinical-history.queue'))->assertOk()->assertSee('En curso')
            ->assertSee('Vista previa')->assertSee('data-pdf-tabs', false)
            ->assertSee('modal-xl modal-dialog-centered', false)->assertDontSee('modal-fullscreen', false);
        $today = today('America/Lima')->toDateString();
        $this->get(route('clinical-history.queue', ['period' => 'date', 'date' => $today]))
            ->assertOk()->assertSee('OA-000001');
        $this->get(route('clinical-history.queue', ['period' => 'custom', 'from' => '2000-01-01', 'to' => '2000-01-02']))
            ->assertOk()->assertDontSee('OA-000001');
        $this->get(route('clinical-history.index', ['order' => $order, 'period' => 'date', 'date' => $today]))
            ->assertOk()->assertSee('08:30');
        $this->get(route('clinical-history.index', ['order' => $order, 'period' => 'date', 'date' => '2000-01-01']))
            ->assertOk()->assertSee('08:30')->assertDontSee('Fecha de evolución');
        $this->get(route('clinical-history.index', ['order' => $order, 'tab' => 'historial']))
            ->assertOk()->assertSee('Últimas 10 atenciones')->assertSee('Descargar PDF');
        $pdf = $this->get(route('clinical-history.pdf', $order))->assertOk()->assertDownload('historia-OA-000001.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertStringContainsString('/Subtype /Image', $pdf->getContent());
        $this->assertGreaterThanOrEqual(2, substr_count($pdf->getContent(), '/Subtype /Image'));
        $inline = $this->get(route('clinical-history.pdf', ['order' => $order, 'preview' => 1]))
            ->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringStartsWith('inline;', $inline->headers->get('Content-Disposition'));
        $leaveTab = route('clinical-history.index', ['order' => $order, 'tab' => 'descanso']);
        $leaveSave = route('clinical-history.medical-leave.save', $order);
        $this->get($leaveTab)->assertOk()->assertSee('Guardar descanso médico')->assertSee('Descripción clínica editable');
        $leaveData = [
            'starts_on' => '2026-12-01', 'ends_on' => '2026-11-30',
            'diagnosis' => trim(str_repeat('Diagnóstico consignado. ', 60)),
        ];
        $this->from($leaveTab)->put($leaveSave, $leaveData)->assertSessionHasErrors('ends_on');
        $leaveData['ends_on'] = '2026-12-03';
        $this->put($leaveSave, $leaveData)->assertRedirect($leaveTab)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medical_leaves', [
            'attention_order_id' => $order, 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-03',
            'user_id' => $admin->id, 'medical_stamp_path' => $stampPath,
        ]);
        $this->get($leaveTab)->assertOk()->assertSee('Vista previa')->assertSee('modal-xl modal-dialog-centered', false);
        $leavePdf = $this->get(route('clinical-history.medical-leave.pdf', $order))
            ->assertOk()->assertDownload('descanso-medico-DM-000001.pdf');
        $this->assertSame(1, preg_match_all('~/Type\s*/Page\b~', $leavePdf->getContent()));
        $this->assertGreaterThanOrEqual(2, substr_count($leavePdf->getContent(), '/Subtype /Image'));
        $preview = $this->get(route('clinical-history.medical-leave.pdf', ['order' => $order, 'preview' => 1]))->assertOk();
        $this->assertStringStartsWith('inline;', $preview->headers->get('Content-Disposition'));
        $dietTab = route('clinical-history.index', ['order' => $order, 'tab' => 'dieta']);
        $dietSave = route('clinical-history.diet.save', $order);
        $this->get($dietTab)->assertOk()->assertSee('Guardar solicitud')->assertSee('Descripción clínica editable');
        $dietData = [
            'starts_on' => '2026-12-01', 'ends_on' => '2026-11-30',
            'diagnosis' => 'Diagnóstico consignado', 'diet_type' => 'Hipograsa',
        ];
        $this->from($dietTab)->put($dietSave, $dietData)->assertSessionHasErrors('ends_on');
        $dietData['ends_on'] = '2026-12-03';
        $this->put($dietSave, $dietData)->assertRedirect($dietTab)->assertSessionHasNoErrors();
        $dietData['diet_type'] = 'Otra dieta';
        $this->put($dietSave, $dietData)->assertRedirect($dietTab)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('diet_requests', 1);
        $this->assertDatabaseHas('diet_requests', [
            'attention_order_id' => $order, 'diet_type' => 'Otra dieta', 'medical_stamp_path' => $stampPath,
        ]);
        $this->get($dietTab)->assertOk()->assertSee('Vista previa')->assertSee('modal-xl modal-dialog-centered', false);
        $dietPdf = $this->get(route('clinical-history.diet.pdf', $order))
            ->assertOk()->assertDownload('solicitud-dieta-SD-000001.pdf');
        $this->assertSame(1, preg_match_all('~/Type\s*/Page\b~', $dietPdf->getContent()));
        $this->assertGreaterThanOrEqual(2, substr_count($dietPdf->getContent(), '/Subtype /Image'));
        $dietPreview = $this->get(route('clinical-history.diet.pdf', ['order' => $order, 'preview' => 1]))->assertOk();
        $this->assertStringStartsWith('inline;', $dietPreview->headers->get('Content-Disposition'));
        $this->put($dietSave, ['starts_on' => '2026-12-01', 'ends_on' => '2026-12-03'])
            ->assertRedirect($dietTab)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('diet_requests', [
            'attention_order_id' => $order, 'diagnosis' => null, 'diet_type' => null,
        ]);
        $this->get(route('clinical-history.diet.pdf', $order))->assertOk();
        $referralTab = route('clinical-history.index', ['order' => $order, 'tab' => 'referencia']);
        $referralSave = route('clinical-history.referral.save', $order);
        $this->get($referralTab)->assertOk()->assertSee('Nueva hoja de referencia')
            ->assertSee('A00.0 · Descripción clínica editable')->assertSee('120/80');
        $referralData = [
            'referred_on' => today('America/Lima')->toDateString(), 'destination' => 'Hospital de referencia',
            'specialty' => 'Medicina interna', 'anamnesis' => 'Paciente con cuadro clínico persistente.',
            'medical_background' => 'Antecedente consignado.', 'blood_pressure' => '120/80',
            'heart_rate' => 79, 'respiratory_rate' => 18, 'temperature' => '36.5', 'oxygen_saturation' => '97.50',
            'physical_exam' => 'Paciente hemodinámicamente estable.', 'diagnoses' => 'A00.0 · Diagnóstico de prueba',
            'treatment' => 'Tratamiento inicial.', 'requested_service' => 'Evaluación por especialista.',
            'receiving_doctor' => 'Médico receptor',
        ];
        $this->put($referralSave, array_replace($referralData, ['diagnoses' => '']))->assertSessionHasErrors('diagnoses');
        $this->put($referralSave, $referralData)->assertRedirect($referralTab)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clinical_referrals', [
            'attention_order_id' => $order, 'destination' => 'Hospital de referencia',
            'requested_service' => 'Evaluación por especialista.', 'oxygen_saturation' => 97.50, 'medical_stamp_path' => $stampPath,
        ]);
        $this->get($referralTab)->assertOk()->assertSee('Vista previa')->assertSee('Hoja de referencia REF-000001')
            ->assertSee('data-bs-target="#clinical-pdf-preview"', false);
        $referralPdf = $this->get(route('clinical-history.referral.pdf', $order))
            ->assertOk()->assertDownload('referencia-REF-000001.pdf');
        $this->assertStringStartsWith('%PDF-', $referralPdf->getContent());
        $this->assertSame(1, preg_match_all('~/Type\s*/Page\b~', $referralPdf->getContent()));
        $referralPreview = $this->get(route('clinical-history.referral.pdf', ['order' => $order, 'preview' => 1]))->assertOk();
        $this->assertStringStartsWith('inline;', $referralPreview->headers->get('Content-Disposition'));

        $tab = route('clinical-history.index', ['order' => $order, 'tab' => 'receta']);
        $store = route('clinical-history.prescriptions.store', $order);
        $medication = DB::table('medications')->insertGetId([
            'site_id' => $site->id, 'code' => 'MED-01', 'description' => 'Medicamento de prueba',
            'presentation' => 'Tableta', 'minimum_stock' => 2, 'stock' => 5, 'unit_cost' => '2.75',
        ]);
        $secondMedication = DB::table('medications')->insertGetId([
            'site_id' => $site->id, 'code' => 'MED-02', 'description' => 'Segundo medicamento',
            'presentation' => 'Tableta', 'minimum_stock' => 2, 'stock' => 4,
        ]);
        $recipeInput = ['submission_id' => (string) Str::uuid(), 'diagnosis' => 'Diagnóstico consignado',
            'instructions' => 'Indicaciones de prueba', 'items' => [
                ['medication_id' => $medication, 'quantity' => 6, 'posology' => 'Posología de prueba'],
                ['medication_id' => $secondMedication, 'quantity' => 2, 'posology' => 'Posología de prueba'],
            ]];
        $this->get($tab)->assertOk()->assertSee('Enviar receta a Farmacia')
            ->assertSee('Escribe al menos 2 caracteres')->assertDontSee('Medicamento de prueba');
        $this->getJson(route('clinical-history.medications', ['q' => 'MED-01']))
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $medication)
            ->assertJsonPath('0.stock', 5);
        $this->getJson(route('clinical-history.medications', ['q' => 'Segundo']))
            ->assertOk()->assertJsonPath('0.id', $secondMedication);
        $this->getJson(route('clinical-history.medications', ['q' => 'M']))
            ->assertUnprocessable();
        $this->from($tab)->post($store, $recipeInput)->assertRedirect($tab)->assertSessionHasErrors('items.0.quantity');
        $this->assertDatabaseHas('medications', ['id' => $medication, 'stock' => 5]);
        $this->assertDatabaseCount('prescriptions', 0);
        $this->assertDatabaseCount('medication_movements', 0);
        $recipeInput['items'][0]['quantity'] = 3;
        $this->post($store, $recipeInput)->assertRedirect($tab)->assertSessionHasNoErrors();
        $this->post($store, $recipeInput)->assertRedirect($tab)->assertSessionHasNoErrors();
        $recipe = DB::table('prescriptions')->sole();
        $this->get($tab)->assertOk()->assertSee('Vista previa')->assertSee('PENDIENTE');
        $this->assertDatabaseHas('medications', ['id' => $medication, 'stock' => 5]);
        $this->assertDatabaseCount('medication_movements', 0);
        $pharmacist = User::factory()->create(['role_id' => Role::create([
            'name' => 'Farmacéutico', 'permissions' => ['pharmacy.view', 'pharmacy.dispense'],
        ])->id]);
        $pharmacist->sites()->attach($site);
        $queue = route('pharmacy.index');
        $dispense = route('pharmacy.dispense', $recipe->id);
        $doctor = User::factory()->create(['role_id' => Role::create([
            'name' => 'Medicina', 'permissions' => ['clinical-history.view', 'clinical-history.edit'],
        ])->id]);
        $doctor->sites()->attach($site);
        $this->actingAs($doctor)->get($tab)->assertOk()->assertDontSee('Confirmar entrega');
        $this->post($dispense, ['delivered' => 1])->assertForbidden();
        $this->actingAs($pharmacist)->get($queue)->assertOk()->assertSee('RM-000001')->assertSee('Confirmar entrega');
        $this->from($queue)->post($dispense)->assertSessionHasErrors('delivered');
        DB::table('medications')->where('id', $medication)->update(['stock' => 2]);
        $this->post($dispense, ['delivered' => 1])->assertSessionHasErrors('delivered');
        $this->assertDatabaseCount('medication_movements', 0);
        DB::table('medications')->where('id', $medication)->update(['stock' => 5]);
        $item = DB::table('prescription_items')->where('medication_id', $medication)->sole();
        $secondItem = DB::table('prescription_items')->where('medication_id', $secondMedication)->sole();
        $this->get($queue)->assertOk()->assertSee('Estás entregando menos de lo recetado')
            ->assertSee('Estás entregando más de lo recetado')->assertSee('Motivo de diferencia');
        $this->post($dispense, [
            'delivered' => 1,
            'totals' => [$item->id => 4, $secondItem->id => 0],
            'partial_reasons' => [$secondItem->id => 'Pendiente de verificación'],
        ])->assertSessionHasErrors('partial_reasons.'.$item->id);
        $this->assertDatabaseCount('medication_movements', 0);
        $partial = ['delivered' => 1, 'totals' => [$item->id => 1, $secondItem->id => 0]];
        $partial['partial_reasons'][$item->id] = 'Paciente solicita recoger el saldo después';
        $this->post($dispense, $partial)->assertSessionHasErrors('partial_reasons.'.$secondItem->id);
        $this->assertDatabaseCount('medication_movements', 0);
        $partial['partial_reasons'][$secondItem->id] = 'Pendiente de verificación';
        $this->post($dispense, $partial)->assertRedirect($queue)->assertSessionHasNoErrors();
        $this->post($dispense, $partial)->assertRedirect($queue)->assertSessionHasNoErrors();
        $this->get($queue)->assertOk()->assertSee('PARCIAL')->assertSee('Última confirmación')->assertSee('Por entregar')
            ->assertSee('Medicamentos recetados')->assertSee('Ver detalle')->assertSee('pharmacy-detail-'.$recipe->id)
            ->assertSee('Stock actual')->assertSee('Stock antes')->assertSee('Stock tras la entrega')
            ->assertSee($partial['partial_reasons'][$item->id])->assertSee($partial['partial_reasons'][$secondItem->id]);
        $this->assertDatabaseHas('medications', ['id' => $medication, 'stock' => 4]);
        $this->assertDatabaseCount('medication_movements', 1);
        $this->assertDatabaseHas('medication_movements', ['prescription_id' => $recipe->id,
            'stock_after' => 4, 'partial_reason' => $partial['partial_reasons'][$item->id]]);
        $this->assertDatabaseHas('prescription_items', ['id' => $secondItem->id,
            'partial_reason' => $partial['partial_reasons'][$secondItem->id]]);
        $this->post($dispense, ['delivered' => 1])->assertRedirect($queue)->assertSessionHas('prescription_stock_alert');
        $this->post($dispense, ['delivered' => 1])->assertRedirect($queue)->assertSessionHasNoErrors();
        $this->get($queue)->assertOk()->assertDontSee('RM-000001');
        $this->get(route('pharmacy.index', ['status' => 'dispensed']))->assertOk()
            ->assertSee('RM-000001')->assertSee('ENTREGADO')->assertSee('Confirmado');
        $this->assertDatabaseHas('prescriptions', ['id' => $recipe->id, 'dispensed_by' => $pharmacist->id]);
        $this->actingAs($admin);
        DB::table('medications')->where('id', $medication)->update(['unit_cost' => '9.00']);
        $this->get(route('valuation.index', ['tab' => 'medicamentos', 'period' => 'date', 'date' => today('America/Lima')->toDateString()]))
            ->assertOk()->assertSee('RM-000001')->assertSee('S/ 8.25')->assertSee('Sin costo')->assertDontSee('S/ 9.00');
        $this->assertDatabaseHas('medications', ['id' => $medication, 'stock' => 2]);
        $this->assertDatabaseCount('medication_movements', 3);
        $this->assertDatabaseHas('medication_movements', [
            'medication_id' => $medication, 'user_id' => $pharmacist->id, 'prescription_id' => $recipe->id,
            'type' => 'salida', 'quantity' => 2, 'stock_after' => 2,
        ]);
        $recipePdf = $this->get(route('clinical-history.prescriptions.pdf', [$order, $recipe->id]));
        $recipePdf->assertOk()->assertDownload('receta-RM-000001.pdf');
        $this->assertStringStartsWith('%PDF-', $recipePdf->getContent());
        $this->assertSame(1, preg_match_all('~/Type\s*/Page\b~', $recipePdf->getContent()));
        DB::table('prescriptions')->where('id', $recipe->id)->update([
            'instructions' => str_repeat("Indicación de prueba adicional.\n", 45),
        ]);
        $longRecipe = $this->get(route('clinical-history.prescriptions.pdf', [$order, $recipe->id]))->assertOk();
        $this->assertSame(1, preg_match_all('~/Type\s*/Page\b~', $longRecipe->getContent()));
        $this->assertGreaterThanOrEqual(2, substr_count($recipePdf->getContent(), '/Subtype /Image'));
        $this->post(route('attention-orders.cancellation.request', $order), [
            'reason' => 'Intento de anulación de una orden que ya tiene receta.',
        ])->assertSessionHasErrors('authorization');

        $viewer = User::factory()->create(['role_id' => Role::create([
            'name' => 'Consulta clínica', 'permissions' => ['clinical-history.view'],
        ])->id]);
        $viewer->sites()->attach($site);
        $this->actingAs($viewer)->post(route('access.users.stamp.store', $admin), ['stamp' => UploadedFile::fake()->image('otro.png')])->assertForbidden();
        $this->actingAs($viewer)->get(route('clinical-history.index', $order))->assertOk()->assertDontSee('Nueva evolución');
        $this->put(route('clinical-history.update', [$order, $entry]), $data)->assertForbidden();
        $this->delete(route('clinical-history.destroy', [$order, $entry]))->assertForbidden();
        $this->actingAs($admin)->delete(route('clinical-history.destroy', [$order, $entry]))->assertRedirect();
        $this->assertSoftDeleted('clinical_entries', ['id' => $entry->id, 'deleted_by' => $admin->id]);
        $this->get(route('clinical-history.show', [$order, $entry]))->assertNotFound();
        $this->assertSame(1, ClinicalEntry::count());
        $replacement = ClinicalEntry::sole();
        $this->assertTrue($replacement->is_draft);
        $this->put(route('clinical-history.update', [$order, $replacement]), $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('clinical-history.index', ['order' => $order, 'tab' => 'auxiliares']))
            ->assertOk()->assertSee('Laboratorio y radiología')->assertSee('Agregar otro archivo');
        $this->post(route('clinical-history.auxiliary-exams.store', $order), [
            'category' => 'laboratory', 'exam_date' => today('America/Lima')->toDateString(), 'title' => 'Hemograma completo',
            'files' => [UploadedFile::fake()->image('resultado.png'), UploadedFile::fake()->create('informe.pdf', 20, 'application/pdf')],
        ])->assertRedirect(route('clinical-history.index', ['order' => $order, 'tab' => 'auxiliares']))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('auxiliary_exam_files', 2);
        $auxiliary = DB::table('auxiliary_exam_files')->where('mime_type', 'image/png')->first();
        $this->assertStringContainsString('auxiliary-exams/12345678-prueba-paciente/', $auxiliary->storage_path);
        $this->assertStringContainsString('/Laboratorio/', $auxiliary->storage_path);
        Storage::disk('local')->assertExists($auxiliary->storage_path);
        $this->get(route('clinical-history.auxiliary-exams.preview', [$order, $auxiliary->id]))
            ->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('Content-Disposition', 'inline; filename="resultado.png"');
        $this->get(route('clinical-history.auxiliary-exams.preview', [$order, $auxiliary->id, 'download' => 1]))
            ->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="resultado.png"');
        $this->get(route('clinical-history.index', ['order' => $order, 'tab' => 'auxiliares']))
            ->assertOk()->assertSee('data-bs-target="#clinical-pdf-preview"', false)->assertSee('modal-xl modal-dialog-centered', false);
        $this->get(route('clinical-history.auxiliary-search', ['q' => 'Hemograma']))
            ->assertOk()->assertSee('Prueba, Paciente')->assertSee('resultado.png')->assertSee('fa-eye', false)
            ->assertSee('data-pdf-preview', false)->assertSee('Vista previa');
        $drive = \Mockery::mock(AuxiliaryExamStorage::class);
        $drive->shouldReceive('isGoogleDrive')->once()->andReturnTrue();
        $drive->shouldReceive('testConnection')->once()->andThrow(new RuntimeException('403 storageQuotaExceeded'));
        $drive->shouldNotReceive('store');
        $this->app->instance(AuxiliaryExamStorage::class, $drive);
        $this->from(route('clinical-history.index', ['order' => $order, 'tab' => 'auxiliares']))
            ->post(route('clinical-history.auxiliary-exams.store', $order), [
                'category' => 'radiology', 'exam_date' => today('America/Lima')->toDateString(), 'title' => 'Radiografía',
                'files' => [UploadedFile::fake()->image('radiografia.jpg')],
            ])->assertRedirect()->assertSessionHasErrors('files');
        $this->assertDatabaseCount('auxiliary_exam_files', 2);
        $this->post(route('clinical-history.complete', $order))->assertRedirect(route('clinical-history.queue'));
        $this->get(route('clinical-history.queue', ['status' => 'completed']))->assertOk()
            ->assertSee(route('clinical-history.documents', $order))->assertSee('data-pdf-tabs', false);
        $this->getJson(route('clinical-history.documents', $order))->assertOk()
            ->assertJsonCount(5, 'documents')
            ->assertJsonPath('documents.0.label', 'Historia clínica')
            ->assertJsonPath('documents.1.label', 'Receta RM-000001')
            ->assertJsonPath('documents.2.label', 'Descanso médico')
            ->assertJsonPath('documents.3.label', 'Dieta')
            ->assertJsonPath('documents.4.label', 'Referencia');
        $this->get(route('valuation.index', [
            'tab' => 'atenciones', 'status' => 'finalizadas', 'period' => 'date', 'date' => today('America/Lima')->toDateString(),
        ]))->assertOk()->assertSee('OA-000001')->assertSee('S/ 8.25')->assertSee('1 movimientos sin costo');
        $contractor = DB::table('contractors')->insertGetId([
            'company_id' => $company->id, 'name' => 'Contrata de prueba', 'normalized_name' => 'contrata de prueba',
        ]);
        $area = DB::table('work_areas')->insertGetId([
            'company_id' => $company->id, 'name' => 'Superficie', 'normalized_name' => 'superficie',
        ]);
        $position = DB::table('job_positions')->insertGetId([
            'company_id' => $company->id, 'name' => 'Operador', 'normalized_name' => 'operador',
        ]);
        DB::table('attention_orders')->where('id', $order)->update([
            'affiliation' => 'contractor', 'contractor_id' => $contractor, 'work_area_id' => $area, 'job_position_id' => $position,
        ]);
        foreach ([
            ['medicamentos', ['q' => 'MED-01'], 3],
            ['atenciones', ['status' => 'finalizadas', 'q' => '12345678'], 2],
        ] as [$reportTab, $filters, $detailRows]) {
            $parameters = ['tab' => $reportTab, 'period' => 'date', 'date' => today('America/Lima')->toDateString()] + $filters;
            $this->get(route('valuation.index', $parameters))->assertOk()->assertSee('Exportar Excel')->assertSee('Exportar PDF');
            $pdf = $this->get(route('valuation.index', $parameters + ['format' => 'pdf']))
                ->assertOk()->assertDownload("valorizacion-$reportTab.pdf");
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
            $xlsx = $this->get(route('valuation.index', $parameters + ['format' => 'xlsx']))
                ->assertOk()->assertDownload("valorizacion-$reportTab.xlsx");
            $file = tempnam(sys_get_temp_dir(), 'valuation-test-');
            try {
                file_put_contents($file, $xlsx->streamedContent());
                $report = (new Xlsx)->load($file);
                $this->assertSame($reportTab === 'medicamentos' ? ['Contrata de prueba', 'GLOBAL'] : ['Detalle', 'Totales'], $report->getSheetNames());
                $this->assertSame($reportTab === 'medicamentos' ? 6 : $detailRows, $report->getSheet(0)->getHighestDataRow());
                $totals = $report->getSheet(1);
                if ($reportTab === 'medicamentos') {
                    $this->assertSame(['Contrata de prueba', 3, 8.25, 0],
                        $report->getSheetByName('GLOBAL')->rangeToArray('A2:D2', null, false, false)[0]);
                } else {
                    $detail = $report->getSheet(0);
                    $this->assertSame(['Orden', 'Nombres', 'Apellidos', 'DNI / documento', 'Vínculo laboral', 'Subcontrata', 'Área', 'Cargo', 'Fecha', 'Estado'],
                        $detail->rangeToArray('A1:J1')[0]);
                    $this->assertSame(['Paciente', 'Prueba', '12345678', 'CONTRATA', 'Contrata de prueba', 'Superficie', 'Operador'],
                        $detail->rangeToArray('B2:H2')[0]);
                    $this->assertSame(['Total de atenciones', 1],
                        $totals->rangeToArray('A'.$totals->getHighestDataRow().':B'.$totals->getHighestDataRow(), null, false, false)[0]);
                }
                $report->disconnectWorksheets();
            } finally {
                unlink($file);
            }
        }
        $this->get(route('valuation.index', ['tab' => 'atenciones', 'status' => 'pendientes']))
            ->assertOk()->assertDontSee('OA-000001');
        $this->get(route('clinical-history.queue'))->assertOk()->assertDontSee('OA-000001');
        $this->get(route('clinical-history.queue', ['status' => 'completed']))->assertOk()->assertSee('OA-000001')->assertSee('Finalizada');
        $this->put(route('clinical-history.update', [$order, $replacement]), $data)->assertConflict();
        $this->post(route('access.users.stamp.store', $admin), ['stamp' => UploadedFile::fake()->image('nuevo.png', 100, 80)])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotSame($stampPath, $admin->fresh()->medical_stamp_path);
        Storage::disk('local')->assertExists($stampPath);
        $this->assertSame($stampPath, $replacement->fresh()->medical_stamp_path);
        $this->assertSame($stampPath, $replacement->fresh()->stampPath());

        $replacement->refresh()->forceFill(['medical_stamp_path' => null])->save();
        $this->get(route('clinical-history.show', [$order, $replacement]))
            ->assertOk()->assertSee('data:image/png;base64,', false);
        $legacyPdf = $this->get(route('clinical-history.pdf', $order))->assertOk();
        $this->assertGreaterThanOrEqual(2, substr_count($legacyPdf->getContent(), '/Subtype /Image'));
        $this->assertNull($replacement->fresh()->medical_stamp_path);

        $outside = $company->sites()->create(['name' => 'Otra sede']);
        $this->post(route('work-site.select'), ['site_id' => $outside->id])->assertRedirect();
        $this->get(route('clinical-history.index', $order))->assertNotFound();
        $this->get(route('clinical-history.pdf', $order))->assertNotFound();
    }
}
