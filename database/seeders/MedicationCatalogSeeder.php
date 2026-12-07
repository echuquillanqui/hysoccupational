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
                    $index = array_search([$description, $presentation], self::CATALOG, true);
                    $inventory = $this->inventoryFor((int) $index);
                    $existing = DB::table('medications')->where('site_id', $currentSiteId)
                        ->where(fn ($match) => $match->where('code', $code)
                            ->orWhere(fn ($name) => $name->where('description', $description)->where('presentation', $presentation)))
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
