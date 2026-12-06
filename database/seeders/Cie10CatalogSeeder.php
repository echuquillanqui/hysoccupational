<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

class Cie10CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $status = Artisan::call('cie10:import', [
            'file' => database_path('seeders/data/CIE10.sql'),
        ]);

        $output = trim(Artisan::output());

        if ($status !== 0) {
            throw new RuntimeException($output ?: 'No se pudo importar el catálogo CIE-10.');
        }

        $this->command?->info($output);
    }
}
