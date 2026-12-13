<?php

namespace Tests\Feature;

use App\Models\ActionAuthorization;
use App\Models\ActionAuthorizationMessage;
use App\Models\Company;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AttentionOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_administrator_can_open_authorizations_without_a_configured_site(): void
    {
        $admin = User::factory()->create(['is_system_admin' => true]);

        $this->actingAs($admin)->get(route('authorizations.index'))->assertOk()
            ->assertSee('Sin sede configurada')->assertSee('No existe una sede disponible');
        $this->getJson(route('authorizations.conversations'))->assertOk()->assertExactJson(['conversations' => []]);
    }

    public function test_authorization_history_tolerates_a_missing_message_author(): void
    {
        $message = new ActionAuthorizationMessage(['message' => 'Mensaje histórico']);
        $message->id = 1;
        $message->created_at = now();
        $message->setRelation('author', null);
        $authorization = new ActionAuthorization([
            'type' => ActionAuthorization::ORDER_CANCEL, 'attention_order_id' => 1,
        ]);
        $authorization->id = 1;
        $authorization->setRelation('messages', collect([$message]));

        $this->view('authorizations.chat-history-modal', compact('authorization'))
            ->assertSee('Usuario no disponible')->assertSee('Mensaje histórico');
    }

    public function test_patient_is_preselected_and_orders_reuse_labor_catalogs(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 23:59', 'America/Lima'));
        $site = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa'])->sites()->create(['name' => 'Principal']);
        $admin = User::factory()->create(['is_system_admin' => true]);
        $this->actingAs($admin);
        $entry = route('attention-orders.create');
        $this->get($entry)->assertOk()->assertSee('data-bs-target="#orderPatientNew"', false)->assertSee('Guardar y seleccionar')
            ->assertDontSee('name="allergy_status"', false)->assertDontSee('name="work_area"', false);
        $this->from($entry)->post(route('patients.store'), ['patient_modal' => '1', 'for_order' => '1', 'site_id' => $site->id])
            ->assertRedirect($entry)->assertSessionHasErrorsIn('orderPatientNew', ['document_number']);
        $this->get($entry)->assertOk()->assertSee('data-show-modal', false);
        $this->get(route('patients.create', ['for_order' => 1]))->assertOk()->assertSee('name="for_order"', false);
        $response = $this->post(route('patients.store'), [
            'site_id' => $site->id, 'for_order' => '1', 'patient_modal' => '1', 'document_type' => 'dni', 'document_number' => '12345678',
            'first_names' => 'Paciente', 'last_names' => 'Prueba', 'birth_date' => '1990-01-01',
            'sex' => 'unspecified', 'patient_type' => 'employee', 'allergy_status' => 'unknown',
            'work_area' => 'Superficie', 'job_title' => 'Operador de mina',
        ])->assertSessionHasNoErrors();
        $patient = Patient::sole();
        $this->assertNull($patient->patient_type);
        $this->assertNull($patient->allergy_status);
        $this->assertNull($patient->work_area);
        $this->assertNull($patient->job_title);
        $next = route('attention-orders.create', ['patient' => $patient->id]);
        $response->assertRedirect($next);
        $this->postJson(route('attention-orders.catalog.store'), ['site_id' => $site->id, 'kind' => 'area', 'name' => 'Superficie'])
            ->assertOk()->assertJsonPath('name', 'Superficie');
        $this->postJson(route('attention-orders.catalog.store'), ['site_id' => $site->id, 'kind' => 'position', 'name' => 'Operador de mina'])
            ->assertOk()->assertJsonPath('name', 'Operador de mina');
        $this->get($next)->assertOk()->assertSee('Paciente Prueba')->assertSee('name="patient_id" value="'.$patient->id.'"', false)
            ->assertSee('Agregar contrata')->assertSee('id="order-contractor" name="contractor" data-catalog-picker', false)
            ->assertSee('Agregar área de trabajo')->assertSee('value="Superficie"', false)
            ->assertSee('Agregar puesto de trabajo')->assertSee('value="Operador de mina"', false)
            ->assertSee('data-bs-target="#orderPatientEdit"', false);

        $this->getJson(route('attention-orders.search', ['q' => '1234']))
            ->assertOk()->assertJsonPath('0.id', $patient->id);
        $this->get(route('contractors.index'))->assertOk()->assertSee('Nueva contrata');
        $this->post(route('contractors.store'), ['site_id' => $site->id, 'name' => 'Mi Contrata'])
            ->assertRedirect(route('contractors.index', ['q' => 'Mi Contrata']));
        $this->postJson(route('attention-orders.catalog.store'), ['site_id' => $site->id, 'kind' => 'contractor', 'name' => 'mi contrata'])
            ->assertOk()->assertJsonPath('name', 'Mi Contrata');
        $this->get(route('contractors.index'))->assertOk()->assertSee('Mi Contrata');
        $this->get($next)->assertOk()->assertSee('value="Mi Contrata"', false);
        $data = ['site_id' => $site->id, 'patient_id' => $patient->id, 'care_type' => 'emergency', 'affiliation' => 'contractor', 'job_title' => 'Operador de mina', 'work_area' => 'Superficie'];
        $this->post(route('attention-orders.store'), $data)->assertSessionHasErrors('contractor');
        $this->post(route('attention-orders.store'), $data + ['contractor' => 'Mi Contrata'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('attention-orders.store'), array_replace($data, ['affiliation' => 'kolpa']))
            ->assertSessionHasErrors(['patient_id' => 'Este paciente ya tiene registrada la orden OA-000001 para el 01/12/2026.']);
        $this->assertDatabaseCount('attention_orders', 1);
        $this->assertDatabaseHas('attention_orders', ['patient_id' => $patient->id, 'attention_date' => '2026-12-01']);
        $this->travel(2)->minutes();
        $this->post(route('attention-orders.store'), array_replace($data, ['contractor' => 'mi   contrata', 'job_title' => 'OPERADOR DE MINA', 'work_area' => 'superficie']))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attention_orders', ['patient_id' => $patient->id, 'attention_date' => '2026-12-02']);
        $this->travel(1)->days();
        $this->post(route('attention-orders.store'), array_replace($data, ['affiliation' => 'kolpa']))
            ->assertRedirect()->assertSessionHasNoErrors();
        $contractor = DB::table('contractors')->sole();
        $position = DB::table('job_positions')->sole();
        $area = DB::table('work_areas')->sole();
        $this->assertDatabaseHas('attention_orders', ['patient_id' => $patient->id, 'affiliation' => 'contractor', 'contractor_id' => $contractor->id, 'job_position_id' => $position->id]);
        $this->assertDatabaseHas('attention_orders', ['patient_id' => $patient->id, 'affiliation' => 'kolpa', 'contractor_id' => null]);
        $this->assertDatabaseHas('attention_orders', ['patient_id' => $patient->id, 'work_area_id' => $area->id]);
        $this->get($next)->assertOk()->assertSee('Mi Contrata')->assertSee('Operador de mina');
        $this->get(route('patients.create'))->assertOk()->assertSee('Operador de mina')->assertSee('Superficie');
        $this->get(route('attention-orders.index'))->assertOk()->assertSee('OA-000003')->assertSee('EMERGENCIA')->assertSee('Tipo de atención');
        $this->get(route('attention-orders.index', ['type' => 'accident']))->assertOk()->assertDontSee('OA-000003');
        $this->get(route('attention-orders.export', ['type' => 'emergency', 'period' => 'date', 'date' => '2026-12-03']))
            ->assertOk()->assertDownload('ordenes-atencion.xlsx');
        $export = $this->get(route('attention-orders.export', ['period' => 'calendar_month', 'month' => '2026-12']))
            ->assertOk()->assertDownload('ordenes-atencion.xlsx');
        $file = tempnam(sys_get_temp_dir(), 'orders-export-');
        file_put_contents($file, $export->streamedContent());
        $workbook = IOFactory::load($file);
        $this->assertSame(['EMERGENCIA', 'URGENCIA', 'CONSULTA', 'ACCIDENTE', 'GLOBAL'], $workbook->getSheetNames());
        $this->assertSame('TOTAL GENERAL', $workbook->getSheetByName('GLOBAL')->getCell('A9')->getValue());
        $this->assertSame(3, $workbook->getSheetByName('GLOBAL')->getCell('B9')->getValue());
        $workbook->disconnectWorksheets();
        unlink($file);
        $this->get(route('attention-orders.show', 1))->assertOk()->assertSee('CONTRATA · Mi Contrata')->assertSee('Superficie');

        $viewer = User::factory()->create(['role_id' => Role::create([
            'name' => 'Consulta de órdenes', 'permissions' => ['attention-orders.view'],
        ])->id]);
        $viewer->sites()->attach($site);
        $this->actingAs($viewer)->get(route('attention-orders.index'))->assertOk()
            ->assertDontSee(route('attention-orders.edit', 1));
        $this->get(route('attention-orders.edit', 1))->assertForbidden();
        $this->post(route('attention-orders.cancellation.request', 1), ['reason' => 'Solicitud no autorizada de prueba'])->assertForbidden();

        $this->actingAs($admin)->get(route('attention-orders.edit', 1))->assertOk()
            ->assertSee('Editar orden OA-000001')->assertSee('value="Superficie"', false);
        $this->put(route('attention-orders.update', 1), ['site_id' => $site->id, 'care_type' => 'urgency', 'affiliation' => 'kolpa', 'reason' => 'Motivo actualizado'])
            ->assertRedirect(route('attention-orders.show', 1));
        $this->assertDatabaseHas('attention_orders', ['id' => 1, 'patient_id' => $patient->id, 'care_type' => 'urgency', 'reason' => 'Motivo actualizado']);
        $this->post(route('attention-orders.cancellation.request', 1), [
            'reason' => 'La orden fue registrada por duplicado y debe anularse.',
        ])->assertRedirect();
        $authorization = ActionAuthorization::sole();
        $this->postJson(route('authorizations.messages.store', $authorization), [
            'message' => 'Supervisor, confirma por favor la anulación solicitada.',
        ])->assertCreated();
        $supervisor = User::factory()->create(['role_id' => Role::create([
            'name' => 'Supervisor', 'permissions' => ['authorizations.view', 'authorizations.approve'],
        ])->id]);
        $supervisor->sites()->attach($site);
        $this->actingAs($supervisor)->getJson(route('authorizations.conversations'))
            ->assertOk()->assertJsonPath('conversations.0.id', $authorization->id)
            ->assertJsonPath('conversations.0.unread', 1);
        $this->actingAs($supervisor)->getJson(route('authorizations.messages.index', [$authorization, 'read' => 1]))
            ->assertOk()->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.read', true);
        $this->postJson(route('authorizations.messages.store', $authorization), [
            'message' => 'Solicitud revisada; procederé a generar el código.',
        ])->assertCreated();
        $response = $this->actingAs($supervisor)->post(route('authorizations.approve', $authorization));
        $response->assertRedirect()->assertSessionHas('authorization_code');
        $code = session('authorization_code');
        $this->actingAs($admin)->get(route('attention-orders.index', ['period' => 'all']))
            ->assertOk()->assertSee('Código de anulación');
        $this->actingAs($admin)->post(route('authorizations.execute', $authorization), ['code' => $code])
            ->assertRedirect(route('attention-orders.index'));
        $this->getJson(route('authorizations.conversations'))->assertOk()->assertJsonCount(0, 'conversations');
        $this->assertSoftDeleted('attention_orders', ['id' => 1, 'deleted_by' => $admin->id]);
        $this->get(route('authorizations.index'))->assertOk()->assertSee('Orden anulada')
            ->assertSee('La orden fue registrada por duplicado y debe anularse.')
            ->assertSee('Autorizó:')->assertSee($supervisor->name)->assertSee('Ejecutó:')
            ->assertSee('Historial del chat')->assertSee('Supervisor, confirma por favor la anulación solicitada.')
            ->assertSee('Todos los solicitantes')->assertSee('data-catalog-picker', false)
            ->assertSee('name="from"', false)->assertSee('name="to"', false)
            ->assertSee('Solicitud revisada; procederé a generar el código.');
        $this->get(route('authorizations.index', ['from' => '2030-01-01', 'to' => '2030-01-31']))
            ->assertOk()->assertDontSee('La orden fue registrada por duplicado y debe anularse.');
        $this->get(route('authorizations.index', ['from' => '2026-12-01', 'to' => '2026-12-01']))
            ->assertOk()->assertSee('Atención: 01/12/2026')->assertSee('La orden fue registrada por duplicado y debe anularse.');
        $this->get(route('attention-orders.show', 1))->assertNotFound();
        $this->travelTo(Carbon::parse('2026-12-01 23:59', 'America/Lima'));
        $replacement = array_replace($data, ['affiliation' => 'kolpa']);
        $this->post(route('attention-orders.store'), $replacement)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attention_orders', ['patient_id' => $patient->id, 'active_attention_date' => '2026-12-01', 'deleted_at' => null]);
        $this->post(route('attention-orders.store'), $replacement)->assertSessionHasErrors('patient_id');
        $this->travelBack();
    }
}
