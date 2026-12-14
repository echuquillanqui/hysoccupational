<?php

namespace App\Http\Controllers;

use App\Models\ManagementReport;
use App\Models\User;
use App\Support\DateRange;
use App\Support\ManagementPivot;
use App\Support\WorkSite;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return Renderable
     */
    public function index(Request $request, ManagementPivot $pivot)
    {
        if (! $request->user()->hasPermission('dashboard.view')) {
            return view('home-access');
        }

        $data = $this->report($request);
        $data['managementReports'] = ManagementReport::query()->whereNotNull('published_at')->latest('published_at')->get()
            ->map(fn (ManagementReport $report) => ['report' => $report, 'result' => $pivot->run($report->definition, $request->user())]);

        return view('home', $data);
    }

    public function export(Request $request, string $format)
    {
        $report = $this->report($request);

        if ($format === 'pdf') {
            return Pdf::loadView('reports.sig', $report)->setPaper('a4', 'landscape')->download('sig-gerencial.pdf');
        }

        return response()->streamDownload(function () use ($report) {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('SIG gerencial');
            $rows = [['Indicador', 'Valor'],
                ['Órdenes registradas', $report['kpis']['orders']], ['Atenciones finalizadas', $report['kpis']['completed']],
                ['Tasa de resolución', $report['kpis']['completion_rate'].'%'], ['Atenciones pendientes', $report['kpis']['pending']],
                ['Órdenes anuladas', $report['kpis']['cancelled']], ['Pacientes nuevos', $report['kpis']['patients']],
                ['Registros clínicos', $report['kpis']['clinical']], ['Recetas emitidas', $report['kpis']['prescriptions']],
                ['Recetas dispensadas', $report['kpis']['dispensed']], ['Tasa de dispensación', $report['kpis']['dispensing_rate'].'%'],
                ['Unidades entregadas', $report['kpis']['units']], ['Medicamentos con stock crítico', $report['kpis']['critical_stock']],
                ['Valor de farmacia', $report['kpis']['pharmacy_value']], ['Atenciones valorizadas', $report['kpis']['valuation']],
                ['Atenciones sin valorizar', $report['kpis']['unvalued']], [], ['Día', 'Órdenes', 'Finalizadas']];
            foreach ($report['trend'] as $row) {
                $rows[] = [$row['label'], $row['orders'], $row['completed']];
            }
            $sheet->fromArray($rows);
            $sheet->getStyle('A1:B1')->getFont()->setBold(true);
            $sheet->getColumnDimension('A')->setWidth(38);
            $sheet->getColumnDimension('B')->setWidth(20);
            $sheet->getColumnDimension('C')->setWidth(20);
            $sheet->freezePane('A2');
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'sig-gerencial.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function report(Request $request): array
    {
        $validated = $request->validate(['months' => 'nullable|integer|in:3,6,12']);
        $months = (int) ($validated['months'] ?? 6);
        $dates = DateRange::fromRequest($request, 'month');
        $lastMonth = ($dates->to ?? now('America/Lima')->toImmutable())->startOfMonth();
        $firstMonth = $dates->from?->startOfMonth() ?? $lastMonth->subMonths($months - 1);
        if ($lastMonth->greaterThanOrEqualTo($firstMonth->addMonths(120))) {
            throw ValidationException::withMessages(['from' => 'Selecciona un rango de hasta 120 meses para el gráfico.']);
        }
        $rows = [];
        $site = WorkSite::current($request);
        $accounts = User::query();
        if ($site) {
            $accounts->whereHas('sites', fn ($sites) => $sites->where('sites.id', $site->id));
        } elseif (! $request->user()->is_system_admin) {
            $accounts->whereRaw('1 = 0');
        }

        $dates->apply($accounts, 'created_at');

        for ($month = $firstMonth; $month->lessThanOrEqualTo($lastMonth); $month = $month->addMonth()) {
            $rows[] = [
                'month' => $month->format('Y-m'),
                'count' => (clone $accounts)
                    ->where('created_at', '>=', $month->setTimezone(config('app.timezone')))
                    ->where('created_at', '<', $month->addMonth()->setTimezone(config('app.timezone')))
                    ->count(),
            ];
        }

        $siteId = $site?->id;
        $orders = DB::table('attention_orders as o')->when($siteId, fn ($query) => $query->where('o.site_id', $siteId));
        $dates->apply($orders, 'o.attention_date', dateOnly: true);
        $activeOrders = (clone $orders)->whereNull('o.deleted_at');
        $orderTotal = (clone $activeOrders)->count();
        $completedOrders = (clone $activeOrders)->whereNotNull('o.completed_at')->count();
        $pendingOrders = $orderTotal - $completedOrders;
        $cancelledOrders = (clone $orders)->whereNotNull('o.deleted_at')->count();

        $patients = DB::table('patients')->when($siteId, fn ($query) => $query->where('company_id', DB::table('sites')->where('id', $siteId)->value('company_id')));
        $dates->apply($patients, 'created_at');

        $clinical = DB::table('clinical_entries as e')->join('attention_orders as o', 'o.id', '=', 'e.attention_order_id')
            ->whereNull('e.deleted_at')->where('e.is_draft', false)->whereNull('o.deleted_at')
            ->when($siteId, fn ($query) => $query->where('o.site_id', $siteId));
        $dates->apply($clinical, 'e.occurred_at');

        $prescriptions = DB::table('prescriptions as r')->join('attention_orders as o', 'o.id', '=', 'r.attention_order_id')
            ->whereNull('o.deleted_at')->whereNull('r.reversed_at')->when($siteId, fn ($query) => $query->where('o.site_id', $siteId));
        $dates->apply($prescriptions, 'r.created_at');
        $prescriptionTotal = (clone $prescriptions)->count();
        $dispensed = (clone $prescriptions)->whereNotNull('r.dispensed_at')->count();

        $movements = DB::table('medication_movements as m')->join('medications as med', 'med.id', '=', 'm.medication_id')
            ->when($siteId, fn ($query) => $query->where('med.site_id', $siteId));
        $dates->apply($movements, 'm.occurred_on', dateOnly: true);
        $pharmacy = (clone $movements)->selectRaw("SUM(CASE WHEN m.type='salida' THEN m.quantity WHEN m.type='entrada' AND m.prescription_id IS NOT NULL THEN -m.quantity ELSE 0 END) as units,
            SUM(CASE WHEN m.type='salida' THEN m.quantity * COALESCE(m.delivery_unit_cost,0) WHEN m.type='entrada' AND m.prescription_id IS NOT NULL THEN -m.quantity * COALESCE(m.delivery_unit_cost,0) ELSE 0 END) as value")->first();
        $criticalStock = DB::table('medications')->where('active', true)->whereColumn('stock', '<=', 'minimum_stock')
            ->when($siteId, fn ($query) => $query->where('site_id', $siteId))->count();

        $valuations = DB::table('attention_valuations as v')->join('attention_orders as o', 'o.id', '=', 'v.attention_order_id')
            ->whereNull('o.deleted_at')->when($siteId, fn ($query) => $query->where('o.site_id', $siteId));
        $dates->apply($valuations, 'o.attention_date', dateOnly: true);

        $trendSource = (clone $orders)->select('o.attention_date', 'o.completed_at', 'o.deleted_at')->get()->groupBy('attention_date');
        $trend = [];
        if ($dates->from && $dates->to) {
            for ($day = $dates->from; $day->lessThanOrEqualTo($dates->to); $day = $day->addDay()) {
                $dayRows = $trendSource->get($day->toDateString(), collect());
                $trend[] = ['label' => $day->format('d/m'), 'orders' => $dayRows->whereNull('deleted_at')->count(),
                    'completed' => $dayRows->whereNull('deleted_at')->whereNotNull('completed_at')->count()];
            }
        }

        $affiliations = (clone $activeOrders)->groupBy('o.affiliation')->orderByDesc('total')
            ->selectRaw('o.affiliation as label, count(*) as total')->get()->map(fn ($row) => [
                'label' => ['kolpa' => 'KOLPA', 'contractor' => 'Contratista'][$row->label] ?? ucfirst($row->label), 'value' => (int) $row->total,
            ])->values();
        $areas = (clone $activeOrders)->leftJoin('work_areas as a', 'a.id', '=', 'o.work_area_id')->groupBy('a.id', 'a.name')
            ->orderByDesc('total')->limit(7)->selectRaw("COALESCE(a.name,'Sin área') as label, count(*) as total")->get()
            ->map(fn ($row) => ['label' => $row->label, 'value' => (int) $row->total]);
        $diagnoses = (clone $clinical)->join('clinical_diagnoses as d', 'd.clinical_entry_id', '=', 'e.id')
            ->join('cie10_codes as c', 'c.id', '=', 'd.cie10_code_id')->groupBy('c.id', 'c.code', 'c.description')
            ->orderByDesc('total')->limit(7)->selectRaw('c.code, c.description, count(*) as total')->get()
            ->map(fn ($row) => ['label' => $row->code.' · '.$row->description, 'value' => (int) $row->total]);
        $unvalued = (clone $activeOrders)->leftJoin('attention_valuations as v', 'v.attention_order_id', '=', 'o.id')
            ->whereNotNull('o.completed_at')->whereNull('v.attention_order_id')->count();

        return [
            'months' => $months,
            'rows' => $rows,
            'periodTotal' => array_sum(array_column($rows, 'count')),
            'totalAccounts' => $accounts->count(),
            'workSite' => $site,
            'dates' => $dates,
            'kpis' => [
                'orders' => $orderTotal, 'completed' => $completedOrders, 'pending' => $pendingOrders,
                'cancelled' => $cancelledOrders, 'patients' => $patients->count(), 'clinical' => $clinical->count(),
                'completion_rate' => $orderTotal ? round($completedOrders * 100 / $orderTotal, 1) : 0,
                'prescriptions' => $prescriptionTotal, 'dispensed' => $dispensed,
                'dispensing_rate' => $prescriptionTotal ? round($dispensed * 100 / $prescriptionTotal, 1) : 0,
                'units' => (int) ($pharmacy->units ?? 0), 'pharmacy_value' => (float) ($pharmacy->value ?? 0),
                'critical_stock' => $criticalStock, 'valuation' => (float) $valuations->sum('v.amount'), 'unvalued' => $unvalued,
            ],
            'trend' => $trend, 'affiliations' => $affiliations, 'areas' => $areas, 'diagnoses' => $diagnoses,
        ];
    }
}
