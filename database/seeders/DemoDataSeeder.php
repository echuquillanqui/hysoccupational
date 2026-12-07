<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LaborCatalogSeeder::class,
            PatientSeeder::class,
            MedicationCatalogSeeder::class,
        ]);
    }
}
