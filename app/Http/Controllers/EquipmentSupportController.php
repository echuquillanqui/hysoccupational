<?php

namespace App\Http\Controllers;

use App\Models\EquipmentAsset;
use App\Models\EquipmentCaseType;
use App\Models\EquipmentCategory;
use App\Models\EquipmentIncident;
use App\Models\EquipmentIncidentComment;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\DateRange;
use App\Support\WorkSite;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class EquipmentSupportController extends Controller
{
    public function index(Request $request)
    {
        $site = $this->site($request);
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['equipment', 'incidents', 'system', 'system-history', 'types'])],
            'q' => ['nullable', 'string', 'max:180'],
            'status' => ['nullable', 'string', 'max:24'],
            'priority' => ['nullable', Rule::in(array_keys(EquipmentIncident::PRIORITIES))],
        ]);
        $tab = $filters['tab'] ?? 'equipment';
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? '';
        $priority = $filters['priority'] ?? '';
        $dates = DateRange::fromRequest($request);
        $rows = collect();

        if ($tab === 'equipment') {
            $query = EquipmentAsset::query()->where('site_id', $site->id)->with(['equipmentArea', 'responsibleUser'])->withCount('incidents');
            if ($search !== '') {
                $query->where(fn ($nested) => $nested->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")->orWhere('serial_number', 'like', "%{$search}%"));
            }
            if (isset(EquipmentAsset::STATUSES[$status])) {
                $query->where('status', $status);
            }
            $rows = $dates->apply($query, 'created_at')->orderBy('name')->paginate(20)->withQueryString();
        } elseif ($tab === 'incidents') {
            $query = EquipmentIncident::query()->where('site_id', $site->id)
                ->with(['asset', 'caseType', 'assignee'])->withCount('comments');
            if ($search !== '') {
                $query->where(fn ($nested) => $nested->where('subject', 'like', "%{$search}%")
                    ->orWhereHas('asset', fn ($asset) => $asset->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")));
            }
            if (isset(EquipmentIncident::STATUSES[$status])) {
                $query->where('status', $status);
            }
            if ($priority !== '') {
                $query->where('priority', $priority);
            }
            $rows = $dates->apply($query, 'reported_at')->latest('reported_at')->paginate(20)->withQueryString();
        } elseif (in_array($tab, ['system', 'system-history'], true)) {
            $ticketStatuses = [
                'open' => 'Abierto', 'in_progress' => 'En progreso', 'waiting' => 'En espera',
                'resolved' => 'Resuelto', 'closed' => 'Cerrado', 'cancelled' => 'Anulado',
            ];
            $allowedStatuses = $tab === 'system' ? ['open', 'in_progress', 'waiting'] : ['resolved', 'closed', 'cancelled'];
            $query = SupportTicket::query()->where('company_id', $site->company_id)
                ->with(['creator'])->withCount('messages');
            if ($tab === 'system-history') {
                $query->with('messages.author');
            }
            if ($search !== '') {
                $query->where(fn ($nested) => $nested->where('subject', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('creator', fn ($creator) => $creator->where('name', 'like', "%{$search}%")));
            }
            $query->whereIn('status', in_array($status, $allowedStatuses, true) ? [$status] : $allowedStatuses);
            $rows = $dates->apply($query, 'updated_at')->latest('updated_at')->paginate(20)->withQueryString();
        } else {
            $rows = EquipmentCaseType::query()->where('company_id', $site->company_id)->orderBy('name')->paginate(20)->withQueryString();
        }

        $ticketStatuses ??= [
            'open' => 'Abierto', 'in_progress' => 'En progreso', 'waiting' => 'En espera',
            'resolved' => 'Resuelto', 'closed' => 'Cerrado', 'cancelled' => 'Anulado',
        ];

        $types = EquipmentCaseType::query()->where('company_id', $site->company_id)->where('active', true)->orderBy('name')->get();
        $categories = EquipmentCategory::query()->where('company_id', $site->company_id)->where('active', true)->orderBy('name')->get();
        $assets = EquipmentAsset::query()->where('site_id', $site->id)->where('active', true)->orderBy('name')->get();
        $users = $this->users($site->id);
        $areas = DB::table('equipment_areas')->where('company_id', $site->company_id)->orderBy('name')->get(['id', 'name']);
        $stats = [
            'equipment' => EquipmentAsset::where('site_id', $site->id)->where('active', true)->count(),
            'faulty' => EquipmentAsset::where('site_id', $site->id)->whereIn('status', ['faulty', 'maintenance'])->count(),
            'open' => EquipmentIncident::where('site_id', $site->id)->whereNotIn('status', ['resolved', 'closed', 'cancelled'])->count(),
            'urgent' => EquipmentIncident::where('site_id', $site->id)->where('priority', 'urgent')->whereNotIn('status', ['resolved', 'closed', 'cancelled'])->count(),
        ];

        return view('equipment-support.index', compact(
            'site', 'tab', 'search', 'status', 'priority', 'dates', 'rows', 'types', 'categories', 'assets', 'users', 'areas', 'stats', 'ticketStatuses'
        ));
    }

    public function export(Request $request, string $format)
    {
        $site = $this->site($request);
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['equipment', 'incidents'])], 'q' => ['nullable', 'string', 'max:180'],
            'status' => ['nullable', 'string', 'max:24'],
        ]);
        $tab = $filters['tab'] ?? 'equipment';
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? '';
        $dates = DateRange::fromRequest($request);
        if ($tab === 'incidents') {
            $query = EquipmentIncident::query()->where('site_id', $site->id)->with(['asset', 'caseType', 'assignee']);
            if ($search !== '') {
                $query->where(fn ($nested) => $nested->where('subject', 'like', "%{$search}%")
                    ->orWhereHas('asset', fn ($asset) => $asset->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")));
            }
            if (isset(EquipmentIncident::STATUSES[$status])) {
                $query->where('status', $status);
            }
            $records = $dates->apply($query, 'reported_at')->latest('reported_at')->get();
            $headers = ['Avería', 'Equipo', 'Asunto', 'Tipo', 'Prioridad', 'Estado', 'Asignado', 'Fecha', 'Costo'];
            $rows = $records->map(fn ($item) => [
                sprintf('AV-%06d', $item->id), $item->asset->code.' · '.$item->asset->name, $item->subject,
                $item->caseType?->name, EquipmentIncident::PRIORITIES[$item->priority], EquipmentIncident::STATUSES[$item->status],
                $item->assignee?->name, $item->reported_at->format('Y-m-d H:i'), $item->cost,
            ]);
        } else {
            $query = EquipmentAsset::query()->where('site_id', $site->id);
            if ($search !== '') {
                $query->where(fn ($nested) => $nested->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")->orWhere('serial_number', 'like', "%{$search}%"));
            }
            if (isset(EquipmentAsset::STATUSES[$status])) {
                $query->where('status', $status);
            }
            $records = $dates->apply($query, 'created_at')->orderBy('name')->get();
            $headers = ['Código', 'Equipo', 'Categoría', 'Marca', 'Modelo', 'Serie', 'Ubicación', 'Responsable', 'Estado'];
            $rows = $records->map(fn ($item) => [
                $item->code, $item->name, $item->category, $item->brand, $item->model, $item->serial_number,
                $item->location, $item->responsible, EquipmentAsset::STATUSES[$item->status],
            ]);
        }
        $filename = $tab === 'incidents' ? 'averias' : 'equipos';
        if ($format === 'pdf') {
            return Pdf::loadView('equipment-support.report', compact('site', 'headers', 'rows', 'filename'))
                ->setPaper('a4', 'landscape')->download($filename.'.pdf');
        }

        return response()->streamDownload(function () use ($headers, $rows) {
            $book = new Spreadsheet;
            try {
                $sheet = $book->getActiveSheet();
                $sheet->fromArray($headers);
                $sheet->getStyle('A1:'.Coordinate::stringFromColumnIndex(count($headers)).'1')->getFont()->setBold(true);
                $sheet->fromArray($rows->all(), null, 'A2');
                $sheet->freezePane('A2');
                foreach ($headers as $index => $header) {
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index + 1))->setWidth(24);
                }
                (new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, $filename.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function saveEquipment(Request $request, ?EquipmentAsset $asset = null)
    {
        $site = $this->site($request);
        $asset ??= new EquipmentAsset;
        if ($asset->exists) {
            $this->authorizeAsset($site->id, $asset);
        }
        $data = $request->validateWithBag('equipment', [
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:100', Rule::exists('equipment_categories', 'name')->where('company_id', $site->company_id)->where('active', true)],
            'brand' => ['nullable', 'string', 'max:100'], 'model' => ['nullable', 'string', 'max:120'],
            'serial_number' => ['nullable', 'string', 'max:120'], 'location' => ['nullable', 'string', 'max:160'],
            'responsible' => ['nullable', 'string', 'max:160'],
            'equipment_area_id' => ['required', 'integer', Rule::exists('equipment_areas', 'id')->where('company_id', $site->company_id)],
            'responsible_user_id' => ['required', 'integer'],
            'has_acquisition' => ['nullable', 'boolean'], 'acquisition_date' => ['nullable', 'required_if:has_acquisition,1', 'date_format:Y-m-d'],
            'has_warranty' => ['nullable', 'boolean'],
            'warranty_until' => ['nullable', 'required_if:has_warranty,1', 'date_format:Y-m-d', 'after_or_equal:today'],
            'status' => ['required', Rule::in(array_keys(EquipmentAsset::STATUSES))],
            'notes' => ['nullable', 'string', 'max:5000'], 'active' => ['nullable', 'boolean'],
        ]);
        $data['active'] = $request->boolean('active', true);
        $data['acquisition_date'] = $request->boolean('has_acquisition') ? ($data['acquisition_date'] ?? null) : null;
        $data['warranty_until'] = $request->boolean('has_warranty') ? ($data['warranty_until'] ?? null) : null;
        abort_unless($responsible = $this->users($site->id)->firstWhere('id', (int) $data['responsible_user_id']), 422);
        $data['location'] = $site->name;
        $data['responsible'] = $responsible->name;
        unset($data['has_acquisition'], $data['has_warranty']);
        $asset->fill($data);
        if (! $asset->exists) {
            DB::transaction(function () use ($asset, $site, $request) {
                DB::table('sites')->where('id', $site->id)->lockForUpdate()->first();
                $asset->forceFill([
                    'site_id' => $site->id, 'created_by' => $request->user()->id,
                    'code' => 'AUTO-'.Str::ulid(), 'location' => $site->name,
                ])->save();
                $asset->forceFill(['code' => sprintf('EQ-%04d-%06d', $site->id, $asset->id)])->save();
            }, 3);
        } else {
            $asset->save();
        }

        return redirect()->route('equipment-support.index', ['tab' => 'equipment'])
            ->with('status', $asset->wasRecentlyCreated ? 'Equipo registrado.' : 'Equipo actualizado.');
    }

    public function saveCategory(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validateWithBag('category', ['name' => ['required', 'string', 'max:100']]);
        $name = Str::squish($data['name']);
        $normalized = Str::lower($name);
        EquipmentCategory::updateOrCreate(
            ['company_id' => $site->company_id, 'normalized_name' => $normalized],
            ['name' => $name, 'active' => true]
        );

        return redirect()->route('equipment-support.index', ['tab' => 'equipment'])
            ->with('status', 'Categoría disponible para registrar equipos.');
    }

    public function saveArea(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validateWithBag('area', ['name' => ['required', 'string', 'max:120']]);
        $name = Str::squish($data['name']);
        DB::table('equipment_areas')->updateOrInsert(
            ['company_id' => $site->company_id, 'normalized_name' => Str::lower($name)],
            ['name' => $name, 'updated_at' => now(), 'created_at' => now()]
        );

        return redirect()->route('equipment-support.index', ['tab' => 'equipment'])
            ->with('status', 'Área disponible para asignar equipos.');
    }

    public function saveType(Request $request, ?EquipmentCaseType $type = null)
    {
        $site = $this->site($request);
        $type ??= new EquipmentCaseType;
        abort_if($type->exists && (int) $type->company_id !== (int) $site->company_id, 404);
        $data = $request->validateWithBag('caseType', [
            'name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:250'],
            'active' => ['nullable', 'boolean'],
        ]);
        $data['name'] = Str::squish($data['name']);
        $data['normalized_name'] = Str::lower($data['name']);
        $data['active'] = $request->boolean('active', true);
        $duplicate = EquipmentCaseType::query()->where('company_id', $site->company_id)
            ->where('normalized_name', $data['normalized_name'])->when($type->exists, fn ($query) => $query->whereKeyNot($type->id))->exists();
        if ($duplicate) {
            return back()->withErrors(['name' => 'Este tipo de caso ya existe.'], 'caseType')->withInput();
        }
        $type->fill($data + ['company_id' => $site->company_id])->save();

        return redirect()->route('equipment-support.index', ['tab' => 'types'])->with('status', 'Tipo de caso guardado.');
    }

    public function storeIncident(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validateWithBag('incident', [
            'equipment_asset_id' => ['required', 'integer', Rule::exists('equipment_assets', 'id')->where('site_id', $site->id)->where('active', true)],
            'equipment_case_type_id' => ['nullable', 'integer', Rule::exists('equipment_case_types', 'id')->where('company_id', $site->company_id)->where('active', true)],
            'assigned_to' => ['nullable', 'integer'], 'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:10000'],
            'priority' => ['required', Rule::in(array_keys(EquipmentIncident::PRIORITIES))],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx', 'max:10240'],
        ]);
        if (! empty($data['assigned_to'])) {
            abort_unless($this->users($site->id)->contains('id', (int) $data['assigned_to']), 422);
        }
        $attachment = $data['attachment'] ?? null;
        $path = $attachment?->store('equipment-incidents', 'local');
        try {
            $incident = DB::transaction(function () use ($request, $site, $data, $path, $attachment) {
                $incident = new EquipmentIncident;
                $incident->fill($data);
                $incident->forceFill([
                    'site_id' => $site->id, 'created_by' => $request->user()->id,
                    'status' => ! empty($data['assigned_to']) ? 'assigned' : 'open', 'reported_at' => now(),
                ]);
                $incident->equipment_asset_id = $data['equipment_asset_id'];
                $incident->save();
                $incident->comments()->create([
                    'user_id' => $request->user()->id, 'message' => 'Avería registrada: '.$data['description'],
                    'attachment_path' => $path, 'attachment_name' => $attachment?->getClientOriginalName(),
                    'attachment_mime' => $attachment?->getMimeType(),
                ]);
                EquipmentAsset::whereKey($data['equipment_asset_id'])->where('status', 'operational')->update(['status' => 'faulty']);

                return $incident;
            }, 3);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return redirect()->route('equipment-support.show', $incident)->with('status', 'Avería registrada.');
    }

    public function show(Request $request, EquipmentIncident $incident)
    {
        $site = $this->site($request);
        $this->authorizeIncident($request, $site->id, $incident);
        $incident->load(['asset', 'caseType', 'creator', 'assignee', 'comments.user']);

        return view('equipment-support.show', ['site' => $site, 'incident' => $incident, 'users' => $this->users($site->id)]);
    }

    public function updateIncident(Request $request, EquipmentIncident $incident)
    {
        $site = $this->site($request);
        $this->authorizeIncident($request, $site->id, $incident);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(EquipmentIncident::STATUSES))],
            'assigned_to' => ['nullable', 'integer'], 'resolution' => ['nullable', 'string', 'max:10000'],
            'cost' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
        ]);
        if (! empty($data['assigned_to'])) {
            abort_unless($this->users($site->id)->contains('id', (int) $data['assigned_to']), 422);
        }
        $final = in_array($data['status'], ['resolved', 'closed', 'cancelled'], true);
        if (in_array($data['status'], ['resolved', 'closed'], true) && trim($data['resolution'] ?? '') === '') {
            return back()->withErrors(['resolution' => 'Describe la solución aplicada.'])->withInput();
        }
        DB::transaction(function () use ($request, $incident, $data, $final) {
            $before = EquipmentIncident::STATUSES[$incident->status];
            $incident->fill($data)->forceFill(['resolved_at' => $final ? ($incident->resolved_at ?? now()) : null])->save();
            $incident->comments()->create([
                'user_id' => $request->user()->id,
                'message' => "Estado actualizado de {$before} a ".EquipmentIncident::STATUSES[$incident->status].'.',
                'is_internal' => true,
            ]);
            $hasOtherOpenIncidents = EquipmentIncident::where('equipment_asset_id', $incident->equipment_asset_id)
                ->whereKeyNot($incident->id)->whereNotIn('status', ['resolved', 'closed', 'cancelled'])->exists();
            if ($final && ! $hasOtherOpenIncidents && in_array($incident->asset->status, ['faulty', 'maintenance'], true)) {
                $incident->asset->update(['status' => 'operational']);
            } elseif (! $final && $incident->asset->status === 'operational') {
                $incident->asset->update(['status' => 'faulty']);
            }
        }, 3);

        return back()->with('status', 'Avería actualizada.');
    }

    public function addComment(Request $request, EquipmentIncident $incident)
    {
        $site = $this->site($request);
        $this->authorizeIncident($request, $site->id, $incident);
        abort_if(in_array($incident->status, ['closed', 'cancelled'], true), 409);
        $data = $request->validate([
            'message' => ['required', 'string', 'max:10000'], 'is_internal' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx', 'max:10240'],
        ]);
        $attachment = $data['attachment'] ?? null;
        $path = $attachment?->store('equipment-incidents', 'local');
        $incident->comments()->create([
            'user_id' => $request->user()->id, 'message' => $data['message'],
            'is_internal' => $request->boolean('is_internal'), 'attachment_path' => $path,
            'attachment_name' => $attachment?->getClientOriginalName(),
            'attachment_mime' => $attachment?->getMimeType(),
        ]);

        return back()->with('status', 'Seguimiento agregado.');
    }

    public function attachment(Request $request, EquipmentIncident $incident, EquipmentIncidentComment $comment)
    {
        $site = $this->site($request);
        $this->authorizeIncident($request, $site->id, $incident);
        abort_unless((int) $comment->equipment_incident_id === (int) $incident->id, 404);
        $disk = Storage::disk('local');
        abort_unless($comment->attachment_path && $disk->exists($comment->attachment_path), 404);

        return $disk->download($comment->attachment_path, $comment->attachment_name, [
            'Content-Type' => $comment->attachment_mime, 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function site(Request $request)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 403);

        return $site;
    }

    private function users(int $siteId)
    {
        return User::query()->where('is_enabled', true)->where(fn ($query) => $query->where('is_system_admin', true)
            ->orWhereHas('sites', fn ($sites) => $sites->whereKey($siteId)))->orderBy('name')->get(['id', 'name']);
    }

    private function authorizeAsset(int $siteId, EquipmentAsset $asset): void
    {
        abort_unless((int) $asset->site_id === $siteId, 404);
    }

    private function authorizeIncident(Request $request, int $siteId, EquipmentIncident $incident): void
    {
        abort_unless((int) $incident->site_id === $siteId, 404);
        if (! $request->user()->hasPermission('equipment-support.view')) {
            abort_unless((int) $incident->created_by === (int) $request->user()->id, 403);
        }
    }
}
