<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\FirstAidKitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_repeatable_demo_patients_labor_catalogs_and_inventory(): void
    {
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Empresa de prueba']);
        $site = $company->sites()->create(['name' => 'Sede de prueba']);
        $user = User::factory()->create(['is_system_admin' => true]);
        $user->sites()->attach($site);
        $legacyMedication = DB::table('medications')->insertGetId([
            'site_id' => $site->id, 'code' => 'MED-LEGACY', 'description' => 'Paracetamol', 'presentation' => 'Tableta',
            'minimum_stock' => 0, 'stock' => 0, 'unit_cost' => null, 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseCount('patients', 50);
        $this->assertDatabaseCount('contractors', 15);
        $this->assertDatabaseCount('job_positions', 15);
        $this->assertDatabaseCount('work_areas', 10);
        $this->assertDatabaseCount('medications', 50);
        $this->assertSame(50, DB::table('medications')->where('stock', '>', 0)->count());
        $this->assertSame(50, DB::table('medications')->where('minimum_stock', '>', 0)->count());
        $this->assertSame(50, DB::table('medications')->whereNotNull('unit_cost')->count());
        $this->assertSame(34, DB::table('patients')->where('patient_type', 'contractor')->count());
        $this->assertDatabaseHas('medications', [
            'id' => $legacyMedication, 'description' => 'Paracetamol 500 mg', 'presentation' => 'Tableta',
        ]);
        $this->assertDatabaseHas('medications', ['description' => 'Paracetamol 1 g', 'presentation' => 'Tableta']);
    }

    public function test_first_aid_catalog_seeder_is_repeatable_and_preserves_existing_stock(): void
    {
        $company = Company::create(['ruc' => '20999999999', 'legal_name' => 'Empresa botiquines']);
        $site = $company->sites()->create(['name' => 'Sede principal']);

        $this->seed(FirstAidKitSeeder::class);
        $product = DB::table('medications')->where('site_id', $site->id)->where('inventory_type', 'first_aid')
            ->where('description', 'Agua oxigenada 60 mL')->sole();
        DB::table('medications')->where('id', $product->id)->update(['stock' => 7, 'unit_cost' => 3.25]);
        $this->seed(FirstAidKitSeeder::class);

        $this->assertSame(20, DB::table('medications')->where('site_id', $site->id)->where('inventory_type', 'first_aid')->count());
        $this->assertDatabaseHas('medications', [
            'id' => $product->id, 'inventory_type' => 'first_aid', 'stock' => 7, 'unit_cost' => '3.25',
        ]);
    }
}
