<?php

namespace Database\Seeders;

use App\Support\LaborCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PatientSeeder extends Seeder
{
    private const FIRST_NAMES = ['Ana Lucía', 'Carlos Alberto', 'María Fernanda', 'José Luis', 'Rosa Elena', 'Miguel Ángel', 'Patricia', 'Jorge', 'Diana Carolina', 'Luis Enrique'];

    private const LAST_NAMES = ['Quispe Huamán', 'Flores Rojas', 'Sánchez Torres', 'García Mendoza', 'Paredes Castro', 'Vargas Salazar', 'Romero Díaz', 'Cárdenas López', 'Espinoza Ramos', 'Chávez Soto'];

    private const RELATIONSHIPS = ['Esposo(a)', 'Madre', 'Padre', 'Hermano(a)', 'Hijo(a)'];

    public function run(): void
    {
        $siteId = env('DEMO_SEED_SITE_ID');
        $site = DB::table('sites')->when($siteId, fn ($query) => $query->where('id', $siteId))->orderBy('id')->first();
        if (! $site) {
            throw new RuntimeException('Crea una sede o indica una válida mediante DEMO_SEED_SITE_ID.');
        }
        $userId = DB::table('site_user')->where('site_id', $site->id)->value('user_id')
            ?? DB::table('users')->where('is_system_admin', true)->value('id')
            ?? DB::table('users')->value('id');
        if (! $userId) {
            throw new RuntimeException('Debe existir al menos un usuario para registrar los pacientes de prueba.');
        }

        $catalog = LaborCatalog::names($site->company_id);
        if ($catalog['contractorNames']->isEmpty() || $catalog['jobNames']->isEmpty() || $catalog['areaNames']->isEmpty()) {
            throw new RuntimeException('Ejecuta LaborCatalogSeeder antes de PatientSeeder.');
        }

        $now = now();
        for ($index = 1; $index <= 50; $index++) {
            $isContractor = $index % 3 !== 0;
            $allergyReported = $index % 9 === 0;
            $document = sprintf('9%07d', (($site->company_id * 1000) + $index) % 10000000);
            DB::table('patients')->updateOrInsert(
                ['company_id' => $site->company_id, 'document_type' => 'dni', 'document_number' => $document],
                [
                    'site_id' => $site->id, 'created_by' => $userId,
                    'first_names' => self::FIRST_NAMES[($index - 1) % count(self::FIRST_NAMES)],
                    'last_names' => self::LAST_NAMES[(int) floor(($index - 1) / count(self::FIRST_NAMES)) % count(self::LAST_NAMES)],
                    'birth_date' => sprintf('%d-%02d-%02d', 1972 + ($index % 31), 1 + ($index % 12), 1 + ($index % 27)),
                    'sex' => $index % 2 === 0 ? 'female' : 'male', 'phone' => '9'.sprintf('%08d', 10000000 + $index),
                    'email' => sprintf('paciente%02d@example.test', $index), 'address' => 'Dirección de prueba '.$index.', Huancayo',
                    'patient_type' => $isContractor ? 'contractor' : 'employee',
                    'contractor' => $isContractor ? $catalog['contractorNames'][($index - 1) % $catalog['contractorNames']->count()] : null,
                    'work_area' => $catalog['areaNames'][($index - 1) % $catalog['areaNames']->count()],
                    'job_title' => $catalog['jobNames'][($index - 1) % $catalog['jobNames']->count()],
                    'employee_code' => sprintf('TRAB-%04d', $index), 'emergency_name' => 'Contacto de emergencia '.$index,
                    'emergency_relationship' => self::RELATIONSHIPS[($index - 1) % count(self::RELATIONSHIPS)],
                    'emergency_phone' => '9'.sprintf('%08d', 20000000 + $index),
                    'allergy_status' => $allergyReported ? 'reported' : 'denies',
                    'allergies' => $allergyReported ? ($index % 2 === 0 ? 'Alergia a los AINE' : 'Alergia a la penicilina') : null,
                    'medical_history' => $index % 7 === 0 ? 'Antecedente de hipertensión arterial controlada.' : null,
                    'active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]
            );
        }
    }
}
