<?php

namespace Database\Seeders;

use App\Support\LaborCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LaborCatalogSeeder extends Seeder
{
    private const CONTRACTORS = [
        'Andes Servicios Generales SAC', 'Consorcio Minero del Centro', 'Contratistas del Mantaro SAC',
        'Corporación Industrial Junín', 'Ecoservicios Integrales EIRL', 'Electromecánica Andina SAC',
        'Geotecnia y Perforaciones SAC', 'Logística Central del Perú', 'Mantenimiento Técnico Integral SAC',
        'Obras Civiles Huanca SAC', 'Operaciones Mineras del Valle', 'Protección y Seguridad Integral',
        'Servicios Ambientales Wanka', 'Transportes Sierra Azul SAC', 'Vialtec Contratistas Generales',
    ];

    private const JOBS = [
        'Administrador', 'Almacenero', 'Ayudante general', 'Conductor', 'Electricista', 'Enfermero ocupacional',
        'Ingeniero de seguridad', 'Mecánico de mantenimiento', 'Operador de maquinaria pesada', 'Perforista',
        'Soldador', 'Supervisor de operaciones', 'Técnico ambiental', 'Técnico de laboratorio', 'Vigilante',
    ];

    private const AREAS = [
        'Administración', 'Almacén y logística', 'Mantenimiento', 'Medio ambiente', 'Operaciones',
        'Planta', 'Proyectos', 'Recursos humanos', 'Seguridad y salud ocupacional', 'Transporte',
    ];

    public function run(): void
    {
        $siteId = env('DEMO_SEED_SITE_ID');
        $site = DB::table('sites')->when($siteId, fn ($query) => $query->where('id', $siteId))->orderBy('id')->first();
        if (! $site) {
            throw new RuntimeException('Crea una sede o indica una válida mediante DEMO_SEED_SITE_ID.');
        }

        foreach ([LaborCatalog::CONTRACTORS => self::CONTRACTORS, LaborCatalog::JOBS => self::JOBS, LaborCatalog::AREAS => self::AREAS] as $table => $names) {
            foreach ($names as $name) {
                LaborCatalog::remember($table, $site->company_id, $name);
            }
        }
    }
}
