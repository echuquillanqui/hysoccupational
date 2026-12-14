<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MedicationCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LogisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_can_be_filtered_by_medication_name(): void
    {
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa']);
        $site = $company->sites()->create(['name' => 'Principal']);
        $admin = User::factory()->create(['is_system_admin' => true]);
        foreach (['Paracetamol 500 mg', 'Paracetamol 1 g', 'Ibuprofeno 400 mg'] as $index => $description) {
            DB::table('medications')->insert([
                'site_id' => $site->id, 'code' => 'MED-00'.($index + 1), 'description' => $description,
                'presentation' => 'Tableta', 'minimum_stock' => 5,
            ]);
        }

        $response = $this->actingAs($admin)->get(route('logistics.index', [
            'site' => $site->id, 'tab' => 'inventario', 'q' => 'Paracetamol',
        ]));

        $response->assertOk()->assertSee('value="Paracetamol"', false)
            ->assertSee('Paracetamol 500 mg')->assertSee('Paracetamol 1 g')->assertDontSee('Ibuprofeno 400 mg')
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 2)
            ->assertSee(route('logistics.export', [
                'site' => $site, 'format' => 'xlsx', 'tab' => 'inventario', 'q' => 'Paracetamol',
            ]));
    }

    public function test_catalog_seeder_is_repeatable_and_cost_requires_valuation_permission(): void
    {
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa']);
        $site = $company->sites()->create(['name' => 'Principal']);
        $this->seed(MedicationCatalogSeeder::class);
        $item = DB::table('medications')->orderBy('id')->first();
        DB::table('medications')->where('id', $item->id)->update(['stock' => 10]);
        $this->seed(MedicationCatalogSeeder::class);
        $this->assertDatabaseCount('medications', 50);
        $this->assertDatabaseHas('medications', ['id' => $item->id, 'stock' => 10, 'unit_cost' => '1.20']);

        $inventory = route('logistics.index');
        $update = route('logistics.update', [$site, $item->id]);
        $payload = ['description' => $item->description, 'presentation' => $item->presentation,
            'minimum_stock' => 1, 'unit_cost' => '2.75'];
        $admin = User::factory()->create(['is_system_admin' => true]);
        $this->actingAs($admin)->put($update, array_replace($payload, ['unit_cost' => '2.755']))
            ->assertSessionHasErrorsIn('medication'.$item->id, 'unit_cost');
        $this->actingAs($admin)->put($update, $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->get($inventory)->assertOk()->assertSee('Costo unitario');
        $this->get(route('valuation.index', ['tab' => 'medicamentos', 'q' => $item->code]))
            ->assertOk()->assertSee('Valorización de medicamentos entregados')->assertDontSee('S/ 27.50');

        $editor = User::factory()->create(['role_id' => Role::create([
            'name' => 'Logística sin costos', 'permissions' => ['logistics.view', 'logistics.edit'],
        ])->id]);
        $editor->sites()->attach($site);
        $this->actingAs($editor)->get($inventory)->assertOk()->assertDontSee('Costo unitario')->assertDontSee('S/ 27.50')
            ->assertViewHas('rows', fn ($rows) => ! property_exists($rows->items()[0], 'unit_cost'));
        $this->put($update, array_replace($payload, ['unit_cost' => '9.00']))->assertForbidden();
        $this->get(route('valuation.index'))->assertForbidden();
        unset($payload['unit_cost']);
        $this->put($update, $payload)->assertRedirect();
        $this->assertDatabaseHas('medications', ['id' => $item->id, 'unit_cost' => '2.75']);
    }

    public function test_request_pdf_marks_stock_at_or_below_the_minimum(): void
    {
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa']);
        $site = $company->sites()->create(['name' => 'Principal']);
        $items = collect([4, 5, 6])->map(fn ($stock) => (object) [
            'code' => 'MED-'.$stock, 'description' => 'Medicamento '.$stock, 'presentation' => 'Caja',
            'stock' => $stock, 'minimum_stock' => 5, 'quantity' => 2, 'dispatched_quantity' => null, 'dispatch_reason' => null,
        ]);
        $html = view('logistics.request-pdf', [
            'site' => $site->load('company'), 'number' => 'SOL-000001', 'items' => $items,
            'order' => (object) ['created_at' => now(), 'responsible' => 'Usuario', 'notes' => null],
        ])->render();

        $this->assertStringContainsString('Stock actual', $html);
        $this->assertMatchesRegularExpression('/class="quantity stock-alert">\s*4\s*<span/', $html);
        $this->assertMatchesRegularExpression('/class="quantity stock-alert">\s*5\s*<span/', $html);
        $this->assertMatchesRegularExpression('/class="quantity">\s*6\s*<\/td>/', $html);
    }

    public function test_fifty_medications_appear_in_one_request_with_one_pdf(): void
    {
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa']);
        $site = $company->sites()->create(['name' => 'Principal']);
        $other = $company->sites()->create(['name' => 'Otra']);
        $this->actingAs(User::factory()->create(['is_system_admin' => true]));
        $this->post(route('work-site.select'), ['site_id' => $site->id])->assertRedirect(route('home'));
        $items = [];
        foreach (range(1, 50) as $number) {
            $items[] = ['medication_id' => DB::table('medications')->insertGetId([
                'site_id' => $site->id, 'code' => 'MED-'.$number, 'description' => 'Medicamento '.$number,
                'presentation' => 'Caja', 'minimum_stock' => 5,
            ]), 'quantity' => 2];
        }

        $this->post(route('logistics.request', $site), ['items' => $items])->assertRedirect()->assertSessionHasNoErrors();
        $order = DB::table('medication_requests')->sole();
        $this->assertDatabaseCount('medication_request_items', 50);
        $this->patch(route('logistics.request.submit', [$site, $order->id]))->assertRedirect()->assertSessionHasNoErrors();
        $url = route('logistics.request.pdf', [$site, $order->id]);
        $this->get(route('logistics.index', ['site' => $site->id, 'tab' => 'solicitudes']))
            ->assertOk()->assertSee('Descargar PDF')->assertSee($url)
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 1 && (int) $rows->items()[0]->item_count === 50);
        $pdf = $this->get($url)->assertOk()->assertDownload(sprintf('SOL-%06d.pdf', $order->id));
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertGreaterThan(1, preg_match_all('~/Type\s*/Page\b~', $pdf->getContent()));
        $this->get(route('logistics.request.pdf', [$other, $order->id]))->assertNotFound();
    }

    public function test_medication_movements_requests_and_exports(): void
    {
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa']);
        $site = $company->sites()->create(['name' => 'Principal']);
        $admin = User::factory()->create(['is_system_admin' => true]);
        $this->actingAs($admin)->get(route('logistics.index'))->assertOk()->assertSee('Registrar medicamento');

        $this->post(route('logistics.store', $site), [
            'description' => 'Medicamento de prueba', 'presentation' => 'Caja', 'minimum_stock' => 5,
        ])->assertRedirect();
        $item = DB::table('medications')->sole();
        $this->assertStringStartsWith('MED-', $item->code);
        $this->assertEquals(0, $item->stock);
        $this->get(route('logistics.index'))->assertOk()->assertSee('en alerta de stock');

        $movement = route('logistics.movement', [$site, $item->id]);
        $details = ['occurred_on' => today('America/Lima')->toDateString(), 'reason' => 'Ajuste de prueba'];
        $this->post($movement, $details + ['type' => 'entrada', 'quantity' => 8])->assertRedirect();
        $this->post($movement, $details + ['type' => 'salida', 'quantity' => 3])
            ->assertRedirect()->assertSessionHas('logistics_alert');
        $this->post($movement, $details + ['type' => 'salida', 'quantity' => 6])
            ->assertSessionHasErrorsIn('movement'.$item->id, ['quantity']);
        $this->assertDatabaseHas('medications', ['id' => $item->id, 'stock' => 5]);
        $this->assertDatabaseCount('medication_movements', 2);

        $this->get(route('logistics.index', ['tab' => 'solicitudes', 'mode' => 'new']))->assertOk()->assertSee('Agregar todos los de alerta');
        $this->post(route('logistics.request', $site), ['items' => [['medication_id' => $item->id, 'quantity' => 3]]])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medication_request_items', ['medication_id' => $item->id, 'quantity' => 3]);
        $this->assertDatabaseHas('medications', ['id' => $item->id, 'stock' => 5]);

        foreach (['inventario', 'movimientos', 'solicitudes'] as $tab) {
            $base = ['site' => $site, 'tab' => $tab];
            $pdf = $this->get(route('logistics.export', $base + ['format' => 'pdf']))->assertOk()->assertDownload($tab.'.pdf');
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
            $xlsx = $this->get(route('logistics.export', $base + ['format' => 'xlsx']))->assertOk()->assertDownload($tab.'.xlsx');
            $this->assertStringStartsWith('PK', $xlsx->streamedContent());
        }

        $this->patch(route('logistics.status', [$site, $item->id]), ['active' => '0'])->assertRedirect();
        $this->post($movement, $details + ['type' => 'entrada', 'quantity' => 1])
            ->assertSessionHasErrorsIn('movement'.$item->id, ['quantity']);
        $this->post(route('logistics.request', $site), ['items' => [['medication_id' => $item->id, 'quantity' => 2]]])
            ->assertSessionHasErrors('items.0.medication_id');
    }

    public function test_first_aid_supplies_have_an_independent_inventory(): void
    {
        $company = Company::create(['ruc' => '20999999991', 'legal_name' => 'Empresa']);
        $site = $company->sites()->create(['name' => 'Principal']);
        $this->actingAs(User::factory()->create(['is_system_admin' => true]));

        $this->post(route('logistics.store', $site), [
            'inventory_type' => 'first_aid', 'description' => 'Gasa estéril 10x10 cm',
            'presentation' => 'Unidad', 'minimum_stock' => 10, 'unit_cost' => '2.59',
        ])->assertRedirect(route('logistics.index', ['site' => $site->id, 'tab' => 'botiquines']));

        $item = DB::table('medications')->sole();
        $this->assertSame('first_aid', $item->inventory_type);
        $this->assertStringStartsWith('BOT-', $item->code);
        $this->get(route('logistics.index', ['site' => $site->id, 'tab' => 'botiquines']))
            ->assertOk()->assertSee('implementación de botiquines')->assertSee('Gasa estéril 10x10 cm');
        $this->get(route('logistics.index', ['site' => $site->id, 'tab' => 'botiquines', 'botiquin_view' => 'implementar']))
            ->assertOk()->assertSee('Nueva implementación de botiquín')->assertSee('Gasa estéril 10x10 cm')
            ->assertSee('data-width="100%"', false)->assertSee('first-aid-materials-table', false);
        $contractor = DB::table('contractors')->insertGetId([
            'company_id' => $company->id, 'name' => 'Contrata botiquín', 'normalized_name' => 'contrata botiquin',
        ]);
        $movement = route('logistics.movement', [$site, $item->id]);
        $base = ['occurred_on' => today('America/Lima')->toDateString(), 'reason' => 'Implementación'];
        $this->post($movement, $base + ['type' => 'entrada', 'quantity' => 5])->assertRedirect();
        $this->post(route('logistics.first-aid.implement', $site), [
            'contractor_id' => $contractor, 'implemented_on' => today('America/Lima')->toDateString(),
            'notes' => 'Botiquín para campamento',
            'items' => [['medication_id' => $item->id, 'quantity' => 2]],
        ])->assertRedirect(route('logistics.index', ['site' => $site->id, 'tab' => 'botiquines', 'botiquin_view' => 'historial']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medication_movements', [
            'medication_id' => $item->id, 'type' => 'salida', 'quantity' => 2, 'contractor_id' => $contractor,
            'delivery_unit_cost' => '2.59',
        ]);
        $this->assertDatabaseHas('first_aid_implementations', ['site_id' => $site->id, 'contractor_id' => $contractor, 'notes' => 'Botiquín para campamento']);
        $this->assertDatabaseHas('first_aid_implementation_items', ['medication_id' => $item->id, 'quantity' => 2, 'unit_cost' => '2.59']);
        $this->assertDatabaseHas('medications', ['id' => $item->id, 'stock' => 3]);
        $this->get(route('logistics.index', ['site' => $site->id, 'tab' => 'botiquines', 'botiquin_view' => 'historial']))
            ->assertOk()->assertSee('IMP-000001')->assertSee('Contrata botiquín')->assertSee('Gasa estéril 10x10 cm');
        $this->getJson(route('clinical-history.medications', ['q' => 'Gasa']))->assertOk()->assertJsonCount(0);
    }

    public function test_partial_receipts_add_stock_once_and_store_the_cargo_photo(): void
    {
        $disk = Storage::fake('local');
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa']);
        $site = $company->sites()->create(['name' => 'Principal']);
        $other = $company->sites()->create(['name' => 'Otra']);
        $admin = User::factory()->create(['is_system_admin' => true]);
        $this->actingAs($admin);
        $this->post(route('work-site.select'), ['site_id' => $site->id])->assertRedirect(route('home'));
        $medication = DB::table('medications')->insertGetId([
            'site_id' => $site->id, 'code' => 'MED-001', 'description' => 'Medicamento',
            'presentation' => 'Caja', 'minimum_stock' => 2,
        ]);
        $this->post(route('logistics.request', $site), ['items' => [
            ['medication_id' => $medication, 'quantity' => 5],
        ]])->assertRedirect();
        $order = DB::table('medication_requests')->sole();
        $line = DB::table('medication_request_items')->sole();
        $route = route('logistics.receipt.store', [$site, $order->id]);
        $date = today('America/Lima')->toDateString();
        $this->assertSame('draft', $order->status);
        $this->get(route('logistics.index', ['site' => $site->id, 'tab' => 'recepcion']))->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 0);
        $this->get(route('logistics.index', ['site' => $site->id, 'tab' => 'solicitudes', 'mode' => 'edit', 'request' => $order->id]))
            ->assertOk()->assertSee('Editar '.sprintf('SOL-%06d', $order->id));
        $this->put(route('logistics.request.update', [$site, $order->id]), ['items' => [
            ['medication_id' => $medication, 'quantity' => 6],
        ]])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medication_request_items', ['medication_request_id' => $order->id, 'quantity' => 6]);
        $line = DB::table('medication_request_items')->sole();
        $this->patch(route('logistics.request.submit', [$site, $order->id]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medication_requests', ['id' => $order->id, 'status' => 'sent']);
        $this->get(route('logistics.dispatch.index'))->assertOk()->assertSee(sprintf('SOL-%06d', $order->id))->assertSee('Pedido completo PDF');
        $this->patch(route('logistics.dispatch.start', [$site, $order->id]))->assertRedirect();
        $this->assertDatabaseHas('medication_requests', ['id' => $order->id, 'status' => 'processing', 'attended_by' => $admin->id]);
        $this->patch(route('logistics.dispatch.complete', [$site, $order->id]), [
            'dispatch_quantities' => [$line->id => 4], 'dispatch_reasons' => [$line->id => ''],
        ])->assertSessionHasErrors('dispatch_reasons.'.$line->id);
        $this->patch(route('logistics.dispatch.complete', [$site, $order->id]), [
            'dispatch_quantities' => [$line->id => 8], 'dispatch_reasons' => [$line->id => 'Se atendieron unidades adicionales'],
        ])->assertRedirect(route('logistics.dispatch.index', ['status' => 'dispatched', 'preview_order' => $order->id, 'preview_site' => $site->id]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medication_requests', ['id' => $order->id, 'status' => 'dispatched', 'dispatched_by' => $admin->id]);
        $this->assertDatabaseHas('medication_request_items', ['id' => $line->id, 'quantity' => 6, 'dispatched_quantity' => 8, 'dispatch_reason' => 'Se atendieron unidades adicionales']);
        $this->get(route('logistics.dispatch.cargo', [$site, $order->id]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('logistics.dispatch.label', [$site, $order->id]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('logistics.dispatch.cargo', [$site, $order->id, 'download' => 1]))->assertDownload(sprintf('CARGO-DESPACHO-%06d.pdf', $order->id));
        $this->get(route('logistics.dispatch.label', [$site, $order->id, 'download' => 1]))->assertDownload(sprintf('ROTULO-DESPACHO-%06d.pdf', $order->id));
        $this->put(route('logistics.request.update', [$site, $order->id]), ['items' => [
            ['medication_id' => $medication, 'quantity' => 4],
        ]])->assertStatus(409);
        $this->get(route('logistics.index', ['site' => $site->id, 'tab' => 'recepcion']))
            ->assertOk()->assertSee('Recepción de medicamentos solicitados')->assertSee('Medicamento')->assertSee('0 / 8 unidades despachadas');
        $this->get(route('logistics.receipt', [$site, $order->id]))->assertOk()->assertSee('Registrar recepción')
            ->assertSee('value="8"', false)->assertSee('Se atendieron unidades adicionales');

        $this->post($route, [
            'received_on' => $date, 'quantities' => [$line->id => 2],
            'evidence' => UploadedFile::fake()->image('cargo.png'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $receipt = DB::table('medication_receipts')->sole();
        $disk->assertExists($receipt->evidence_path);
        $this->get(route('logistics.receipt.evidence', [$site, $order->id, $receipt->id]))
            ->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('logistics.receipt.evidence', [$other, $order->id, $receipt->id]))->assertForbidden();
        $this->assertDatabaseHas('medication_movements', ['medication_receipt_id' => $receipt->id, 'quantity' => 2, 'stock_after' => 2]);
        $this->get(route('logistics.index', ['site' => $site->id, 'tab' => 'solicitudes', 'period' => 'week']))
            ->assertOk()->assertSee('Parcial')->assertSee('2 / 8 unidades');

        $this->post($route, ['received_on' => $date, 'quantities' => [$line->id => 7]])
            ->assertSessionHasErrors('quantities.'.$line->id);
        $this->assertDatabaseCount('medication_receipts', 1);
        $this->post($route, ['received_on' => $date, 'quantities' => [$line->id => 6]])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medications', ['id' => $medication, 'stock' => 8]);
        $this->get(route('logistics.receipt', [$site, $order->id]))->assertOk()->assertSee('Recepción completa');
        $this->get(route('logistics.index', ['site' => $site->id, 'tab' => 'recepcion']))->assertOk()->assertDontSee(sprintf('SOL-%06d', $order->id));
        $this->get(route('logistics.index', ['site' => $site->id, 'tab' => 'recepcion', 'receipt_status' => 'complete']))
            ->assertOk()->assertSee(sprintf('SOL-%06d', $order->id))->assertSee('8 / 8 unidades despachadas');

        $this->get(route('logistics.index', ['site' => $site->id, 'tab' => 'solicitudes', 'period' => 'custom', 'from' => $date, 'to' => $date]))
            ->assertOk()->assertSee(sprintf('SOL-%06d', $order->id));
        $this->get(route('logistics.index', ['site' => $site->id, 'tab' => 'solicitudes', 'period' => 'custom', 'from' => '2000-01-01', 'to' => '2000-01-31']))
            ->assertOk()->assertDontSee(sprintf('SOL-%06d', $order->id));
    }

    public function test_logistics_permissions_do_not_allow_cross_site_access(): void
    {
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa']);
        $site = $company->sites()->create(['name' => 'Asignada']);
        $other = $company->sites()->create(['name' => 'Otra']);
        $role = Role::create(['name' => 'Logística', 'permissions' => ['logistics.view', 'logistics.create', 'logistics.export']]);
        $user = User::factory()->create(['role_id' => $role->id]);
        $user->sites()->attach($site);

        $this->actingAs($user)->get(route('logistics.index'))->assertOk()->assertSee('Asignada')->assertDontSee('Otra');
        $this->get(route('logistics.index', ['site' => $other->id]))->assertForbidden();
        $this->post(route('logistics.store', $other), [])->assertForbidden();
        $this->get(route('logistics.export', [$other, 'xlsx']))->assertForbidden();
    }

    public function test_pharmacy_stock_entry_does_not_authorize_manual_stock_exit(): void
    {
        $company = Company::create(['ruc' => '20987654321', 'legal_name' => 'Clínica']);
        $site = $company->sites()->create(['name' => 'Farmacia']);
        $role = Role::create(['name' => 'Farmacia', 'permissions' => [
            'logistics.view', 'logistics.movement.entry', 'pharmacy.view', 'pharmacy.dispense',
        ]]);
        $user = User::factory()->create(['role_id' => $role->id]);
        $user->sites()->attach($site);
        $medication = DB::table('medications')->insertGetId([
            'site_id' => $site->id, 'code' => 'MED-FAR-001', 'description' => 'Paracetamol 500 mg',
            'presentation' => 'Tableta', 'stock' => 10, 'minimum_stock' => 2, 'active' => true,
        ]);
        $route = route('logistics.movement', [$site, $medication]);
        $details = ['quantity' => 5, 'occurred_on' => today('America/Lima')->toDateString(), 'reason' => 'Compra'];

        $this->actingAs($user)->get(route('logistics.index'))->assertOk()
            ->assertSee('Movimiento')->assertSee('Entrada manual')->assertDontSee('Salida manual');
        $this->get(route('logistics.index', ['tab' => 'recepcion']))->assertForbidden();
        $this->post($route, $details + ['type' => 'entrada'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medications', ['id' => $medication, 'stock' => 15]);
        $this->post($route, $details + ['type' => 'salida'])->assertForbidden();
        $this->assertDatabaseHas('medications', ['id' => $medication, 'stock' => 15]);
    }
}
