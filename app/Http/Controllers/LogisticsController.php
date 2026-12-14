<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Support\DateRange;
use App\Support\WorkSite;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class LogisticsController extends Controller
{
    private const MEDICATION_HEADERS = ['descripcion', 'presentacion', 'stock_inicial', 'stock_minimo', 'costo_unitario', 'activo'];

    public function index(Request $request)
    {
        $search = trim($request->validate(['q' => ['nullable', 'string', 'max:180']])['q'] ?? '');
        $sites = $this->sites($request)->with('company')->orderBy('name')->get();
        $site = $request->filled('site') ? $sites->firstWhere('id', $request->integer('site')) : $sites->first();
        abort_if($request->filled('site') && ! $site, 403);
        $tab = $this->tab($request);
        $botiquinView = $tab === 'botiquines' && in_array($request->query('botiquin_view'), ['productos', 'implementar', 'historial'], true)
            ? $request->query('botiquin_view') : 'productos';
        $requestMode = $request->query('mode');
        $newRequest = $tab === 'solicitudes' && in_array($requestMode, ['new', 'edit'], true);
        $editingRequest = null;
        if ($tab === 'recepcion') {
            abort_unless($request->user()->hasPermission('logistics.receipt'), 403);
        }
        if ($newRequest) {
            abort_unless($request->user()->hasPermission('logistics.request'), 403);
            if ($requestMode === 'edit') {
                $editingRequest = DB::table('medication_requests')->where('site_id', $site?->id)->where('id', $request->integer('request'))->first();
                abort_unless($editingRequest, 404);
                abort_unless($editingRequest->status === 'draft', 409, 'La solicitud ya fue enviada y no puede editarse.');
                $editingRequest->items = DB::table('medication_request_items')->where('medication_request_id', $editingRequest->id)
                    ->get(['medication_id', 'quantity'])->map(fn ($item) => (array) $item)->all();
            }
        }
        $dates = DateRange::fromRequest($request);
        $rows = collect();
        $catalog = collect();
        $alerts = 0;
        $inventoryType = $tab === 'botiquines' ? 'first_aid' : 'medication';
        $canValueStock = in_array($tab, ['inventario', 'botiquines'], true) && $request->user()->hasPermission('logistics.valuation');
        $inventoryValue = null;
        $receiptDetails = collect();
        $receiptStatus = $request->validate(['receipt_status' => ['nullable', Rule::in(['pending', 'complete', 'all'])]])['receipt_status'] ?? 'pending';
        $contractors = $site ? DB::table('contractors')->where('company_id', $site->company_id)->orderBy('name')->get(['id', 'name']) : collect();

        if ($site) {
            if ($tab === 'botiquines' && $botiquinView === 'implementar') {
                $catalog = DB::table('medications')->where('site_id', $site->id)->where('inventory_type', 'first_aid')
                    ->where('active', true)->orderBy('description')->get(['id', 'code', 'description', 'presentation', 'stock', 'unit_cost']);
            } elseif ($tab === 'botiquines' && $botiquinView === 'historial') {
                $query = DB::table('first_aid_implementations as f')
                    ->join('contractors as c', 'c.id', '=', 'f.contractor_id')
                    ->join('users as u', 'u.id', '=', 'f.user_id')
                    ->join('first_aid_implementation_items as d', 'd.first_aid_implementation_id', '=', 'f.id')
                    ->join('medications as m', 'm.id', '=', 'd.medication_id')
                    ->where('f.site_id', $site->id)
                    ->select('f.id', 'f.implemented_on', 'f.notes', 'f.created_at', 'c.name as contractor', 'u.name as responsible')
                    ->selectRaw('COUNT(d.id) as item_count, SUM(d.quantity) as total_units, SUM(d.quantity * COALESCE(d.unit_cost, 0)) as total_cost')
                    ->groupBy('f.id', 'f.implemented_on', 'f.notes', 'f.created_at', 'c.name', 'u.name')
                    ->orderByDesc('f.implemented_on')->orderByDesc('f.id');
                $rows = $dates->apply($query, 'f.implemented_on', dateOnly: true)->paginate(20)->withQueryString();
                $details = DB::table('first_aid_implementation_items as d')->join('medications as m', 'm.id', '=', 'd.medication_id')
                    ->whereIn('d.first_aid_implementation_id', collect($rows->items())->pluck('id'))
                    ->orderBy('m.description')->get(['d.first_aid_implementation_id', 'd.quantity', 'd.unit_cost', 'm.description', 'm.presentation'])
                    ->groupBy('first_aid_implementation_id');
                $rows->getCollection()->each(fn ($row) => $row->items = $details->get($row->id, collect()));
            } elseif (! $newRequest) {
                $query = in_array($tab, ['solicitudes', 'recepcion'], true) ? $this->requests($site) : $this->reportQuery($site, $tab, $canValueStock);
                if ($tab === 'recepcion' && $receiptStatus !== 'all') {
                    $operator = $receiptStatus === 'complete' ? '>=' : '<';
                    $query->whereRaw("(SELECT COALESCE(SUM(received_quantity),0) FROM medication_request_items WHERE medication_request_id = r.id) $operator (SELECT COALESCE(SUM(COALESCE(dispatched_quantity, quantity)),0) FROM medication_request_items WHERE medication_request_id = r.id)");
                }
                if ($tab === 'recepcion') {
                    $query->whereIn('r.status', ['dispatched', 'received']);
                }
                if (in_array($tab, ['inventario', 'botiquines'], true) && $search !== '') {
                    $query->where('description', 'like', '%'.$search.'%');
                }
                if ($canValueStock) {
                    $inventoryValue = DB::table('medications')->where('site_id', $site->id)->where('inventory_type', $inventoryType)
                        ->selectRaw('SUM(unit_cost * stock) AS total, COUNT(CASE WHEN unit_cost IS NULL AND stock > 0 THEN 1 END) AS unpriced')
                        ->first();
                }
                $rows = $this->applyDates($query, $tab, $dates)->paginate(20)->withQueryString();
                if ($tab === 'recepcion') {
                    $receiptDetails = DB::table('medication_request_items as d')->join('medications as m', 'm.id', '=', 'd.medication_id')
                        ->whereIn('d.medication_request_id', collect($rows->items())->pluck('id'))->orderBy('d.id')
                        ->get(['d.medication_request_id', 'd.quantity', 'd.dispatched_quantity', 'd.dispatch_reason', 'd.received_quantity', 'm.description', 'm.presentation'])
                        ->groupBy('medication_request_id');
                }
            }
            $alerts = DB::table('medications')->where('site_id', $site->id)->where('inventory_type', $inventoryType)->where('active', true)
                ->whereColumn('stock', '<=', 'minimum_stock')->count();
            if ($newRequest) {
                $catalog = DB::table('medications')->where('site_id', $site->id)->where('active', true)
                    ->orderBy('description')->get(['id', 'code', 'description', 'presentation', 'stock', 'minimum_stock']);
            }
        }

        return view('logistics.index', compact('sites', 'site', 'tab', 'rows', 'catalog', 'alerts', 'newRequest', 'editingRequest', 'dates', 'canValueStock', 'inventoryValue', 'search', 'inventoryType', 'contractors', 'botiquinView', 'receiptDetails', 'receiptStatus'));
    }

    public function implementFirstAidKit(Request $request, Site $site)
    {
        $this->authorizeSite($request, $site);
        $data = $request->validate([
            'contractor_id' => ['required', 'integer', Rule::exists('contractors', 'id')->where('company_id', $site->company_id)],
            'implemented_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today('America/Lima')->toDateString()],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.medication_id' => ['required', 'integer', 'distinct', Rule::exists('medications', 'id')->where('site_id', $site->id)->where('inventory_type', 'first_aid')->where('active', true)],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ], [
            'items.required' => 'Selecciona al menos un producto para implementar el botiquín.',
            'items.*.medication_id.distinct' => 'Cada producto solo puede seleccionarse una vez.',
            'items.*.medication_id.exists' => 'Uno de los productos ya no está disponible.',
        ]);

        $implementationId = DB::transaction(function () use ($request, $site, $data) {
            $requested = collect($data['items'])->keyBy(fn ($item) => (int) $item['medication_id']);
            $products = DB::table('medications')->where('site_id', $site->id)->where('inventory_type', 'first_aid')
                ->where('active', true)->whereIn('id', $requested->keys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($products->count() !== $requested->count()) {
                throw ValidationException::withMessages(['items' => 'Algunos productos ya no están disponibles.']);
            }
            $id = DB::table('first_aid_implementations')->insertGetId([
                'site_id' => $site->id, 'contractor_id' => $data['contractor_id'], 'user_id' => $request->user()->id,
                'implemented_on' => $data['implemented_on'], 'notes' => $data['notes'] ?? null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($products as $product) {
                $quantity = (int) $requested[$product->id]['quantity'];
                if ($quantity > $product->stock) {
                    throw ValidationException::withMessages(['items' => "La cantidad de {$product->description} supera el stock disponible ({$product->stock})."]);
                }
                $balance = $product->stock - $quantity;
                DB::table('medications')->where('id', $product->id)->update(['stock' => $balance, 'updated_at' => now()]);
                $movement = DB::table('medication_movements')->insertGetId([
                    'medication_id' => $product->id, 'user_id' => $request->user()->id, 'contractor_id' => $data['contractor_id'],
                    'type' => 'salida', 'quantity' => $quantity, 'stock_after' => $balance,
                    'occurred_on' => $data['implemented_on'], 'reason' => sprintf('Implementación de botiquín IMP-%06d', $id),
                    'delivery_unit_cost' => $product->unit_cost, 'created_at' => now(),
                ]);
                DB::table('first_aid_implementation_items')->insert([
                    'first_aid_implementation_id' => $id, 'medication_id' => $product->id,
                    'medication_movement_id' => $movement, 'quantity' => $quantity, 'unit_cost' => $product->unit_cost,
                ]);
            }

            return $id;
        }, 3);

        return redirect()->route('logistics.index', ['site' => $site->id, 'tab' => 'botiquines', 'botiquin_view' => 'historial'])
            ->with('status', sprintf('Implementación IMP-%06d registrada y stock descontado.', $implementationId));
    }

    public function dispatchIndex(Request $request)
    {
        $sites = WorkSite::available($request->user())->with('company')->orderBy('name')->get();
        $filters = $request->validate([
            'site_id' => ['nullable', 'integer'], 'status' => ['nullable', Rule::in(['all', 'sent', 'processing', 'dispatched', 'received'])],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $siteId = isset($filters['site_id']) ? (int) $filters['site_id'] : null;
        abort_if($siteId && ! $sites->contains('id', $siteId), 403);
        $status = $filters['status'] ?? 'sent';
        $search = trim($filters['q'] ?? '');
        $dates = DateRange::fromRequest($request);
        $details = DB::table('medication_request_items as d')->whereColumn('d.medication_request_id', 'r.id');
        $query = DB::table('medication_requests as r')->join('sites as s', 's.id', '=', 'r.site_id')
            ->join('companies as c', 'c.id', '=', 's.company_id')->join('users as u', 'u.id', '=', 'r.user_id')
            ->leftJoin('users as a', 'a.id', '=', 'r.attended_by')->leftJoin('users as x', 'x.id', '=', 'r.dispatched_by')
            ->whereIn('r.site_id', $sites->pluck('id'))->whereIn('r.status', ['sent', 'processing', 'dispatched', 'received'])
            ->when($siteId, fn ($q) => $q->where('r.site_id', $siteId))
            ->when($status !== 'all', fn ($q) => $q->where('r.status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('u.name', 'like', '%'.$search.'%')->orWhere('s.name', 'like', '%'.$search.'%')
                        ->orWhere('c.legal_name', 'like', '%'.$search.'%');
                    if (ctype_digit($search)) {
                        $inner->orWhere('r.id', (int) $search);
                    }
                });
            })
            ->select('r.id', 'r.site_id', 'r.status', 'r.created_at', 'r.submitted_at', 'r.attended_at', 'r.attended_by', 'r.dispatched_at', 'r.dispatched_by', 'r.notes',
                's.name as site_name', 'c.legal_name as company_name', 'u.name as requester', 'a.name as attendant', 'x.name as dispatcher')
            ->selectSub((clone $details)->selectRaw('count(*)'), 'item_count')
            ->selectSub((clone $details)->selectRaw('coalesce(sum(quantity),0)'), 'requested_units')->orderByDesc('r.submitted_at');
        $rows = $dates->apply($query, 'r.submitted_at')->paginate(20)->withQueryString();
        $items = DB::table('medication_request_items as d')->join('medications as m', 'm.id', '=', 'd.medication_id')
            ->whereIn('d.medication_request_id', collect($rows->items())->pluck('id'))->orderBy('d.id')
            ->get(['d.id', 'd.medication_request_id', 'd.quantity', 'd.dispatched_quantity', 'd.dispatch_reason', 'm.code', 'm.description', 'm.presentation'])->groupBy('medication_request_id');

        return view('logistics.dispatch', compact('sites', 'siteId', 'status', 'search', 'dates', 'rows', 'items'));
    }

    public function startDispatch(Request $request, Site $site, int $order)
    {
        $this->authorizeAvailableSite($request, $site);
        $updated = DB::table('medication_requests')->where('site_id', $site->id)->where('id', $order)->where('status', 'sent')
            ->update(['status' => 'processing', 'attended_at' => now(), 'attended_by' => $request->user()->id, 'updated_at' => now()]);
        abort_unless($updated, 409, 'La solicitud ya está siendo atendida o cambió de estado.');

        return back()->with('status', sprintf('Solicitud SOL-%06d tomada en atención.', $order));
    }

    public function completeDispatch(Request $request, Site $site, int $order)
    {
        $this->authorizeAvailableSite($request, $site);
        $data = $request->validate([
            'dispatch_quantities' => ['required', 'array', 'max:500'],
            'dispatch_quantities.*' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'dispatch_reasons' => ['nullable', 'array', 'max:500'],
            'dispatch_reasons.*' => ['nullable', 'string', 'max:500'],
        ]);
        DB::transaction(function () use ($request, $site, $order, $data) {
            $header = DB::table('medication_requests')->where('site_id', $site->id)->where('id', $order)->lockForUpdate()->first();
            abort_unless($header && $header->status === 'processing' && (int) $header->attended_by === (int) $request->user()->id, 409, 'Solo el usuario que tomó la solicitud puede marcarla como despachada.');
            $items = DB::table('medication_request_items')->where('medication_request_id', $order)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $quantities = $data['dispatch_quantities'];
            if (array_diff_key($quantities, $items->all()) || array_diff_key($items->all(), $quantities)) {
                throw ValidationException::withMessages(['dispatch_quantities' => 'Indica la cantidad despachada de todos los medicamentos.']);
            }
            $hasUnits = false;
            foreach ($items as $id => $item) {
                $quantity = (int) $quantities[$id];
                $reason = trim((string) ($data['dispatch_reasons'][$id] ?? ''));
                if ($quantity !== (int) $item->quantity && $reason === '') {
                    throw ValidationException::withMessages(['dispatch_reasons.'.$id => 'Indica el motivo de la diferencia con la cantidad solicitada.']);
                }
                $hasUnits = $hasUnits || $quantity > 0;
                DB::table('medication_request_items')->where('id', $id)->update([
                    'dispatched_quantity' => $quantity, 'dispatch_reason' => $reason ?: null,
                ]);
            }
            if (! $hasUnits) {
                throw ValidationException::withMessages(['dispatch_quantities' => 'Debes despachar al menos una unidad.']);
            }
            DB::table('medication_requests')->where('id', $order)->update([
                'status' => 'dispatched', 'dispatched_at' => now(), 'dispatched_by' => $request->user()->id, 'updated_at' => now(),
            ]);
        }, 3);

        return redirect()->route('logistics.dispatch.index', ['status' => 'dispatched', 'preview_order' => $order, 'preview_site' => $site->id])
            ->with('status', sprintf('Solicitud SOL-%06d despachada. Revisa el cargo antes de imprimirlo.', $order));
    }

    public function dispatchCargoPdf(Request $request, Site $site, int $order)
    {
        return $this->dispatchDocument($request, $site, $order, 'logistics.dispatch-cargo-pdf', 'CARGO-DESPACHO');
    }

    public function dispatchLabelPdf(Request $request, Site $site, int $order)
    {
        return $this->dispatchDocument($request, $site, $order, 'logistics.dispatch-label-pdf', 'ROTULO-DESPACHO', 'a4', 'landscape');
    }

    public function saveMedication(Request $request, Site $site, ?int $medication = null)
    {
        $this->authorizeSite($request, $site);
        $canValueStock = $request->user()->hasPermission('logistics.valuation');
        abort_if(! $canValueStock && $request->has('unit_cost'), 403);
        $rules = [
            'description' => ['required', 'string', 'max:180'],
            'presentation' => ['required', 'string', 'max:100'],
            'minimum_stock' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'inventory_type' => ['sometimes', Rule::in(['medication', 'first_aid'])],
        ];
        if ($canValueStock) {
            $rules['unit_cost'] = ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'];
        }
        $data = $request->validateWithBag($medication ? 'medication'.$medication : 'medicationNew', $rules);
        $data['inventory_type'] = $request->input('inventory_type', 'medication');
        $data['updated_at'] = now();

        if ($medication) {
            DB::transaction(function () use ($site, $medication, $data) {
                $query = $this->medication($site, $medication);
                abort_unless($query->lockForUpdate()->first(['id']), 404);
                $this->medication($site, $medication)->update($data);
                if (isset($data['unit_cost'])) {
                    DB::table('medication_movements')->where('medication_id', $medication)
                        ->whereNotNull('prescription_id')->whereNull('delivery_unit_cost')
                        ->update(['delivery_unit_cost' => $data['unit_cost']]);
                }
            }, 3);
        } else {
            DB::table('medications')->insert($data + [
                'site_id' => $site->id,
                'code' => ($data['inventory_type'] === 'first_aid' ? 'BOT-' : 'MED-').Str::ulid(),
                'created_at' => now(),
            ]);
        }

        $tab = $data['inventory_type'] === 'first_aid' ? 'botiquines' : 'inventario';

        return $this->redirectTo($site, $tab, $medication ? 'Artículo actualizado.' : 'Artículo registrado.');
    }

    public function medicationTemplate(Request $request, Site $site)
    {
        $this->authorizeSite($request, $site);

        return $this->medicationExcel([['Paracetamol 500 mg', 'Caja x 100 tabletas', 100, 20, '0.15', '1']], 'plantilla-medicamentos.xlsx');
    }

    public function importMedications(Request $request, Site $site)
    {
        $this->authorizeSite($request, $site);
        $canValueStock = $request->user()->hasPermission('logistics.valuation');
        $file = $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240']])['file'];
        $rows = IOFactory::load($file->getRealPath())->getActiveSheet()->toArray(null, true, true, false);
        $header = array_map(fn ($v) => mb_strtolower(trim((string) $v)), array_shift($rows) ?? []);
        if ($header !== self::MEDICATION_HEADERS) {
            throw ValidationException::withMessages(['file' => 'La estructura no coincide con la plantilla de medicamentos.']);
        }
        $errors = [];
        $records = [];
        foreach (array_slice($rows, 0, 2000, true) as $i => $row) {
            if (! array_filter($row, fn ($v) => $v !== null && $v !== '')) {
                continue;
            }
            $d = array_combine($header, array_pad($row, count($header), null));
            if (! $canValueStock && $d['costo_unitario'] !== null && $d['costo_unitario'] !== '') {
                $errors[] = 'Fila '.($i + 2).': no tienes permiso para cargar costos.';

                continue;
            }
            $v = validator($d, ['descripcion' => ['required', 'string', 'max:180'], 'presentacion' => ['required', 'string', 'max:100'], 'stock_inicial' => ['required', 'integer', 'min:0', 'max:1000000000'], 'stock_minimo' => ['required', 'integer', 'min:0', 'max:1000000000'], 'costo_unitario' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'], 'activo' => ['required', Rule::in(['0', '1', 0, 1])]]);
            if ($v->fails()) {
                $errors[] = 'Fila '.($i + 2).': '.$v->errors()->first();

                continue;
            }$records[] = $d;
        }
        if ($errors) {
            throw ValidationException::withMessages(['file' => implode(' | ', array_slice($errors, 0, 20))]);
        }
        DB::transaction(function () use ($records, $site, $request) {
            foreach ($records as $d) {
                $existing = DB::table('medications')->where('site_id', $site->id)->whereRaw('LOWER(description) = ?', [mb_strtolower(trim($d['descripcion']))])->whereRaw('LOWER(presentation) = ?', [mb_strtolower(trim($d['presentacion']))])->first();
                $values = ['description' => trim($d['descripcion']), 'presentation' => trim($d['presentacion']), 'stock' => (int) $d['stock_inicial'], 'minimum_stock' => (int) $d['stock_minimo'], 'unit_cost' => $d['costo_unitario'] === '' ? null : $d['costo_unitario'], 'active' => (bool) $d['activo'], 'updated_at' => now()];
                if ($existing) {
                    DB::table('medications')->where('id', $existing->id)->update($values);
                    $id = $existing->id;
                } else {
                    $id = DB::table('medications')->insertGetId($values + ['site_id' => $site->id, 'code' => 'MED-'.Str::ulid(), 'created_at' => now()]);
                }
                if (! $existing && (int) $d['stock_inicial'] > 0) {
                    DB::table('medication_movements')->insert(['medication_id' => $id, 'user_id' => $request->user()->id, 'type' => 'entrada', 'quantity' => (int) $d['stock_inicial'], 'stock_after' => (int) $d['stock_inicial'], 'occurred_on' => today('America/Lima')->toDateString(), 'reason' => 'Carga inicial por importación Excel', 'created_at' => now()]);
                }
            }
        });

        return $this->redirectTo($site, 'inventario', count($records).' medicamentos importados o actualizados.');
    }

    private function medicationExcel(iterable $rows, string $name)
    {
        return response()->streamDownload(function () use ($rows) {
            $book = new Spreadsheet;
            try {
                $sheet = $book->getActiveSheet();
                $sheet->fromArray(self::MEDICATION_HEADERS);
                $sheet->getStyle('A1:F1')->getFont()->setBold(true);
                $sheet->fromArray(is_array($rows) ? $rows : collect($rows)->all(), null, 'A2');
                $sheet->freezePane('A2');
                foreach (range('A', 'F') as $c) {
                    $sheet->getColumnDimension($c)->setWidth(24);
                }(new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function status(Request $request, Site $site, int $medication)
    {
        $this->authorizeSite($request, $site);
        $data = $request->validate(['active' => ['required', 'boolean']]);
        $query = $this->medication($site, $medication);
        $item = $query->first(['inventory_type']);
        abort_unless($item, 404);
        $active = (bool) $data['active'];
        $query->update(['active' => $active, 'updated_at' => now()]);

        return $this->redirectTo($site, $item->inventory_type === 'first_aid' ? 'botiquines' : 'inventario', $active ? 'Artículo activado.' : 'Artículo desactivado.');
    }

    public function movement(Request $request, Site $site, int $medication)
    {
        $this->authorizeSite($request, $site);
        $bag = 'movement'.$medication;
        $inventoryItem = $this->medication($site, $medication)->first();
        abort_unless($inventoryItem, 404);
        $allowedTypes = [];
        if ($request->user()->hasPermission('logistics.movement.entry')) {
            $allowedTypes[] = 'entrada';
        }
        if ($inventoryItem->inventory_type !== 'first_aid' && $request->user()->hasPermission('logistics.movement.exit')) {
            $allowedTypes[] = 'salida';
        }
        abort_unless(in_array($request->input('type'), $allowedTypes, true), 403);
        $data = $request->validateWithBag($bag, [
            'type' => ['required', Rule::in($allowedTypes)],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'occurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today('America/Lima')->toDateString()],
            'reason' => ['required', 'string', 'max:250'],
            'contractor_id' => ['nullable'],
        ]);

        $alert = DB::transaction(function () use ($request, $site, $medication, $data, $bag) {
            $query = $this->medication($site, $medication);
            $item = $query->lockForUpdate()->first();
            abort_unless($item, 404);
            $isEntry = $data['type'] === 'entrada';
            $stock = $item->stock + ($isEntry ? $data['quantity'] : -$data['quantity']);
            if (! $item->active || $stock < 0 || $stock > 1000000000) {
                $message = ! $item->active ? 'El medicamento está inactivo.'
                    : ($stock < 0 ? 'La salida supera el stock disponible.' : 'La entrada supera el límite de inventario.');
                throw ValidationException::withMessages(['quantity' => $message])->errorBag($bag);
            }
            $this->medication($site, $medication)->update(['stock' => $stock, 'updated_at' => now()]);
            DB::table('medication_movements')->insert($data + [
                'medication_id' => $medication,
                'user_id' => $request->user()->id,
                'stock_after' => $stock,
                'created_at' => now(),
                'contractor_id' => $item->inventory_type === 'first_aid' && ! $isEntry ? $data['contractor_id'] : null,
                'delivery_unit_cost' => $item->inventory_type === 'first_aid' && ! $isEntry ? $item->unit_cost : null,
            ]);

            return $stock <= $item->minimum_stock;
        }, 3);

        $inventoryType = DB::table('medications')->where('id', $medication)->value('inventory_type');

        return $this->redirectTo($site, $inventoryType === 'first_aid' ? 'botiquines' : 'inventario', 'Movimiento registrado.')
            ->with('logistics_alert', $alert ? 'El medicamento quedó en stock mínimo o por debajo.' : null);
    }

    public function saveRequest(Request $request, Site $site, ?int $order = null)
    {
        $this->authorizeSite($request, $site);
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.medication_id' => ['required', 'integer', 'distinct', Rule::exists('medications', 'id')->where('site_id', $site->id)->where('active', true)],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ], [
            'items.required' => 'Agrega al menos un medicamento a la solicitud.',
            'items.*.medication_id.distinct' => 'Cada medicamento puede aparecer una sola vez.',
            'items.*.medication_id.exists' => 'Selecciona medicamentos activos de esta sede.',
        ]);

        $id = DB::transaction(function () use ($request, $site, $data, $order) {
            $items = collect($data['items']);
            $valid = DB::table('medications')->where('site_id', $site->id)->where('active', true)
                ->whereIn('id', $items->pluck('medication_id'))->orderBy('id')->lockForUpdate()->get(['id']);
            if ($valid->count() !== $items->count()) {
                throw ValidationException::withMessages(['items' => 'Algunos medicamentos ya no están disponibles.']);
            }
            if ($order) {
                $draft = DB::table('medication_requests')->where('site_id', $site->id)->where('id', $order)->lockForUpdate()->first();
                abort_unless($draft, 404);
                abort_unless($draft->status === 'draft', 409, 'La solicitud ya fue enviada y no puede editarse.');
                DB::table('medication_requests')->where('id', $order)->update(['notes' => $data['notes'] ?? null, 'updated_at' => now()]);
                DB::table('medication_request_items')->where('medication_request_id', $order)->delete();
                $id = $order;
            } else {
                $id = DB::table('medication_requests')->insertGetId([
                    'site_id' => $site->id, 'user_id' => $request->user()->id, 'status' => 'draft',
                    'notes' => $data['notes'] ?? null, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('medication_request_items')->insert($items->map(fn ($item) => [
                'medication_request_id' => $id,
                'medication_id' => $item['medication_id'],
                'quantity' => $item['quantity'],
            ])->all());

            return $id;
        }, 3);

        return $this->redirectTo($site, 'solicitudes', sprintf('Borrador SOL-%06d guardado. Revísalo y envíalo cuando esté listo.', $id));
    }

    public function submitRequest(Request $request, Site $site, int $order)
    {
        $this->authorizeSite($request, $site);
        DB::transaction(function () use ($request, $site, $order) {
            $draft = DB::table('medication_requests')->where('site_id', $site->id)->where('id', $order)->lockForUpdate()->first();
            abort_unless($draft, 404);
            abort_unless($draft->status === 'draft', 409, 'La solicitud ya fue enviada.');
            abort_unless(DB::table('medication_request_items')->where('medication_request_id', $order)->exists(), 422, 'La solicitud no tiene medicamentos.');
            DB::table('medication_requests')->where('id', $order)->update([
                'status' => 'sent', 'submitted_at' => now(), 'submitted_by' => $request->user()->id, 'updated_at' => now(),
            ]);
        }, 3);

        return $this->redirectTo($site, 'solicitudes', sprintf('Solicitud SOL-%06d enviada al Almacén de despacho.', $order));
    }

    public function export(Request $request, Site $site, string $format)
    {
        $this->authorizeSite($request, $site);
        $search = trim($request->validate(['q' => ['nullable', 'string', 'max:180']])['q'] ?? '');
        $tab = $this->tab($request);
        $includeCosts = in_array($tab, ['inventario', 'botiquines'], true) && $request->user()->hasPermission('logistics.valuation');
        $headers = match ($tab) {
            'movimientos' => ['Fecha', 'Código', 'Medicamento', 'Tipo', 'Cantidad', 'Saldo', 'Motivo', 'Responsable'],
            'solicitudes' => ['Solicitud', 'Fecha', 'Código', 'Medicamento', 'Cantidad', 'Responsable', 'Observaciones'],
            default => ['Código', 'Descripción', 'Presentación', 'Stock mínimo', 'Stock actual', 'Estado'],
        };
        if ($includeCosts) {
            $headers = [...$headers, 'Costo unitario (S/)', 'Valorización (S/)'];
        }
        $query = $this->reportQuery($site, $tab, $includeCosts);
        if (in_array($tab, ['inventario', 'botiquines'], true) && $search !== '') {
            $query->where('description', 'like', '%'.$search.'%');
        }
        $query = $this->applyDates($query, $tab, DateRange::fromRequest($request));
        $data = $query->cursor()->map(fn ($row) => match ($tab) {
            'movimientos' => [$row->occurred_on, $row->code, $row->description, ucfirst($row->type), $row->quantity, $row->stock_after, $row->reason, $row->responsible],
            'solicitudes' => [sprintf('SOL-%06d', $row->id), $row->created_at, $row->code, $row->description, $row->quantity, $row->responsible, $row->notes],
            default => [$row->code, $row->description, $row->presentation, $row->minimum_stock, $row->stock, $row->active ? 'Activo' : 'Inactivo',
                ...($includeCosts ? [
                    $row->unit_cost === null ? null : (float) $row->unit_cost,
                    $row->inventory_value === null ? null : (float) $row->inventory_value,
                ] : [])],
        });
        if ($format === 'pdf') {
            return Pdf::loadView('logistics.report', ['site' => $site->load('company'), 'tab' => $tab, 'headers' => $headers, 'data' => $data])
                ->setPaper('a4', 'landscape')->download($tab.'.pdf');
        }

        return response()->streamDownload(function () use ($data, $headers) {
            $book = new Spreadsheet;
            try {
                $sheet = $book->getActiveSheet();
                $sheet->fromArray($headers);
                $sheet->getStyle('A1:'.Coordinate::stringFromColumnIndex(count($headers)).'1')->getFont()->setBold(true);
                $sheet->freezePane('A2');
                foreach ($data as $index => $row) {
                    foreach ($row as $column => $value) {
                        $cell = Coordinate::stringFromColumnIndex($column + 1).($index + 2);
                        $sheet->setCellValueExplicit($cell, $value ?? '', is_int($value) || is_float($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                    }
                }
                foreach ($headers as $index => $header) {
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index + 1))->setWidth(24);
                }
                (new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, $tab.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function requestPdf(Request $request, Site $site, int $order)
    {
        $request->user()->hasPermission('logistics.dispatch') ? $this->authorizeAvailableSite($request, $site) : $this->authorizeSite($request, $site);
        $order = $this->requests($site)->where('r.id', $order)->first();
        abort_unless($order, 404);
        abort_if($order->status === 'draft', 409, 'Envía la solicitud antes de generar el documento.');

        $items = DB::table('medication_request_items as d')
            ->join('medications as i', 'i.id', '=', 'd.medication_id')
            ->where('d.medication_request_id', $order->id)->orderBy('d.id')
            ->get(['i.code', 'i.description', 'i.presentation', 'i.stock', 'i.minimum_stock', 'd.quantity', 'd.dispatched_quantity', 'd.dispatch_reason']);
        $number = sprintf('SOL-%06d', $order->id);

        return Pdf::loadView('logistics.request-pdf', [
            'site' => $site->load('company'),
            'order' => $order,
            'items' => $items,
            'number' => $number,
        ])->setPaper('a4')->download($number.'.pdf');
    }

    private function requests(Site $site)
    {
        $details = DB::table('medication_request_items as d')->whereColumn('d.medication_request_id', 'r.id');

        return DB::table('medication_requests as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->where('r.site_id', $site->id)
            ->select('r.id', 'r.created_at', 'r.notes', 'r.status', 'r.submitted_at', 'u.name as responsible')
            ->selectSub((clone $details)->selectRaw('count(*)'), 'item_count')
            ->selectSub((clone $details)->selectRaw('coalesce(sum(d.quantity), 0)'), 'requested_units')
            ->selectSub((clone $details)->selectRaw('coalesce(sum(coalesce(d.dispatched_quantity, d.quantity)), 0)'), 'dispatched_units')
            ->selectSub((clone $details)->selectRaw('coalesce(sum(d.received_quantity), 0)'), 'received_units')
            ->orderByDesc('r.id');
    }

    public function receipt(Request $request, Site $site, int $order)
    {
        $this->authorizeSite($request, $site);
        $header = $this->requests($site)->where('r.id', $order)->first();
        abort_unless($header, 404);
        abort_unless(in_array($header->status, ['dispatched', 'received'], true), 409, 'La solicitud todavía no fue despachada.');
        $items = DB::table('medication_request_items as d')
            ->join('medications as m', 'm.id', '=', 'd.medication_id')
            ->where('d.medication_request_id', $order)->orderBy('d.id')
            ->get(['d.id', 'd.quantity', 'd.dispatched_quantity', 'd.dispatch_reason', 'd.received_quantity', 'm.description', 'm.presentation']);
        $receipts = DB::table('medication_receipts as e')
            ->join('users as u', 'u.id', '=', 'e.user_id')
            ->where('e.medication_request_id', $order)->orderByDesc('e.id')
            ->select('e.*', 'u.name as responsible')
            ->selectSub(DB::table('medication_movements')->whereColumn('medication_receipt_id', 'e.id')->selectRaw('sum(quantity)'), 'units')
            ->get();

        return view('logistics.receipt', compact('site', 'header', 'items', 'receipts'));
    }

    public function saveReceipt(Request $request, Site $site, int $order)
    {
        $this->authorizeSite($request, $site);
        $data = $request->validate([
            'received_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today('America/Lima')->toDateString()],
            'quantities' => ['required', 'array', 'max:100'],
            'quantities.*' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'evidence' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:8192', 'dimensions:max_width=8000,max_height=8000'],
        ]);
        $evidence = null;
        if (isset($data['evidence'])) {
            $evidence = $data['evidence']->store('logistics-receipts', 'local');
            if (! $evidence) {
                throw ValidationException::withMessages(['evidence' => 'No se pudo guardar la foto del cargo.']);
            }
        }

        try {
            DB::transaction(function () use ($request, $site, $order, $data, $evidence) {
                $header = DB::table('medication_requests')->where('site_id', $site->id)->where('id', $order)->lockForUpdate()->first();
                abort_unless($header, 404);
                abort_unless(in_array($header->status, ['dispatched', 'received'], true), 409, 'La solicitud todavía no fue despachada.');
                $items = DB::table('medication_request_items')->where('medication_request_id', $order)->get()->keyBy('id');
                $quantities = array_filter($data['quantities'], fn ($quantity) => (int) $quantity > 0);
                if (! $quantities || array_diff_key($data['quantities'], $items->all())) {
                    throw ValidationException::withMessages(['quantities' => 'Indica al menos una cantidad recibida válida.']);
                }
                $medications = DB::table('medications')->where('site_id', $site->id)
                    ->whereIn('id', $items->only(array_keys($quantities))->pluck('medication_id'))
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $receipt = DB::table('medication_receipts')->insertGetId([
                    'medication_request_id' => $order, 'user_id' => $request->user()->id,
                    'received_on' => $data['received_on'], 'evidence_path' => $evidence, 'created_at' => now(),
                ]);

                foreach ($quantities as $id => $quantity) {
                    $line = $items[$id];
                    $medication = $medications->get($line->medication_id);
                    abort_unless($medication, 404);
                    $balance = $medication->stock + $quantity;
                    $dispatched = $line->dispatched_quantity ?? $line->quantity;
                    if ($quantity > $dispatched - $line->received_quantity || $balance > 1000000000) {
                        throw ValidationException::withMessages(['quantities.'.$id => 'La cantidad supera lo pendiente o el límite de inventario.']);
                    }
                    DB::table('medication_request_items')->where('id', $id)->increment('received_quantity', $quantity);
                    $this->medication($site, $medication->id)->update(['stock' => $balance, 'updated_at' => now()]);
                    DB::table('medication_movements')->insert([
                        'medication_id' => $medication->id, 'user_id' => $request->user()->id,
                        'medication_receipt_id' => $receipt, 'type' => 'entrada', 'quantity' => $quantity,
                        'stock_after' => $balance, 'occurred_on' => $data['received_on'],
                        'reason' => sprintf('Recepción de solicitud SOL-%06d', $order), 'created_at' => now(),
                    ]);
                }
                $pending = DB::table('medication_request_items')->where('medication_request_id', $order)
                    ->whereRaw('received_quantity < COALESCE(dispatched_quantity, quantity)')->exists();
                DB::table('medication_requests')->where('id', $order)->update(['status' => $pending ? 'dispatched' : 'received', 'updated_at' => now()]);
            }, 3);
        } catch (Throwable $exception) {
            if ($evidence) {
                Storage::disk('local')->delete($evidence);
            }
            throw $exception;
        }

        return redirect()->route('logistics.receipt', [$site, $order])->with('status', 'Recepción registrada y stock actualizado.');
    }

    public function receiptEvidence(Request $request, Site $site, int $order, int $receipt)
    {
        $this->authorizeSite($request, $site);
        $path = DB::table('medication_receipts as e')->join('medication_requests as r', 'r.id', '=', 'e.medication_request_id')
            ->where('r.site_id', $site->id)->where('r.id', $order)->where('e.id', $receipt)->value('e.evidence_path');
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private function applyDates($query, string $tab, DateRange $dates)
    {
        return match ($tab) {
            'movimientos' => $dates->apply($query, 'm.occurred_on', dateOnly: true),
            'solicitudes', 'recepcion' => $dates->apply($query, 'r.created_at'),
            default => $dates->apply($query, 'created_at'),
        };
    }

    private function sites(Request $request)
    {
        $site = WorkSite::current($request);

        return $site ? Site::query()->whereKey($site->id) : Site::query()->whereRaw('1 = 0');
    }

    private function authorizeSite(Request $request, Site $site): void
    {
        abort_unless($this->sites($request)->whereKey($site->id)->exists(), 403);
    }

    private function authorizeAvailableSite(Request $request, Site $site): void
    {
        abort_unless(WorkSite::available($request->user())->whereKey($site->id)->exists(), 403);
    }

    private function dispatchDocument(Request $request, Site $site, int $order, string $view, string $prefix, string $paper = 'a4', string $orientation = 'portrait')
    {
        $request->user()->hasPermission('logistics.dispatch') ? $this->authorizeAvailableSite($request, $site) : $this->authorizeSite($request, $site);
        $header = DB::table('medication_requests as r')->join('users as u', 'u.id', '=', 'r.user_id')
            ->leftJoin('users as d', 'd.id', '=', 'r.dispatched_by')->where('r.site_id', $site->id)->where('r.id', $order)
            ->whereIn('r.status', ['dispatched', 'received'])->select('r.*', 'u.name as requester', 'd.name as dispatcher')->first();
        abort_unless($header, 404);
        $items = DB::table('medication_request_items as i')->join('medications as m', 'm.id', '=', 'i.medication_id')
            ->where('i.medication_request_id', $order)->orderBy('i.id')
            ->get(['m.code', 'm.description', 'm.presentation', 'i.quantity', 'i.dispatched_quantity', 'i.dispatch_reason']);
        $number = sprintf('%s-%06d', $prefix, $order);

        $pdf = Pdf::loadView($view, ['site' => $site->load('company'), 'header' => $header, 'items' => $items, 'number' => $number])
            ->setPaper($paper, $orientation);

        return $request->boolean('download') ? $pdf->download($number.'.pdf') : $pdf->stream($number.'.pdf');
    }

    private function medication(Site $site, int $id)
    {
        return DB::table('medications')->where('site_id', $site->id)->where('id', $id);
    }

    private function tab(Request $request): string
    {
        $tab = $request->query('tab', 'inventario');

        return in_array($tab, ['inventario', 'botiquines', 'movimientos', 'solicitudes', 'recepcion'], true) ? $tab : 'inventario';
    }

    private function reportQuery(Site $site, string $tab, bool $includeCosts = false)
    {
        return match ($tab) {
            'movimientos' => DB::table('medication_movements as m')
                ->join('medications as i', 'i.id', '=', 'm.medication_id')
                ->join('users as u', 'u.id', '=', 'm.user_id')->where('i.site_id', $site->id)
                ->select('m.*', 'i.code', 'i.description', 'u.name as responsible')
                ->orderByDesc('m.occurred_on')->orderByDesc('m.id'),
            'solicitudes' => DB::table('medication_requests as r')
                ->join('medication_request_items as d', 'd.medication_request_id', '=', 'r.id')
                ->join('medications as i', 'i.id', '=', 'd.medication_id')
                ->join('users as u', 'u.id', '=', 'r.user_id')->where('r.site_id', $site->id)
                ->select('r.id', 'r.created_at', 'r.notes', 'i.code', 'i.description', 'd.quantity', 'u.name as responsible')
                ->orderByDesc('r.id')->orderBy('d.id'),
            default => DB::table('medications')->where('site_id', $site->id)
                ->where('inventory_type', $tab === 'botiquines' ? 'first_aid' : 'medication')
                ->select('id', 'inventory_type', 'code', 'description', 'presentation', 'minimum_stock', 'stock', 'active', 'created_at', 'updated_at')
                ->when($includeCosts, fn ($query) => $query->addSelect('unit_cost')->selectRaw('unit_cost * stock AS inventory_value'))
                ->orderBy('description')->orderBy('id'),
        };
    }

    private function redirectTo(Site $site, string $tab, string $message)
    {
        return redirect()->route('logistics.index', ['site' => $site->id, 'tab' => $tab])->with('status', $message);
    }
}
