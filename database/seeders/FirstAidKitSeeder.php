<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FirstAidKitSeeder extends Seeder
{
    private const PRODUCTS = [
        ['Agua oxigenada 60 mL', 'Frasco', 20, 60, 2.00],
        ['Alcohol medicinal 120 mL', 'Frasco', 20, 60, 2.80],
        ['Bajalenguas', 'Unidad', 50, 150, 0.20],
        ['Cloruro de sodio 0.9% 1000 mL', 'Frasco', 10, 30, 23.50],
        ['Esparadrapo 2.5 cm x 5 m', 'Rollo', 10, 30, 6.00],
        ['Guantes descartables', 'Par', 50, 150, 0.90],
        ['Jeringa descartable 20 cc', 'Unidad', 20, 60, 0.90],
        ['Tijera punta roma', 'Unidad', 5, 15, 2.00],
        ['Venda elástica 4 x 5 yardas', 'Rollo', 15, 45, 3.50],
        ['Venda elástica 6 x 5 yardas', 'Rollo', 15, 45, 4.50],
        ['Venda elástica 8 x 5 yardas', 'Rollo', 10, 30, 4.50],
        ['Gasa estéril 10 x 10 cm', 'Sobre', 50, 150, 2.59],
        ['Algodón hidrófilo 100 g', 'Paquete', 10, 30, 4.50],
        ['Curitas adhesivas', 'Unidad', 50, 150, 0.25],
        ['Mascarilla quirúrgica', 'Unidad', 50, 150, 0.40],
        ['Venda de gasa 4 pulgadas', 'Rollo', 20, 60, 2.20],
        ['Compresa estéril', 'Sobre', 30, 90, 1.80],
        ['Clorhexidina 2% 120 mL', 'Frasco', 10, 30, 7.50],
        ['Suero fisiológico 0.9% 100 mL', 'Frasco', 15, 45, 3.50],
        ['Bolsa roja para residuos biocontaminados', 'Unidad', 20, 60, 1.20],
    ];

    public function run(): void
    {
        $requestedSite = env('FIRST_AID_SEED_SITE_ID');
        $siteIds = $requestedSite === null
            ? DB::table('sites')->orderBy('id')->pluck('id')
            : DB::table('sites')->where('id', $requestedSite)->pluck('id');
        if ($siteIds->isEmpty()) {
            throw new RuntimeException('No hay sedes disponibles para cargar productos de botiquín.');
        }

        foreach ($siteIds as $siteId) {
            DB::transaction(function () use ($siteId) {
                DB::table('sites')->where('id', $siteId)->lockForUpdate()->first();
                foreach (self::PRODUCTS as [$description, $presentation, $minimum, $stock, $cost]) {
                    $code = 'BOT-SEED-'.strtoupper(substr(hash('sha256', "$siteId|$description|$presentation"), 0, 18));
                    $existing = DB::table('medications')->where('site_id', $siteId)->where('inventory_type', 'first_aid')
                        ->where(fn ($query) => $query->where('code', $code)->orWhere(fn ($item) => $item
                            ->where('description', $description)->where('presentation', $presentation)))
                        ->first();
                    $values = [
                        'inventory_type' => 'first_aid', 'description' => $description, 'presentation' => $presentation,
                        'minimum_stock' => $existing && $existing->minimum_stock > 0 ? $existing->minimum_stock : $minimum,
                        'stock' => $existing && $existing->stock > 0 ? $existing->stock : $stock,
                        'unit_cost' => $existing?->unit_cost ?? $cost, 'active' => true, 'updated_at' => now(),
                    ];
                    if ($existing) {
                        DB::table('medications')->where('id', $existing->id)->update($values);
                    } else {
                        DB::table('medications')->insert($values + [
                            'site_id' => $siteId, 'code' => $code, 'created_at' => now(),
                        ]);
                    }
                }
            }, 3);
        }
    }
}
