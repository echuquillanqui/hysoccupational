<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MedicationCatalogSeeder extends Seeder
{
    private const CATALOG = [
        ['Paracetamol', 'Tableta'],
        ['Paracetamol', 'Suspensión oral'],
        ['Ibuprofeno', 'Tableta'],
        ['Ibuprofeno', 'Suspensión oral'],
        ['Naproxeno', 'Tableta'],
        ['Diclofenaco', 'Gel tópico'],
        ['Diclofenaco', 'Tableta'],
        ['Ketoprofeno', 'Gel tópico'],
        ['Ácido acetilsalicílico', 'Tableta'],
        ['Metamizol', 'Tableta'],
        ['Loratadina', 'Tableta'],
        ['Loratadina', 'Jarabe'],
        ['Cetirizina', 'Tableta'],
        ['Cetirizina', 'Solución oral'],
        ['Clorfenamina', 'Tableta'],
        ['Fexofenadina', 'Tableta'],
        ['Hidrocortisona', 'Crema tópica'],
        ['Clotrimazol', 'Crema tópica'],
        ['Miconazol', 'Crema tópica'],
        ['Terbinafina', 'Crema tópica'],
        ['Ketoconazol', 'Champú'],
        ['Povidona yodada', 'Solución tópica'],
        ['Clorhexidina', 'Solución tópica'],
        ['Óxido de zinc', 'Crema tópica'],
        ['Calamina', 'Loción tópica'],
        ['Omeprazol', 'Cápsula'],
        ['Pantoprazol', 'Tableta'],
        ['Famotidina', 'Tableta'],
        ['Simeticona', 'Gotas orales'],
        ['Simeticona', 'Tableta masticable'],
        ['Sales de rehidratación oral', 'Sobre'],
        ['Lactulosa', 'Solución oral'],
        ['Macrogol', 'Sobre'],
        ['Bisacodilo', 'Tableta'],
        ['Loperamida', 'Cápsula'],
        ['Butilbromuro de hioscina', 'Tableta'],
        ['Dimenhidrinato', 'Tableta'],
        ['Ondansetrón', 'Tableta'],
        ['Salbutamol', 'Inhalador'],
        ['Budesonida', 'Inhalador'],
        ['Bromuro de ipratropio', 'Inhalador'],
        ['Cloruro de sodio', 'Solución nasal'],
        ['Carboximetilcelulosa', 'Solución oftálmica'],
        ['Hipromelosa', 'Solución oftálmica'],
        ['Ácido fólico', 'Tableta'],
        ['Sulfato ferroso', 'Tableta'],
        ['Ácido ascórbico', 'Tableta'],
        ['Colecalciferol', 'Cápsula'],
        ['Carbonato de calcio', 'Tableta'],
        ['Cianocobalamina', 'Tableta'],
    ];

    public function run(): void
    {
        $siteId = env('MEDICATION_SEED_SITE_ID');
        $siteIds = $siteId === null
            ? DB::table('sites')->orderBy('id')->pluck('id')
            : DB::table('sites')->where('id', $siteId)->pluck('id');

        if ($siteIds->isEmpty()) {
            throw new RuntimeException('Indica una sede válida mediante MEDICATION_SEED_SITE_ID.');
        }

        foreach ($siteIds as $currentSiteId) {
            DB::transaction(function () use ($currentSiteId) {
                DB::table('sites')->where('id', $currentSiteId)->lockForUpdate()->first();
                $timestamp = now();
                foreach (self::CATALOG as [$description, $presentation]) {
                    $code = 'MED-DEMO-'.strtoupper(substr(hash('sha256', "$currentSiteId|$description|$presentation"), 0, 20));
                    $query = DB::table('medications')->where('site_id', $currentSiteId);
                    if ($query->where(fn ($match) => $match->where('code', $code)
                        ->orWhere(fn ($name) => $name->where('description', $description)->where('presentation', $presentation)))
                        ->exists()) {
                        continue;
                    }
                    DB::table('medications')->insert([
                        'site_id' => $currentSiteId, 'code' => $code, 'description' => $description, 'presentation' => $presentation,
                        'minimum_stock' => 0, 'stock' => 0, 'unit_cost' => null, 'active' => true,
                        'created_at' => $timestamp, 'updated_at' => $timestamp,
                    ]);
                }
            });
        }
    }
}
