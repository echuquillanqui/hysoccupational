<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\EquipmentAsset;
use App\Models\EquipmentIncident;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\EquipmentSupportSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EquipmentSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_equipment_fault_workflow_is_isolated_by_work_site(): void
    {
        Storage::fake('local');
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa']);
        $site = $company->sites()->create(['name' => 'Sede principal']);
        $other = $company->sites()->create(['name' => 'Sede secundaria']);
        $ordinary = User::factory()->create();
        $ordinary->sites()->attach([$site->id, $other->id]);
        $this->actingAs($ordinary)->post(route('work-site.select'), ['site_id' => $site->id]);
        $this->get(route('equipment-support.index'))->assertForbidden();

        $user = User::factory()->create(['is_system_admin' => true]);
        $user->sites()->attach([$site->id, $other->id]);
        $this->seed(EquipmentSupportSeeder::class);

        $this->actingAs($user)->post(route('work-site.select'), ['site_id' => $site->id])->assertRedirect(route('home'));
        $this->assertStringContainsString('/soporte/equipos', route('equipment-support.index'));
        $this->post(route('equipment-support.categories.store'), ['name' => 'Equipo biomédico'])->assertRedirect();
        $this->assertDatabaseHas('equipment_categories', ['company_id' => $company->id, 'name' => 'Equipo biomédico']);
        $this->post(route('equipment-support.areas.store'), ['name' => 'Admisión'])->assertRedirect();
        $areaId = DB::table('equipment_areas')->where('company_id', $company->id)->where('name', 'Admisión')->value('id');
        $this->assertNotNull($areaId);
        DB::table('work_areas')->insert([
            'company_id' => $company->id, 'name' => 'Área exclusiva de atenciones',
            'normalized_name' => 'área exclusiva de atenciones', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get(route('equipment-support.index'))->assertOk()
            ->assertSee('Se generará al guardar')->assertDontSee('name="code"', false)
            ->assertSee('Personal encargado')->assertSee('Nueva área')
            ->assertSee('data-width="100%"', false)
            ->assertDontSee('Reportar avería')
            ->assertDontSee('Área exclusiva de atenciones');
        $this->post(route('equipment-support.equipment.store'), [
            'name' => 'Laptop de recepción', 'category' => 'Computadora',
            'brand' => 'Dell', 'model' => 'Latitude', 'status' => 'operational', 'active' => '1',
            'equipment_area_id' => $areaId, 'responsible_user_id' => $user->id,
            'has_acquisition' => '1', 'acquisition_date' => '2026-12-01',
            'has_warranty' => '1', 'warranty_until' => '2027-12-01',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $asset = EquipmentAsset::sole();
        $this->assertMatchesRegularExpression('/^EQ-\d{4}-\d{6}$/', $asset->code);
        $this->assertSame($site->name, $asset->location);
        $this->assertSame($user->name, $asset->responsible);
        $this->assertSame($areaId, $asset->equipment_area_id);
        $this->assertSame($user->id, $asset->responsible_user_id);
        $this->assertSame('2026-12-01', $asset->acquisition_date->toDateString());
        $this->assertSame('2027-12-01', $asset->warranty_until->toDateString());
        $type = $company->getConnection()->table('equipment_case_types')->where('company_id', $company->id)->first();

        $this->post(route('equipment-support.incidents.store'), [
            'equipment_asset_id' => $asset->id, 'equipment_case_type_id' => $type->id,
            'subject' => 'No enciende', 'description' => 'El equipo dejó de encender.', 'priority' => 'high',
            'assigned_to' => $user->id, 'attachment' => UploadedFile::fake()->create('evidencia.pdf', 20, 'application/pdf'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $incident = EquipmentIncident::sole();
        $this->assertSame('faulty', $asset->fresh()->status);
        $this->assertSame('assigned', $incident->status);
        $comment = $incident->comments()->sole();
        Storage::disk('local')->assertExists($comment->attachment_path);

        $this->get(route('equipment-support.show', $incident))->assertOk()->assertSee('No enciende')->assertSee('Laptop de recepción');
        $this->get(route('equipment-support.export', ['format' => 'xlsx', 'tab' => 'incidents']))
            ->assertOk()->assertDownload('averias.xlsx');
        $this->get(route('equipment-support.export', ['format' => 'pdf', 'tab' => 'equipment']))
            ->assertOk()->assertDownload('equipos.pdf');
        $this->post(route('equipment-support.comments.store', $incident), ['message' => 'Se cambió la fuente de poder.'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->patch(route('equipment-support.incidents.update', $incident), [
            'status' => 'resolved', 'assigned_to' => $user->id, 'resolution' => 'Fuente reemplazada y pruebas correctas.', 'cost' => '150.00',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('operational', $asset->fresh()->status);
        $this->assertDatabaseHas('equipment_incidents', ['id' => $incident->id, 'status' => 'resolved', 'cost' => '150.00']);

        $asset->update(['status' => 'maintenance']);
        $this->patch(route('equipment-support.incidents.update', $incident), [
            'status' => 'closed', 'assigned_to' => $user->id,
            'resolution' => 'Se verificó el funcionamiento y se cerró definitivamente.', 'cost' => '150.00',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('operational', $asset->fresh()->status);
        $this->assertDatabaseHas('equipment_incidents', ['id' => $incident->id, 'status' => 'closed']);

        $this->post(route('work-site.select'), ['site_id' => $other->id])->assertRedirect(route('home'));
        $this->get(route('equipment-support.index'))->assertOk()->assertDontSee('Laptop de recepción');
        $this->get(route('equipment-support.show', $incident))->assertNotFound();
    }
}
