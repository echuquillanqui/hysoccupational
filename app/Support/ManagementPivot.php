<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ManagementPivot
{
    public const CHARTS = ['bar' => 'Barras', 'line' => 'Líneas', 'doughnut' => 'Circular'];

    public function catalog(): array
    {
        return [
            'diagnoses' => ['label' => 'Diagnósticos CIE-10', 'dimensions' => $this->dimensions(['diagnosis', 'site', 'contractor', 'area', 'job', 'care_type', 'month']),
                'metrics' => ['records' => 'Diagnósticos registrados', 'attentions' => 'Atenciones únicas', 'patients' => 'Pacientes únicos']],
            'attentions' => ['label' => 'Atenciones', 'dimensions' => $this->dimensions(['site', 'contractor', 'area', 'job', 'care_type', 'month']),
                'metrics' => ['records' => 'Órdenes registradas', 'completed' => 'Atenciones finalizadas', 'patients' => 'Pacientes únicos']],
            'medications' => ['label' => 'Medicamentos entregados', 'dimensions' => $this->dimensions(['medication', 'site', 'contractor', 'care_type', 'month']),
                'metrics' => ['units' => 'Unidades entregadas', 'cost' => 'Costo total sin IGV', 'patients' => 'Pacientes únicos']],
        ];
    }

    public function validate(array $input): array
    {
        $catalog = $this->catalog();
        $source = $input['source'] ?? 'diagnoses';
        $dimensions = array_keys($catalog[$source]['dimensions'] ?? []);
        $metrics = array_keys($catalog[$source]['metrics'] ?? []);

        return validator($input, [
            'source' => ['required', Rule::in(array_keys($catalog))],
            'dimension' => ['required', Rule::in($dimensions)],
            'metric' => ['required', Rule::in($metrics)],
            'chart_type' => ['required', Rule::in(array_keys(self::CHARTS))],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'care_type' => ['nullable', Rule::in(['emergency', 'urgency', 'consultation', 'accident'])],
            'limit' => ['required', 'integer', Rule::in([5, 10, 20, 50])],
        ])->validate();
    }

    public function run(array $definition, User $user): array
    {
        $definition = $this->validate($definition);
        [$query, $dateColumn] = $this->base($definition['source']);
        $sites = WorkSite::current(request()) ? [WorkSite::current(request())->id] : WorkSite::available($user)->pluck('sites.id')->all();
        if (! $sites) {
            return ['rows' => collect(), 'total' => 0, 'metric_label' => $this->catalog()[$definition['source']]['metrics'][$definition['metric']]];
        }
        $query->whereIn('s.id', $sites);
        if ($definition['date_from'] ?? null) {
            $query->where($dateColumn, '>=', $definition['date_from']);
        }
        if ($definition['date_to'] ?? null) {
            $query->where($dateColumn, '<=', $definition['date_to']);
        }
        if ($definition['care_type'] ?? null) {
            $query->where('o.care_type', $definition['care_type']);
        }

        $dimension = $this->dimensionExpression($definition['dimension'], $definition['source']);
        $metric = $this->metricExpression($definition['source'], $definition['metric']);
        $query->selectRaw("$dimension as label, $metric as value")->groupByRaw($dimension);
        $definition['dimension'] === 'month' ? $query->orderBy('label') : $query->orderByDesc('value');
        $rows = $query->limit((int) $definition['limit'])->get()
            ->map(fn ($row) => ['label' => (string) ($row->label ?: 'Sin información'), 'value' => round((float) $row->value, 2)])->values();

        return ['rows' => $rows, 'total' => round((float) $rows->sum('value'), 2),
            'metric_label' => $this->catalog()[$definition['source']]['metrics'][$definition['metric']]];
    }

    private function base(string $source): array
    {
        if ($source === 'diagnoses') {
            return [DB::table('clinical_diagnoses as d')->join('clinical_entries as e', 'e.id', '=', 'd.clinical_entry_id')
                ->join('cie10_codes as c', 'c.id', '=', 'd.cie10_code_id')->join('attention_orders as o', 'o.id', '=', 'e.attention_order_id')
                ->join('patients as p', 'p.id', '=', 'o.patient_id')->join('sites as s', 's.id', '=', 'o.site_id')->join('companies as co', 'co.id', '=', 's.company_id')
                ->leftJoin('contractors as ct', 'ct.id', '=', 'o.contractor_id')->leftJoin('work_areas as a', 'a.id', '=', 'o.work_area_id')
                ->leftJoin('job_positions as j', 'j.id', '=', 'o.job_position_id')->whereNull('o.deleted_at')->whereNull('e.deleted_at')->where('e.is_draft', false), 'o.attention_date'];
        }
        if ($source === 'medications') {
            return [DB::table('medication_movements as m')->join('medications as med', 'med.id', '=', 'm.medication_id')
                ->join('sites as s', 's.id', '=', 'med.site_id')->join('companies as co', 'co.id', '=', 's.company_id')
                ->leftJoin('prescriptions as r', 'r.id', '=', 'm.prescription_id')->leftJoin('attention_orders as o', 'o.id', '=', 'r.attention_order_id')
                ->leftJoin('patients as p', 'p.id', '=', 'o.patient_id')->leftJoin('contractors as ct', 'ct.id', '=', 'o.contractor_id'), 'm.occurred_on'];
        }

        return [DB::table('attention_orders as o')->join('patients as p', 'p.id', '=', 'o.patient_id')->join('sites as s', 's.id', '=', 'o.site_id')
            ->join('companies as co', 'co.id', '=', 's.company_id')->leftJoin('contractors as ct', 'ct.id', '=', 'o.contractor_id')
            ->leftJoin('work_areas as a', 'a.id', '=', 'o.work_area_id')->leftJoin('job_positions as j', 'j.id', '=', 'o.job_position_id')->whereNull('o.deleted_at'), 'o.attention_date'];
    }

    private function dimensions(array $keys): array
    {
        $labels = ['diagnosis' => 'Diagnóstico CIE-10', 'medication' => 'Medicamento', 'site' => 'Sede', 'contractor' => 'Contrata',
            'area' => 'Área', 'job' => 'Puesto', 'care_type' => 'Tipo de atención', 'month' => 'Mes'];

        return array_intersect_key($labels, array_flip($keys));
    }

    private function dimensionExpression(string $dimension, string $source): string
    {
        $mysql = DB::connection()->getDriverName() === 'mysql';

        return match ($dimension) {
            'diagnosis' => $mysql ? "CONCAT(c.code, ' · ', c.description)" : "c.code || ' · ' || c.description",
            'medication' => $mysql ? "CONCAT(med.description, ' · ', med.presentation)" : "med.description || ' · ' || med.presentation",
            'site' => $mysql ? "CONCAT(co.legal_name, ' · ', s.name)" : "co.legal_name || ' · ' || s.name",
            'contractor' => "COALESCE(ct.name, 'Personal propio / sin contrata')",
            'area' => "COALESCE(a.name, 'Sin área')", 'job' => "COALESCE(j.name, 'Sin puesto')",
            'care_type' => "CASE o.care_type WHEN 'emergency' THEN 'Emergencia' WHEN 'urgency' THEN 'Urgencia' WHEN 'consultation' THEN 'Consulta' WHEN 'accident' THEN 'Accidente' ELSE 'Sin tipo' END",
            'month' => $mysql ? 'DATE_FORMAT('.$this->dateAlias($source).", '%Y-%m')" : "strftime('%Y-%m', ".$this->dateAlias($source).')',
        };
    }

    private function dateAlias(string $source): string
    {
        return $source === 'medications' ? 'm.occurred_on' : 'o.attention_date';
    }

    private function metricExpression(string $source, string $metric): string
    {
        if ($source === 'medications') {
            return match ($metric) {
                'units' => "SUM(CASE WHEN m.type='salida' THEN m.quantity WHEN m.type='entrada' AND m.prescription_id IS NOT NULL THEN -m.quantity ELSE 0 END)",
                'cost' => "SUM(CASE WHEN m.type='salida' THEN m.quantity * COALESCE(m.delivery_unit_cost,0) WHEN m.type='entrada' AND m.prescription_id IS NOT NULL THEN -m.quantity * COALESCE(m.delivery_unit_cost,0) ELSE 0 END)",
                default => 'COUNT(DISTINCT o.patient_id)',
            };
        }

        return match ($metric) {
            'attentions' => 'COUNT(DISTINCT o.id)', 'patients' => 'COUNT(DISTINCT o.patient_id)',
            'completed' => 'SUM(CASE WHEN o.completed_at IS NOT NULL THEN 1 ELSE 0 END)', default => 'COUNT(*)',
        };
    }
}
