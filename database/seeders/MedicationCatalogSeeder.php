<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MedicationCatalogSeeder extends Seeder
{
    private const CATALOG = [
        ['Paracetamol', '500 mg', 'Tableta'],
        ['Paracetamol', '1 g', 'Tableta', 'Suspensión oral'],
        ['Ibuprofeno', '400 mg', 'Tableta'],
        ['Ibuprofeno', '100 mg/5 mL', 'Suspensión oral'],
        ['Naproxeno', '550 mg', 'Tableta'],
        ['Diclofenaco', '1%', 'Gel tópico'],
        ['Diclofenaco', '50 mg', 'Tableta'],
        ['Ketoprofeno', '2.5%', 'Gel tópico'],
        ['Ácido acetilsalicílico', '100 mg', 'Tableta'],
        ['Metamizol', '500 mg', 'Tableta'],
        ['Loratadina', '10 mg', 'Tableta'],
        ['Loratadina', '5 mg/5 mL', 'Jarabe'],
        ['Cetirizina', '10 mg', 'Tableta'],
        ['Cetirizina', '5 mg/5 mL', 'Solución oral'],
        ['Clorfenamina', '4 mg', 'Tableta'],
        ['Fexofenadina', '120 mg', 'Tableta'],
        ['Hidrocortisona', '1%', 'Crema tópica'],
        ['Clotrimazol', '1%', 'Crema tópica'],
        ['Miconazol', '2%', 'Crema tópica'],
        ['Terbinafina', '1%', 'Crema tópica'],
        ['Ketoconazol', '2%', 'Champú'],
        ['Povidona yodada', '10%', 'Solución tópica'],
        ['Clorhexidina', '2%', 'Solución tópica'],
        ['Óxido de zinc', '20%', 'Crema tópica'],
        ['Calamina', '8%', 'Loción tópica'],
        ['Omeprazol', '20 mg', 'Cápsula'],
        ['Pantoprazol', '40 mg', 'Tableta'],
        ['Famotidina', '20 mg', 'Tableta'],
        ['Simeticona', '100 mg/mL', 'Gotas orales'],
        ['Simeticona', '80 mg', 'Tableta masticable'],
        ['Sales de rehidratación oral', '20.5 g', 'Sobre'],
        ['Lactulosa', '3.33 g/5 mL', 'Solución oral'],
        ['Macrogol', '17 g', 'Sobre'],
        ['Bisacodilo', '5 mg', 'Tableta'],
        ['Loperamida', '2 mg', 'Cápsula'],
        ['Butilbromuro de hioscina', '10 mg', 'Tableta'],
        ['Dimenhidrinato', '50 mg', 'Tableta'],
        ['Ondansetrón', '8 mg', 'Tableta'],
        ['Salbutamol', '100 mcg/dosis', 'Inhalador'],
        ['Budesonida', '200 mcg/dosis', 'Inhalador'],
        ['Bromuro de ipratropio', '20 mcg/dosis', 'Inhalador'],
        ['Cloruro de sodio', '0.9%', 'Solución nasal'],
        ['Carboximetilcelulosa', '0.5%', 'Solución oftálmica'],
        ['Hipromelosa', '0.3%', 'Solución oftálmica'],
        ['Ácido fólico', '1 mg', 'Tableta'],
        ['Sulfato ferroso', '300 mg', 'Tableta'],
        ['Ácido ascórbico', '500 mg', 'Tableta'],
        ['Colecalciferol', '1000 UI', 'Cápsula'],
        ['Carbonato de calcio', '500 mg', 'Tableta'],
        ['Cianocobalamina', '1 mg', 'Tableta'],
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
                foreach (self::CATALOG as $index => $entry) {
                    [$name, $concentration, $presentation] = $entry;
                    $description = "$name $concentration";
                    $legacyPresentation = $entry[3] ?? $presentation;
                    $code = 'MED-DEMO-'.strtoupper(substr(hash('sha256', "$currentSiteId|$description|$presentation"), 0, 20));
                    $inventory = $this->inventoryFor($index);
                    $existing = DB::table('medications')->where('site_id', $currentSiteId)
                        ->where(fn ($match) => $match->where('code', $code)
                            ->orWhere(fn ($current) => $current->where('description', $description)->where('presentation', $presentation))
                            ->orWhere(fn ($legacy) => $legacy->where('description', $name)->where('presentation', $legacyPresentation)))
                        ->first();
                    $values = [
                        'site_id' => $currentSiteId, 'code' => $code, 'description' => $description, 'presentation' => $presentation,
                        'minimum_stock' => $inventory['minimum_stock'], 'stock' => $inventory['stock'],
                        'unit_cost' => $inventory['unit_cost'], 'active' => true, 'updated_at' => $timestamp,
                    ];
                    if ($existing) {
                        unset($values['site_id'], $values['code']);
                        $values['minimum_stock'] = $existing->minimum_stock > 0 ? $existing->minimum_stock : $inventory['minimum_stock'];
                        $values['stock'] = $existing->stock > 0 ? $existing->stock : $inventory['stock'];
                        $values['unit_cost'] = $existing->unit_cost ?? $inventory['unit_cost'];
                        DB::table('medications')->where('id', $existing->id)->update($values);
                    } else {
                        DB::table('medications')->insert($values + ['created_at' => $timestamp]);
                    }
                }

                // Completa también cualquier medicamento creado previamente fuera de este catálogo.
                DB::table('medications')->where('site_id', $currentSiteId)->orderBy('id')->get()->each(function ($medication) use ($timestamp) {
                    $inventory = $this->inventoryFor((int) $medication->id);
                    DB::table('medications')->where('id', $medication->id)->update([
                        'minimum_stock' => $medication->minimum_stock > 0 ? $medication->minimum_stock : $inventory['minimum_stock'],
                        'stock' => $medication->stock > 0 ? $medication->stock : $inventory['stock'],
                        'unit_cost' => $medication->unit_cost ?? $inventory['unit_cost'],
                        'updated_at' => $timestamp,
                    ]);
                });
            });
        }
    }

    private function inventoryFor(int $index): array
    {
        $minimum = 10 + (($index % 5) * 5);

        return [
            'minimum_stock' => $minimum,
            'stock' => $minimum + 25 + (($index % 7) * 8),
            'unit_cost' => round(1.20 + (($index % 13) * 0.85), 2),
        ];
    }
}
