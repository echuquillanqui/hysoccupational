<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EquipmentSupportSeeder extends Seeder
{
    private const CATEGORIES = [
        'Computadora', 'Laptop', 'Impresora', 'Monitor', 'Redes y comunicaciones',
        'Equipo médico', 'Equipo de laboratorio', 'Mobiliario técnico', 'Otro',
    ];

    private const TYPES = [
        ['Falla de hardware', 'Daño o funcionamiento anormal de componentes físicos.'],
        ['Falla de software', 'Errores de sistema operativo, aplicaciones o configuración.'],
        ['Mantenimiento preventivo', 'Limpieza, revisión y mantenimiento programado.'],
        ['Mantenimiento correctivo', 'Reparación necesaria después de una avería.'],
        ['Problema de red', 'Fallas de conectividad, cableado o acceso a servicios.'],
        ['Equipo médico', 'Incidencias en equipos médicos o asistenciales.'],
        ['Impresoras y periféricos', 'Incidencias de impresión, escaneo o periféricos.'],
        ['Otro', 'Incidencia no comprendida en las categorías anteriores.'],
    ];

    public function run(): void
    {
        $now = now();
        foreach (DB::table('companies')->pluck('id') as $companyId) {
            foreach (self::CATEGORIES as $name) {
                DB::table('equipment_categories')->upsert([[
                    'company_id' => $companyId, 'name' => $name, 'normalized_name' => Str::lower($name),
                    'active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]], ['company_id', 'normalized_name'], ['name', 'active', 'updated_at']);
            }
            foreach (self::TYPES as [$name, $description]) {
                DB::table('equipment_case_types')->upsert([[
                    'company_id' => $companyId, 'name' => $name, 'normalized_name' => Str::lower($name),
                    'description' => $description, 'active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]], ['company_id', 'normalized_name'], ['name', 'description', 'active', 'updated_at']);
            }
        }

        $grants = [
            'Administrador' => array_values(Role::MATRIX['Equipos y averías']),
            'Logística' => array_values(Role::MATRIX['Equipos y averías']),
            'Seguridad y salud ocupacional' => [
                'equipment-support.view', 'equipment-support.report', 'equipment-support.comment', 'equipment-support.export',
            ],
        ];
        foreach ($grants as $name => $permissions) {
            $role = Role::where('name', $name)->first();
            if ($role) {
                $role->forceFill(['permissions' => array_values(array_unique([...$role->permissions, ...$permissions]))])->save();
            }
        }
    }
}
