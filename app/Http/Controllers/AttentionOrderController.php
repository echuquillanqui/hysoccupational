<?php

namespace App\Http\Controllers;

use App\Models\ActionAuthorization;
use App\Models\Patient;
use App\Models\ClinicalEntry;
use App\Support\LaborCatalog;
use App\Support\WorkSite;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AttentionOrderController extends Controller
{
    public const CARE_TYPES = ['emergency'=>'EMERGENCIA','urgency'=>'URGENCIA','consultation'=>'CONSULTA','accident'=>'ACCIDENTE'];

    public function index(Request $request)
    {
        $site = WorkSite::current($request);
        $type = $request->validate(['type'=>['nullable',Rule::in(array_keys(self::CARE_TYPES))]])['type'] ?? '';
        $dates = DateRange::fromRequest($request, 'date');
        $orders = $site ? $dates->apply($this->orders($site->id)->when($type,fn($q)=>$q->where('o.care_type',$type)), 'o.attention_date', dateOnly: true)
            ->orderByDesc('o.attention_date')->orderByDesc('o.id')->paginate(20)->withQueryString() : null;
        $authorizations = $orders ? $this->activeAuthorizations($request, $orders->pluck('id')) : collect();

        return view('attention-orders.index', compact('site', 'orders', 'dates', 'authorizations', 'type'));
    }

    public function export(Request $request)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 403);
        $type = $request->validate(['type' => ['nullable', Rule::in(array_keys(self::CARE_TYPES))]])['type'] ?? '';
        $dates = DateRange::fromRequest($request, 'date');
        $rows = $dates->apply($this->orders($site->id)->when($type, fn ($query) => $query->where('o.care_type', $type)),
            'o.attention_date', dateOnly: true)->orderByDesc('o.attention_date')->orderByDesc('o.id')->get();

        return response()->streamDownload(function () use ($rows, $type, $dates) {
            $book = new Spreadsheet;
            try {
                if ($type !== '') {
                    $this->writeOrdersSheet($book->getActiveSheet(), self::CARE_TYPES[$type], $rows);
                } else {
                    foreach (array_keys(self::CARE_TYPES) as $index => $careType) {
                        $sheet = $index === 0 ? $book->getActiveSheet() : $book->createSheet();
                        $this->writeOrdersSheet($sheet, self::CARE_TYPES[$careType], $rows->where('care_type', $careType)->values());
                    }
                    $summary = $book->createSheet();
                    $summary->setTitle('GLOBAL');
                    $summary->fromArray([['RESUMEN GLOBAL'], ['Periodo', $this->exportPeriod($dates)], [], ['Tipo de atención', 'Total']]);
                    foreach (self::CARE_TYPES as $careType => $label) {
                        $summary->fromArray([[$label, $rows->where('care_type', $careType)->count()]], null, 'A'.($summary->getHighestRow() + 1));
                    }
                    $summary->fromArray([['TOTAL GENERAL', $rows->count()]], null, 'A'.($summary->getHighestRow() + 1));
                    $summary->getStyle('A1:B1')->getFont()->setBold(true);
                    $summary->getStyle('A4:B4')->getFont()->setBold(true);
                    $summary->getStyle('A'.$summary->getHighestRow().':B'.$summary->getHighestRow())->getFont()->setBold(true);
                    $summary->getColumnDimension('A')->setWidth(28);
                    $summary->getColumnDimension('B')->setWidth(18);
                }
                $book->setActiveSheetIndex(0);
                (new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, 'ordenes-atencion.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function writeOrdersSheet($sheet, string $title, $rows): void
    {
        $headers = ['Orden', 'Paciente', 'Documento', 'Tipo de atención', 'Vínculo', 'Área', 'Puesto', 'Motivo', 'Fecha de atención', 'Registrado por', 'Fecha de registro'];
        $sheet->setTitle($title);
        $sheet->fromArray($headers);
        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
        foreach ($rows as $index => $order) {
            $sheet->fromArray([[
                sprintf('OA-%06d', $order->id), $order->last_names.', '.$order->first_names, $order->document_number,
                self::CARE_TYPES[$order->care_type] ?? $order->care_type, $order->affiliation === 'kolpa' ? 'KOLPA' : $order->contractor,
                $order->work_area, $order->job_title, $order->reason,
                CarbonImmutable::parse($order->attention_date)->format('d/m/Y'), $order->responsible,
                CarbonImmutable::parse($order->created_at, 'UTC')->setTimezone('America/Lima')->format('d/m/Y H:i'),
            ]], null, 'A'.($index + 2));
        }
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:K'.max(1, $sheet->getHighestRow()));
        foreach (range(1, count($headers)) as $column) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setWidth(22);
        }
    }

    private function exportPeriod(DateRange $dates): string
    {
        return $dates->from
            ? ($dates->from->equalTo($dates->to) ? $dates->from->format('d/m/Y') : $dates->from->format('d/m/Y').' - '.$dates->to->format('d/m/Y'))
            : 'Todas las fechas';
    }

    public function form(Request $request)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 403);
        $values = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'patient' => ['nullable', 'integer']]);
        $search = trim($values['q'] ?? '');
        $scope = Patient::where('company_id', $site->company_id)->where('active', true);
        $patientId = session()->getOldInput('patient_id', $values['patient'] ?? null);
        $patient = is_scalar($patientId) ? (clone $scope)->find($patientId) : null;
        $matches = $search !== '' ? $this->matches($scope, $search)->get() : collect();

        return view('attention-orders.form', compact('site', 'patient', 'search', 'matches') + LaborCatalog::names($site->company_id));
    }

    public function search(Request $request)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 403);
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $patients = $this->matches(Patient::where('company_id', $site->company_id)->where('active', true), $data['q'])
            ->get(['id', 'first_names', 'last_names', 'document_number'])
            ->map(fn (Patient $patient) => [
                'id' => $patient->id,
                'name' => $patient->last_names.', '.$patient->first_names,
                'document' => $patient->document_number,
                'url' => route('attention-orders.create', ['patient' => $patient->id]),
            ]);

        return response()->json($patients)->header('Cache-Control', 'private, no-store');
    }

    public function addCatalogItem(Request $request)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 403);
        $data = $request->validate([
            'site_id' => ['required', 'integer', Rule::in([$site->id])],
            'kind' => ['required', Rule::in(['contractor', 'area', 'position'])],
            'name' => ['required', 'string', $request->input('kind') === 'contractor' ? 'max:180' : 'max:120'],
        ], ['name.required' => 'Escribe un nombre para guardar la opción.']);
        $table = match ($data['kind']) {
            'contractor' => LaborCatalog::CONTRACTORS,
            'area' => LaborCatalog::AREAS,
            'position' => LaborCatalog::JOBS,
        };
        $item = LaborCatalog::remember($table, $site->company_id, $data['name']);
        abort_unless($item, 422);

        return response()->json(['name' => $item->name]);
    }

    private function matches($scope, string $search)
    {
        foreach (preg_split('/\s+/', trim($search)) as $term) {
            $pattern = '%'.$term.'%';
            $scope->where(fn ($q) => $q->where('document_number', 'like', $pattern)
                ->orWhere('first_names', 'like', $pattern)->orWhere('last_names', 'like', $pattern));
        }

        return $scope->orderBy('last_names')->orderBy('first_names')->orderBy('id')->limit(20);
    }

    public function edit(Request $request, int $order)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 404);
        $record = $this->orders($site->id)->where('o.id', $order)->first();
        abort_unless($record, 404);
        $patient = Patient::where('company_id', $site->company_id)->findOrFail($record->patient_id);

        return view('attention-orders.form', compact('site', 'patient', 'record') + LaborCatalog::names($site->company_id));
    }

    public function store(Request $request, ?int $order = null)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 403);
        if ($order !== null) {
            abort_unless($this->editableOrder($site->id, $order)->exists(), 404);
        }
        $data = $request->validate([
            'site_id' => ['required', 'integer', Rule::in([$site->id])],
            'patient_id' => $order === null
                ? ['required', 'integer', Rule::exists('patients', 'id')->where('company_id', $site->company_id)->where('active', true)]
                : ['prohibited'],
            'attention_date' => ['prohibited'],
            'care_type' => ['required', Rule::in(array_keys(self::CARE_TYPES))],
            'affiliation' => ['required', Rule::in(['kolpa', 'contractor'])],
            'contractor' => ['nullable', 'required_if:affiliation,contractor', 'string', 'max:180'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'work_area' => ['nullable', 'string', 'max:120'],
            'reason' => ['nullable', 'string', 'max:500'],
        ], [
            'site_id.in' => 'La sede de trabajo cambió. Vuelve a abrir la orden.',
            'patient_id.exists' => 'Selecciona un paciente activo de la sede de trabajo.',
            'contractor.required_if' => 'Indica la contrata del paciente.',
        ]);

        $id = DB::transaction(function () use ($site, $request, $data, $order) {
            if ($order !== null) {
                abort_unless($this->editableOrder($site->id, $order)->lockForUpdate()->first(), 404);
            } else {
                $patient = Patient::where('company_id', $site->company_id)->where('active', true)->lockForUpdate()->find($data['patient_id']);
                if (!$patient) {
                    throw ValidationException::withMessages(['patient_id' => 'El paciente ya no está disponible en esta sede.']);
                }
                $registeredAt = now()->toImmutable();
                $attentionDate = $registeredAt->setTimezone('America/Lima')->toDateString();
                $this->ensureFirstOrderOfDay($patient->id, $attentionDate);
            }
            $contractor = $data['affiliation'] === 'contractor'
                ? LaborCatalog::remember(LaborCatalog::CONTRACTORS, $site->company_id, $data['contractor']) : null;
            $job = LaborCatalog::remember(LaborCatalog::JOBS, $site->company_id, $data['job_title'] ?? null);
            $area = LaborCatalog::remember(LaborCatalog::AREAS, $site->company_id, $data['work_area'] ?? null);

            $fields = [
                'affiliation' => $data['affiliation'], 'contractor_id' => $contractor?->id, 'job_position_id' => $job?->id,
                'work_area_id' => $area?->id,
                'care_type' => $data['care_type'], 'reason' => $data['reason'] ?? null, 'updated_at' => now(),
            ];
            if ($order !== null) {
                $this->editableOrder($site->id, $order)->update($fields);

                return $order;
            }

            $id = DB::table('attention_orders')->insertGetId($fields + [
                'site_id' => $site->id, 'patient_id' => $patient->id, 'created_by' => $request->user()->id, 'created_at' => $registeredAt,
                'attention_date' => $attentionDate,
            ]);
            $clinical = new ClinicalEntry($patient->only(['medical_history', 'allergy_status', 'allergies']) + ['occurred_at' => $registeredAt]);
            $clinical->forceFill(['attention_order_id' => $id, 'created_by' => $request->user()->id, 'is_draft' => true])->save();

            return $id;
        }, 3);

        return redirect()->route('attention-orders.show', $id)
            ->with('status', $order === null ? 'Orden de atención registrada.' : 'Orden de atención actualizada.');
    }

    private function ensureFirstOrderOfDay(int $patient, string $date): void
    {
        $start = \Carbon\CarbonImmutable::parse($date, 'America/Lima')->startOfDay();
        $timezone = config('app.timezone');
        $existing = DB::table('attention_orders')->where('patient_id', $patient)
            ->whereNull('deleted_at')
            ->where(fn ($query) => $query->where('active_attention_date', $date)
                ->orWhere(fn ($legacy) => $legacy->whereNull('attention_date')
                    ->where('created_at', '>=', $start->setTimezone($timezone))
                    ->where('created_at', '<', $start->addDay()->setTimezone($timezone))))
            ->orderBy('id')->lockForUpdate()->first(['id']);

        if ($existing) {
            throw ValidationException::withMessages([
                'patient_id' => sprintf(
                    'Este paciente ya tiene registrada la orden OA-%06d para el %s.',
                    $existing->id,
                    \Carbon\CarbonImmutable::parse($date)->format('d/m/Y'),
                ),
            ]);
        }
    }

    private function editableOrder(int $site, int $order)
    {
        return DB::table('attention_orders')->where('site_id', $site)->where('id', $order)->whereNull('deleted_at');
    }

    public function show(Request $request, int $order)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 404);
        $record = $this->orders($site->id)->where('o.id', $order)->first();
        abort_unless($record, 404);
        $authorization = $this->activeAuthorizations($request, collect([$order]))->get($order);

        return view('attention-orders.show', ['order' => $record, 'site' => $site, 'authorization' => $authorization]);
    }

    private function activeAuthorizations(Request $request, $orders)
    {
        if (!$request->user()->hasPermission('attention-orders.cancel') || $orders->isEmpty()) {
            return collect();
        }

        return ActionAuthorization::where('site_id', WorkSite::current($request)->id)
            ->where('type', ActionAuthorization::ORDER_CANCEL)->where('requested_by', $request->user()->id)
            ->whereIn('attention_order_id', $orders)
            ->where(fn ($query) => $query->where('status', 'pending')
                ->orWhere(fn ($approved) => $approved->where('status', 'approved')->where('code_expires_at', '>', now())))
            ->latest('id')->get()->unique('attention_order_id')->keyBy('attention_order_id');
    }

    private function orders(int $site)
    {
        return DB::table('attention_orders as o')
            ->join('patients as p', 'p.id', '=', 'o.patient_id')
            ->join('users as u', 'u.id', '=', 'o.created_by')
            ->leftJoin('contractors as c', 'c.id', '=', 'o.contractor_id')
            ->leftJoin('job_positions as j', 'j.id', '=', 'o.job_position_id')
            ->leftJoin('work_areas as a', 'a.id', '=', 'o.work_area_id')
            ->where('o.site_id', $site)
            ->whereNull('o.deleted_at')
            ->select('o.*', 'p.first_names', 'p.last_names', 'p.document_number', 'p.document_type',
                'u.name as responsible', 'c.name as contractor', 'j.name as job_title', 'a.name as work_area');
    }
}
