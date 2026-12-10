<?php

namespace App\Http\Controllers;

use App\Models\ClinicalEntry;
use App\Models\Cie10Code;
use App\Models\Patient;
use App\Support\WorkSite;
use App\Support\DateRange;
use App\Support\PrivateImage;
use App\Support\PrescriptionDispensing;
use App\Support\AuxiliaryExamStorage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ClinicalHistoryController extends Controller
{
    public function searchCie10(Request $request)
    {
        abort_unless(WorkSite::current($request), 403);
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $term = trim($data['q']);
        $codes = Cie10Code::query()->where(fn ($query) => $query
            ->where('code', 'like', $term.'%')->orWhere('description', 'like', '%'.$term.'%'))
            ->orderByRaw('case when code = ? then 0 when code like ? then 1 else 2 end', [$term, $term.'%'])
            ->orderBy('code')->limit(20)->get(['id', 'code', 'description']);

        return response()->json($codes);
    }

    public function searchMedications(Request $request)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 403);
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $term = trim($data['q']);
        $pattern = '%'.$term.'%';

        $medications = DB::table('medications')->where('site_id', $site->id)->where('inventory_type', 'medication')->where('active', true)
            ->where(fn ($query) => $query->where('code', 'like', $pattern)
                ->orWhere('description', 'like', $pattern)
                ->orWhere('presentation', 'like', $pattern))
            ->orderByRaw('case when code = ? then 0 when code like ? then 1 else 2 end', [$term, $term.'%'])
            ->orderBy('description')->limit(20)
            ->get(['id', 'code', 'description', 'presentation', 'stock']);

        return response()->json($medications);
    }

    public function queue(Request $request)
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'completed', 'all'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $site = WorkSite::current($request);
        $status = $data['status'] ?? 'pending';
        $dates = DateRange::fromRequest($request, 'date');
        $search = $data['q'] ?? '';
        $orders = null;
        if ($site) {
            $query = DB::table('attention_orders as o')
                ->join('patients as p', 'p.id', '=', 'o.patient_id')
                ->where('o.site_id', $site->id)->whereNull('o.deleted_at')
                ->select('o.id', 'o.created_at', 'o.completed_at', 'p.first_names', 'p.last_names', 'p.document_number')
                ->selectSub(
                    ClinicalEntry::whereColumn('attention_order_id', 'o.id')->where('is_draft', false)->selectRaw('count(*)'),
                    'evolution_count',
                )->selectSub(
                    ClinicalEntry::whereColumn('attention_order_id', 'o.id')
                        ->orderByDesc('is_draft')->orderByDesc('occurred_at')->orderByDesc('id')->limit(1)->select('id'),
                    'entry_id',
                );
            if ($status !== 'all') {
                $status === 'pending' ? $query->whereNull('o.completed_at') : $query->whereNotNull('o.completed_at');
            }
            if ($search !== '') {
                foreach (preg_split('/\s+/', $search) as $term) {
                    $pattern = '%'.$term.'%';
                    $query->where(fn ($q) => $q->where('p.document_number', 'like', $pattern)
                        ->orWhere('p.first_names', 'like', $pattern)->orWhere('p.last_names', 'like', $pattern));
                }
            }
            $dates->apply($query, 'o.created_at');
            $orders = ($status === 'pending' ? $query->orderBy('o.id') : $query->orderByDesc('o.id'))->paginate(20)->withQueryString();
        }

        return view('clinical-history.queue', compact('site', 'status', 'search', 'orders', 'dates'));
    }

    public function auxiliarySearch(Request $request)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 403);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'category' => ['nullable', Rule::in(['laboratory', 'radiology'])]]);
        $search = trim($filters['q'] ?? '');
        $category = $filters['category'] ?? '';
        $query = DB::table('auxiliary_exam_files as f')->join('patients as p', 'p.id', '=', 'f.patient_id')
            ->join('attention_orders as o', 'o.id', '=', 'f.attention_order_id')->join('users as u', 'u.id', '=', 'f.uploaded_by')
            ->where('p.company_id', $site->company_id);
        if ($search !== '') foreach (preg_split('/\s+/', $search) as $term) {
            $pattern = '%'.$term.'%';
            $query->where(fn ($match) => $match->where('p.document_number', 'like', $pattern)->orWhere('p.first_names', 'like', $pattern)
                ->orWhere('p.last_names', 'like', $pattern)->orWhere('f.title', 'like', $pattern)->orWhere('f.original_name', 'like', $pattern));
        }
        if ($category !== '') $query->where('f.category', $category);
        $files = $query->orderByDesc('f.exam_date')->orderByDesc('f.id')->select('f.*', 'p.first_names', 'p.last_names', 'p.document_number', 'u.name as uploader')->paginate(20)->withQueryString();
        return view('clinical-history.auxiliary-search', compact('files', 'search', 'category'));
    }

    public function index(Request $request, int $order)
    {
        $record = $this->order($request, $order);
        if ($request->query('tab') === 'auxiliares') {
            $filters = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'category' => ['nullable', Rule::in(['laboratory', 'radiology'])]]);
            $query = DB::table('auxiliary_exam_files as f')->join('users as u', 'u.id', '=', 'f.uploaded_by')
                ->where('f.patient_id', $record->patient_id);
            if ($search = trim($filters['q'] ?? '')) $query->where(fn ($match) => $match->where('f.title', 'like', '%'.$search.'%')->orWhere('f.original_name', 'like', '%'.$search.'%'));
            if ($category = $filters['category'] ?? '') $query->where('f.category', $category);
            $auxiliaryFiles = $query->orderByDesc('f.exam_date')->orderByDesc('f.id')->select('f.*', 'u.name as uploader')->paginate(20)->withQueryString();
            return view('clinical-history.index', ['order' => $record] + compact('auxiliaryFiles', 'search', 'category'));
        }
        if ($request->query('tab') === 'receta') {
            $prescriptions = DB::table('prescriptions')->where('attention_order_id', $order)->latest('id')->get();
            $canPrescribe = !$record->completed_at && $request->user()->hasPermission('clinical-history.edit');
            $site = WorkSite::current($request);
            $hasMedications = $canPrescribe && DB::table('medications')->where('site_id', $site->id)->where('inventory_type', 'medication')->where('active', true)->exists();
            $oldMedicationIds = collect($request->old('items', []))->pluck('medication_id')->filter()->unique();
            $medications = $canPrescribe && $oldMedicationIds->isNotEmpty()
                ? DB::table('medications')->where('site_id', $site->id)->where('inventory_type', 'medication')->whereIn('id', $oldMedicationIds)
                    ->get(['id', 'code', 'description', 'presentation', 'stock'])
                : collect();
            $diagnosis = $canPrescribe ? $this->latestDiagnosis($order) : null;

            return view('clinical-history.index', ['order' => $record] + compact('prescriptions', 'canPrescribe', 'hasMedications', 'medications', 'diagnosis'));
        }
        if ($request->query('tab') === 'descanso') {
            $leave = DB::table('medical_leaves')->where('attention_order_id', $order)->first();
            $canIssueLeave = !$record->completed_at && $request->user()->hasPermission('clinical-history.edit')
                && (!$leave || (int) $leave->user_id === (int) $request->user()->id);
            $diagnosis = $leave ? $leave->diagnosis : ($canIssueLeave ? $this->latestDiagnosis($order) : null);

            return view('clinical-history.index', ['order' => $record] + compact('leave', 'canIssueLeave', 'diagnosis'));
        }
        if ($request->query('tab') === 'dieta') {
            $diet = DB::table('diet_requests')->where('attention_order_id', $order)->first();
            $canEditDiet = !$record->completed_at && $request->user()->hasPermission('clinical-history.edit')
                && (!$diet || (int) $diet->user_id === (int) $request->user()->id);
            $historyDiagnoses = $canEditDiet ? $this->entries($order)->where('is_draft', false)
                ->with('diagnoses.code')->latest('occurred_at')->latest('id')->get()
                ->flatMap(fn (ClinicalEntry $entry) => $this->entryDiagnoses($entry))->filter()->unique()->values() : collect();
            return view('clinical-history.index', ['order' => $record] + compact('diet', 'canEditDiet', 'historyDiagnoses'));
        }
        if ($request->query('tab') === 'referencia') {
            $referral = DB::table('clinical_referrals')->where('attention_order_id', $order)->first();
            $canEditReferral = !$record->completed_at && $request->user()->hasPermission('clinical-history.edit')
                && (!$referral || (int) $referral->user_id === (int) $request->user()->id);
            $latest = $this->entries($order)->where('is_draft', false)->with('diagnoses.code')
                ->latest('occurred_at')->latest('id')->first();
            $referralDefaults = $this->referralDefaults($latest);

            return view('clinical-history.index', ['order' => $record] + compact('referral', 'canEditReferral', 'referralDefaults'));
        }
        if ($request->query('tab') === 'historial') {
            $site = WorkSite::current($request);
            $visits = DB::table('attention_orders as o')->join('sites as visit_site', 'visit_site.id', '=', 'o.site_id')
                ->where('visit_site.company_id', $site->company_id)
                ->where('o.patient_id', $record->patient_id)->whereNull('o.deleted_at')
                ->whereExists(ClinicalEntry::whereColumn('attention_order_id', 'o.id')->where('is_draft', false)->select('id'))
                ->orderByDesc('o.created_at')->orderByDesc('o.id')->limit(10)
                ->get(['o.id', 'o.created_at', 'o.completed_at']);

            return view('clinical-history.index', ['order' => $record, 'visits' => $visits]);
        }
        $entries = $this->entries($order)->with(['author', 'diagnoses.code'])
            ->orderByDesc('occurred_at')->orderByDesc('id')->paginate(15)->appends(['tab' => 'historia']);

        return view('clinical-history.index', ['order' => $record, 'entries' => $entries,
            'hasEntries' => $this->entries($order)->where('is_draft', false)->exists()]);
    }

    public function uploadAuxiliaryExams(Request $request, int $order, AuxiliaryExamStorage $storage)
    {
        $record = $this->order($request, $order);
        $data = $request->validate([
            'category' => ['required', Rule::in(['laboratory', 'radiology'])],
            'exam_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today('America/Lima')->toDateString()],
            'title' => ['required', 'string', 'max:180'],
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20480'],
        ], ['files.*.mimes' => 'Solo se permiten archivos PDF o imágenes JPG, PNG y WEBP.']);
        $patient = Patient::findOrFail($record->patient_id);
        $patientFolder = Str::slug($patient->document_number.'-'.$patient->last_names.'-'.$patient->first_names);
        $storedFiles = [];
        try {
            if ($storage->isGoogleDrive()) $storage->testConnection();
            DB::transaction(function () use ($data, $storage, $patientFolder, $patient, $order, $request, &$storedFiles) {
                foreach ($data['files'] as $file) {
                    $stored = $storage->store($file, $patientFolder, $data['exam_date'], $data['category'] === 'laboratory' ? 'Laboratorio' : 'Radiologia');
                    $storedFiles[] = $stored;
                    DB::table('auxiliary_exam_files')->insert([
                        'patient_id' => $patient->id, 'attention_order_id' => $order, 'uploaded_by' => $request->user()->id,
                        'category' => $data['category'], 'exam_date' => $data['exam_date'], 'title' => $data['title'],
                        'original_name' => $file->getClientOriginalName(), 'mime_type' => $stored['mime_type'], 'size' => $stored['size'],
                        'storage_disk' => $stored['disk'], 'storage_path' => $stored['path'], 'drive_file_id' => $stored['drive_id'],
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            });
        } catch (Throwable $exception) {
            foreach ($storedFiles as $stored) $storage->delete($stored);
            report($exception);
            $message = str_contains($exception->getMessage(), 'storageQuotaExceeded')
                ? 'La cuenta de servicio no tiene espacio para archivos. Usa una Unidad compartida de Google Workspace o conecta una cuenta con almacenamiento.'
                : (str_contains($exception->getMessage(), '403')
                    ? 'Google Drive rechazó la carga. Comparte la carpeta como Editor con la cuenta de servicio y vuelve a probar la conexión en Configuración.'
                    : 'No se pudo guardar el archivo en Google Drive. Revisa la conexión en Configuración e inténtalo nuevamente.');
            throw ValidationException::withMessages(['files' => $message]);
        }
        return redirect()->route('clinical-history.index', ['order' => $order, 'tab' => 'auxiliares'])->with('status', count($data['files']).' resultado(s) auxiliar(es) subido(s).');
    }

    public function previewAuxiliaryExam(Request $request, int $order, int $file, AuxiliaryExamStorage $storage)
    {
        $record = $this->order($request, $order);
        $document = DB::table('auxiliary_exam_files')->where('id', $file)->where('patient_id', $record->patient_id)->first();
        abort_unless($document, 404);
        return response($storage->content($document), 200, [
            'Content-Type' => $document->mime_type, 'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.addslashes($document->original_name).'"',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function savePrescription(Request $request, int $order)
    {
        $this->order($request, $order);
        $data = $request->validate([
            'submission_id' => ['required', 'uuid'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*' => ['required', 'array:medication_id,quantity,posology'],
            'items.*.medication_id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'items.*.posology' => ['required', 'string', 'max:500'],
        ], [], [
            'items.*.medication_id' => 'medicamento',
            'items.*.quantity' => 'cantidad prescrita',
            'items.*.posology' => 'dosis y frecuencia',
        ]);
        $site = WorkSite::current($request);
        $user = $request->user();
        DB::transaction(function () use ($request, $order, $data, $site, $user) {
            $record = $this->order($request, $order, lock: true);
            if (DB::table('prescriptions')->where('attention_order_id', $order)->where('submission_id', $data['submission_id'])->exists()) {
                return;
            }
            abort_if($record->completed_at, 409, 'La atención está finalizada.');
            $medications = DB::table('medications')->where('site_id', $site->id)->where('inventory_type', 'medication')
                ->whereIn('id', array_column($data['items'], 'medication_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($data['items'] as $index => $item) {
                $medication = $medications->get($item['medication_id']);
                if (!$medication || !$medication->active) {
                    throw ValidationException::withMessages(["items.$index.medication_id" => 'Selecciona un medicamento activo de esta sede.']);
                }
                if ($item['quantity'] > $medication->stock) {
                    throw ValidationException::withMessages(["items.$index.quantity" =>
                        "{$medication->description}: stock insuficiente. Disponible: {$medication->stock}."]);
                }
            }

            $timestamp = now();
            $prescription = DB::table('prescriptions')->insertGetId([
                'attention_order_id' => $order, 'user_id' => $user->id, 'submission_id' => $data['submission_id'],
                'diagnosis' => $data['diagnosis'] ?? null, 'instructions' => $data['instructions'] ?? null,
                'medical_stamp_path' => $user->medical_stamp_path, 'created_at' => $timestamp,
            ]);
            foreach ($data['items'] as $item) {
                $medication = $medications->get($item['medication_id']);
                DB::table('prescription_items')->insert([
                    'prescription_id' => $prescription, 'medication_id' => $medication->id,
                    'code' => $medication->code, 'description' => $medication->description, 'presentation' => $medication->presentation,
                    'quantity' => $item['quantity'], 'posology' => $item['posology'],
                ]);
            }
        }, 3);

        return redirect()->route('clinical-history.index', ['order' => $order, 'tab' => 'receta'])
            ->with('status', 'Receta enviada a la cola de Farmacia.');
    }

    public function prescriptionPdf(Request $request, int $order, int $prescription)
    {
        $record = $this->order($request, $order);
        $site = WorkSite::current($request);
        $recipe = DB::table('prescriptions')->where('attention_order_id', $order)->where('id', $prescription)->first();
        abort_unless($recipe, 404);
        $items = DB::table('prescription_items as i')->where('i.prescription_id', $prescription)
            ->select('i.*')->selectSub(PrescriptionDispensing::deliveredQuantity(), 'delivered_quantity')->orderBy('i.id')->get();
        $logo = PrivateImage::dataUri($site->company->logo_path);
        $stamp = PrivateImage::dataUri($recipe->medical_stamp_path);
        $viewData = [
            'order' => $record, 'patient' => Patient::findOrFail($record->patient_id), 'recipe' => $recipe,
        ] + compact('site', 'items', 'logo', 'stamp');
        $pdf = $this->renderTwoCopyPdf('clinical-history.prescription-pdf', $viewData);
        $filename = sprintf('receta-RM-%06d.pdf', $prescription);
        $response = $request->boolean('preview') ? $pdf->stream($filename) : $pdf->download($filename);

        return $response->header('Cache-Control', 'private, no-store')->header('X-Frame-Options', 'SAMEORIGIN');
    }

    public function pdf(Request $request, int $order)
    {
        $record = $this->order($request, $order);
        $entries = $this->entries($order)->where('is_draft', false)->with(['author', 'diagnoses.code'])
            ->orderBy('occurred_at')->orderBy('id')->get();
        abort_if($entries->isEmpty(), 404);

        $site = WorkSite::current($request);
        $patient = Patient::findOrFail($record->patient_id);
        $logo = PrivateImage::dataUri($site->company->logo_path);
        $stamps = $entries->map(fn (ClinicalEntry $entry) => $entry->stampPath())->filter()->unique()
            ->mapWithKeys(fn ($path) => [$path => PrivateImage::dataUri($path)]);
        $pdf = Pdf::loadView('clinical-history.pdf', [
            'order' => $record, 'entries' => $entries, 'site' => $site, 'patient' => $patient, 'logo' => $logo, 'stamps' => $stamps,
        ])->setPaper('a4');
        $pdf->render();
        $engine = $pdf->getDomPDF();
        $engine->getCanvas()->page_text(485, 806, 'Página {PAGE_NUM} de {PAGE_COUNT}',
            $engine->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.31, 0.39, 0.48]);
        $filename = sprintf('historia-OA-%06d.pdf', $order);
        $response = $request->boolean('preview') ? $pdf->stream($filename) : $pdf->download($filename);

        return $response->header('Cache-Control', 'private, no-store')->header('X-Frame-Options', 'SAMEORIGIN');
    }

    public function documents(Request $request, int $order)
    {
        $this->order($request, $order);
        $documents = collect();
        if ($this->entries($order)->where('is_draft', false)->exists()) {
            $documents->push([
                'label' => 'Historia clínica',
                'preview' => route('clinical-history.pdf', ['order' => $order, 'preview' => 1]),
                'download' => route('clinical-history.pdf', $order),
            ]);
        }
        DB::table('prescriptions')->where('attention_order_id', $order)->orderBy('id')->get(['id'])->each(function ($prescription) use ($documents, $order) {
            $documents->push([
                'label' => sprintf('Receta RM-%06d', $prescription->id),
                'preview' => route('clinical-history.prescriptions.pdf', ['order' => $order, 'prescription' => $prescription->id, 'preview' => 1]),
                'download' => route('clinical-history.prescriptions.pdf', [$order, $prescription->id]),
            ]);
        });
        foreach ([
            ['medical_leaves', 'Descanso médico', 'clinical-history.medical-leave.pdf'],
            ['diet_requests', 'Dieta', 'clinical-history.diet.pdf'],
            ['clinical_referrals', 'Referencia', 'clinical-history.referral.pdf'],
        ] as [$table, $label, $route]) {
            if (!DB::table($table)->where('attention_order_id', $order)->exists()) continue;
            $documents->push(['label' => $label, 'preview' => route($route, ['order' => $order, 'preview' => 1]),
                'download' => route($route, $order)]);
        }

        return response()->json(['documents' => $documents]);
    }

    public function saveMedicalLeave(Request $request, int $order)
    {
        $this->order($request, $order);
        $data = $request->validate([
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'diagnosis' => ['required', 'string', 'max:1500'],
        ], [], ['starts_on' => 'fecha de inicio', 'ends_on' => 'fecha de término', 'diagnosis' => 'diagnóstico']);
        $user = $request->user();
        DB::transaction(function () use ($request, $order, $data, $user) {
            $record = $this->order($request, $order, lock: true);
            abort_if($record->completed_at, 409, 'La atención está finalizada.');
            $query = DB::table('medical_leaves')->where('attention_order_id', $order);
            $leave = $query->first();
            if ($leave) {
                abort_unless((int) $leave->user_id === (int) $user->id, 403);
                $query->update($data + ['updated_at' => now()]);

                return;
            }
            DB::table('medical_leaves')->insert($data + [
                'attention_order_id' => $order, 'user_id' => $user->id,
                'medical_stamp_path' => $user->medical_stamp_path, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);

        return redirect()->route('clinical-history.index', ['order' => $order, 'tab' => 'descanso'])
            ->with('status', 'Descanso médico guardado.');
    }

    public function saveDiet(Request $request, int $order)
    {
        $this->order($request, $order);
        $data = $request->validate([
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'diagnosis' => ['nullable', 'string', 'max:1500'],
            'diet_type' => ['nullable', 'string', 'max:180'],
            'instructions' => ['nullable', 'string', 'max:1500'],
        ], [], ['starts_on' => 'fecha de inicio', 'ends_on' => 'fecha de término', 'diet_type' => 'tipo de dieta']);
        $data += ['diagnosis' => null, 'diet_type' => null, 'instructions' => null];
        $user = $request->user();
        DB::transaction(function () use ($request, $order, $data, $user) {
            $record = $this->order($request, $order, lock: true);
            abort_if($record->completed_at, 409, 'La atención está finalizada.');
            $query = DB::table('diet_requests')->where('attention_order_id', $order);
            $diet = $query->first();
            $values = [
                'user_id' => $user->id, 'medical_stamp_path' => $user->medical_stamp_path,
                'created_at' => now(),
            ];
            if ($diet) {
                abort_unless((int) $diet->user_id === (int) $user->id, 403);
                $values = [];
            }
            $query->updateOrInsert(['attention_order_id' => $order], $data + $values + ['updated_at' => now()]);
        }, 3);

        return redirect()->route('clinical-history.index', ['order' => $order, 'tab' => 'dieta'])
            ->with('status', 'Solicitud de dieta guardada.');
    }

    public function dietPdf(Request $request, int $order)
    {
        $record = $this->order($request, $order);
        $diet = DB::table('diet_requests')->where('attention_order_id', $order)->first();
        abort_unless($diet, 404);
        $site = WorkSite::current($request);
        $issued = Carbon::parse($diet->created_at)->setTimezone('America/Lima');
        $patient = Patient::findOrFail($record->patient_id);
        $age = (int) $patient->birth_date->diffInYears($issued->toDateString());
        $logo = PrivateImage::dataUri($site->company->logo_path);
        $stamp = PrivateImage::dataUri($diet->medical_stamp_path);
        $pdf = Pdf::loadView('clinical-history.diet-pdf', ['order' => $record] +
            compact('diet', 'site', 'issued', 'patient', 'age', 'logo', 'stamp'))->setPaper('a4');
        $filename = sprintf('solicitud-dieta-SD-%06d.pdf', $diet->id);
        $response = $request->boolean('preview') ? $pdf->stream($filename) : $pdf->download($filename);

        return $response->header('Cache-Control', 'private, no-store')->header('X-Frame-Options', 'SAMEORIGIN');
    }

    public function saveReferral(Request $request, int $order)
    {
        $this->order($request, $order);
        $data = $request->validate([
            'referred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.WorkSite::date()],
            'destination' => ['nullable', 'string', 'max:180'],
            'specialty' => ['nullable', 'string', 'max:180'],
            'anamnesis' => ['required', 'string', 'max:5000'],
            'medical_background' => ['nullable', 'string', 'max:5000'],
            'blood_pressure' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]{1,3}\s*\/\s*[0-9]{1,3}$/'],
            'heart_rate' => ['nullable', 'integer', 'between:1,300'],
            'respiratory_rate' => ['nullable', 'integer', 'between:1,100'],
            'temperature' => ['nullable', 'numeric', 'between:25,45'],
            'oxygen_saturation' => ['nullable', 'decimal:0,2', 'between:1,100'],
            'physical_exam' => ['nullable', 'string', 'max:5000'],
            'diagnoses' => ['required', 'string', 'max:5000'],
            'treatment' => ['nullable', 'string', 'max:5000'],
            'requested_service' => ['required', 'string', 'max:5000'],
            'receiving_doctor' => ['nullable', 'string', 'max:180'],
        ], [], [
            'referred_on' => 'fecha', 'medical_background' => 'antecedentes', 'blood_pressure' => 'presión arterial',
            'heart_rate' => 'frecuencia cardiaca', 'respiratory_rate' => 'frecuencia respiratoria',
            'oxygen_saturation' => 'saturación de oxígeno', 'physical_exam' => 'examen físico',
            'requested_service' => 'servicio solicitado', 'receiving_doctor' => 'médico que recepciona',
        ]);
        $user = $request->user();
        DB::transaction(function () use ($request, $order, $data, $user) {
            $record = $this->order($request, $order, lock: true);
            abort_if($record->completed_at, 409, 'La atención está finalizada.');
            $query = DB::table('clinical_referrals')->where('attention_order_id', $order);
            $referral = $query->first();
            $creation = [];
            if ($referral) {
                abort_unless((int) $referral->user_id === (int) $user->id, 403);
            } else {
                $creation = ['user_id' => $user->id, 'medical_stamp_path' => $user->medical_stamp_path, 'created_at' => now()];
            }
            $query->updateOrInsert(['attention_order_id' => $order], $data + $creation + ['updated_at' => now()]);
        }, 3);

        return redirect()->route('clinical-history.index', ['order' => $order, 'tab' => 'referencia'])
            ->with('status', 'Hoja de referencia guardada.');
    }

    public function referralPdf(Request $request, int $order)
    {
        $record = $this->order($request, $order);
        $referral = DB::table('clinical_referrals as r')->join('users as u', 'u.id', '=', 'r.user_id')
            ->where('r.attention_order_id', $order)->first(['r.*', 'u.name as referrer']);
        abort_unless($referral, 404);
        $site = WorkSite::current($request);
        $patient = Patient::findOrFail($record->patient_id);
        $issued = Carbon::parse($referral->referred_on, 'America/Lima');
        $age = (int) $patient->birth_date->diffInYears($issued->toDateString());
        $logo = PrivateImage::dataUri($site->company->logo_path);
        $stamp = PrivateImage::dataUri($referral->medical_stamp_path);
        $pdf = Pdf::loadView('clinical-history.referral-pdf', ['order' => $record] +
            compact('referral', 'site', 'patient', 'issued', 'age', 'logo', 'stamp'))->setPaper('a4');
        $filename = sprintf('referencia-REF-%06d.pdf', $referral->id);
        $response = $request->boolean('preview') ? $pdf->stream($filename) : $pdf->download($filename);

        return $response->header('Cache-Control', 'private, no-store')->header('X-Frame-Options', 'SAMEORIGIN');
    }

    public function medicalLeavePdf(Request $request, int $order)
    {
        $record = $this->order($request, $order);
        $site = WorkSite::current($request);
        $leave = DB::table('medical_leaves')->where('attention_order_id', $order)->first();
        abort_unless($leave, 404);
        $start = Carbon::parse($leave->starts_on, 'America/Lima');
        $end = Carbon::parse($leave->ends_on, 'America/Lima');
        $issued = Carbon::parse($leave->created_at)->setTimezone('America/Lima');
        $days = (int) $start->diffInDays($end) + 1;
        $logo = PrivateImage::dataUri($site->company->logo_path);
        $stamp = PrivateImage::dataUri($leave->medical_stamp_path);
        $pdf = $this->renderTwoCopyPdf('clinical-history.medical-leave-pdf', ['order' => $record] +
            compact('leave', 'site', 'start', 'end', 'issued', 'days', 'logo', 'stamp'));
        $filename = sprintf('descanso-medico-DM-%06d.pdf', $leave->id);
        $response = $request->boolean('preview') ? $pdf->stream($filename) : $pdf->download($filename);

        return $response->header('Cache-Control', 'private, no-store')->header('X-Frame-Options', 'SAMEORIGIN');
    }

    public function form(Request $request, int $order, int $entry)
    {
        $record = $this->order($request, $order);
        abort_if($record->completed_at, 409, 'La atención está finalizada.');
        $clinical = $this->entries($order)->with('diagnoses.code')->findOrFail($entry);

        $diagnoses = $this->formDiagnoses($request, $clinical);

        return view('clinical-history.form', [
            'order' => $record, 'entry' => $clinical,
            'diagnoses' => $diagnoses,
        ]);
    }

    public function show(Request $request, int $order, int $entry)
    {
        $record = $this->order($request, $order);
        $clinical = $this->entries($order)->with(['author', 'diagnoses.code'])->findOrFail($entry);

        return response()->view('clinical-history.show', [
            'order' => $record, 'entry' => $clinical, 'stamp' => PrivateImage::dataUri($clinical->stampPath()),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $request, int $order, int $entry)
    {
        $this->order($request, $order);
        $rules = [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.WorkSite::date()],
            'time' => ['required', 'date_format:H:i'],
            'medical_history' => ['nullable', 'string', 'max:5000'],
            'allergy_status' => ['nullable', Rule::in(array_keys(Patient::ALLERGY_OPTIONS))],
            'allergies' => ['nullable', 'required_if:allergy_status,reported', 'string', 'max:3000'],
            'illness_duration' => ['nullable', 'string', 'max:180'],
            'onset' => ['nullable', 'string', 'max:180'],
            'blood_pressure' => ['nullable', 'string', 'regex:/^[0-9]{1,3}\s*\/\s*[0-9]{1,3}$/'],
            'diagnoses_present' => ['sometimes', 'boolean'],
            'diagnoses' => ['sometimes', 'array', 'max:25'],
            'diagnoses.*.cie10_code_id' => ['required', 'integer', 'distinct', 'exists:cie10_codes,id'],
            'diagnoses.*.clinical_description' => ['sometimes', 'required', 'string', 'max:2000'],
            'diagnoses.*.treatment' => ['required', 'string', 'max:5000'],
        ];
        foreach (['symptoms', 'physical_exam', 'diagnosis', 'treatment'] as $field) {
            $rules[$field] = ['nullable', 'string', 'max:5000'];
        }
        foreach (ClinicalEntry::MEASUREMENTS as $field => [, $max, $decimal]) {
            $rules[$field] = ['nullable', $decimal ? 'decimal:0,2' : 'integer', 'min:0', 'max:'.$max];
        }
        $data = $request->validate($rules, [
            'blood_pressure.regex' => 'Ingresa ambas medidas de presión con el formato 120/80.',
            'diagnoses.*.cie10_code_id.exists' => 'Selecciona un código CIE-10 válido.',
            'diagnoses.*.cie10_code_id.distinct' => 'El mismo diagnóstico CIE-10 no puede repetirse.',
            'diagnoses.*.treatment.required' => 'Completa el tratamiento de cada diagnóstico seleccionado.',
        ]);
        if (array_key_exists('blood_pressure', $data)) {
            [$data['systolic'], $data['diastolic']] = $data['blood_pressure'] === null
                ? [null, null] : array_map(fn ($value) => (int) trim($value), explode('/', $data['blood_pressure']));
        }
        $syncDiagnoses = $request->boolean('diagnoses_present') || array_key_exists('diagnoses', $data);
        $diagnoses = $data['diagnoses'] ?? [];
        $data['occurred_at'] = Carbon::createFromFormat('!Y-m-d H:i', $data['date'].' '.$data['time'], 'America/Lima')
            ->setTimezone(config('app.timezone'));
        unset($data['date'], $data['time'], $data['blood_pressure'], $data['diagnoses_present'], $data['diagnoses']);
        if (array_key_exists('allergy_status', $data) && $data['allergy_status'] !== 'reported') {
            $data['allergies'] = null;
        }

        $record = DB::transaction(function () use ($request, $order, $entry, $data, $syncDiagnoses, $diagnoses) {
            $header = $this->order($request, $order, lock: true);
            abort_if($header->completed_at, 409, 'La atención está finalizada.');
            $clinical = $this->entries($order)->lockForUpdate()->findOrFail($entry);
            $clinical->fill($data);
            if ($clinical->is_draft) {
                $clinical->forceFill([
                    'created_by' => $request->user()->id, 'is_draft' => false,
                    'medical_stamp_path' => $request->user()->medical_stamp_path,
                ]);
            } else {
                $clinical->updated_by = $request->user()->id;
                if (!$clinical->medical_stamp_path && (int) $clinical->created_by === (int) $request->user()->id) {
                    $clinical->medical_stamp_path = $request->user()->medical_stamp_path;
                }
            }
            $clinical->save();
            if ($syncDiagnoses) {
                $clinical->diagnoses()->delete();
                $clinical->diagnoses()->createMany($diagnoses);
            }

            return $clinical;
        }, 3);

        return redirect()->route('clinical-history.show', [$order, $record])
            ->with('status', 'Historia clínica guardada.');
    }

    private function formDiagnoses(Request $request, ?ClinicalEntry $entry): array
    {
        if (!$request->session()->hasOldInput('diagnoses_present')) {
            return $entry?->diagnoses->map(fn ($row) => [
                'cie10_code_id' => $row->cie10_code_id, 'code' => $row->code->code,
                'description' => $row->clinical_description ?? $row->code->description, 'treatment' => $row->treatment,
            ])->all() ?? [];
        }

        $old = collect((array) $request->session()->getOldInput('diagnoses', []))->filter(fn ($row) => is_array($row))->take(25);
        $ids = $old->pluck('cie10_code_id')->filter(fn ($id) => is_scalar($id) && ctype_digit((string) $id));
        $codes = Cie10Code::whereIn('id', $ids)->get()->keyBy('id');

        return $old->flatMap(function (array $row) use ($codes) {
            $id = $row['cie10_code_id'] ?? null;
            $code = is_scalar($id) ? $codes->get($id) : null;

            return $code ? [[
                'cie10_code_id' => $code->id, 'code' => $code->code,
                'description' => array_key_exists('clinical_description', $row)
                    ? (is_string($row['clinical_description']) ? $row['clinical_description'] : '')
                    : $code->description,
                'treatment' => is_string($row['treatment'] ?? null) ? $row['treatment'] : '',
            ]] : [];
        })->values()->all();
    }

    public function destroy(Request $request, int $order, int $entry)
    {
        DB::transaction(function () use ($request, $order, $entry) {
            $header = $this->order($request, $order, lock: true);
            abort_if($header->completed_at, 409, 'La atención está finalizada.');
            $clinical = $this->entries($order)->lockForUpdate()->findOrFail($entry);
            abort_if($clinical->is_draft, 409, 'La historia inicial todavía no se ha completado.');
            $clinical->deleted_by = $request->user()->id;
            $clinical->save();
            $clinical->delete();
            if (!$this->entries($order)->exists()) {
                $patient = Patient::findOrFail($header->patient_id);
                $draft = new ClinicalEntry($patient->only(['medical_history', 'allergy_status', 'allergies']) + ['occurred_at' => now()]);
                $draft->forceFill(['attention_order_id' => $order, 'created_by' => $request->user()->id, 'is_draft' => true])->save();
            }
        }, 3);

        return redirect()->route('clinical-history.index', $order)->with('status', 'Evolución clínica anulada.');
    }

    public function complete(Request $request, int $order)
    {
        $completed = DB::transaction(function () use ($request, $order) {
            $header = $this->order($request, $order, lock: true);
            if ($header->completed_at) {
                return true;
            }
            if (!$this->entries($order)->where('is_draft', false)->exists()) {
                return false;
            }
            DB::table('attention_orders')->where('id', $order)->update([
                'completed_at' => now(), 'completed_by' => $request->user()->id, 'updated_at' => now(),
            ]);

            return true;
        }, 3);
        if (!$completed) {
            return back()->withErrors(['history' => 'Registra al menos una evolución antes de finalizar la atención.']);
        }

        return redirect()->route('clinical-history.queue')->with('status', 'Atención finalizada.');
    }

    private function order(Request $request, int $order, bool $lock = false)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 404);
        $record = DB::table('attention_orders as o')
            ->join('patients as p', 'p.id', '=', 'o.patient_id')
            ->leftJoin('contractors as c', 'c.id', '=', 'o.contractor_id')
            ->leftJoin('job_positions as j', 'j.id', '=', 'o.job_position_id')
            ->leftJoin('work_areas as a', 'a.id', '=', 'o.work_area_id')
            ->where('o.id', $order)->where('o.site_id', $site->id)->whereNull('o.deleted_at')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first(['o.id', 'o.patient_id', 'o.completed_at', 'o.created_at', 'o.affiliation', 'o.care_type', 'p.first_names', 'p.last_names',
                'p.document_number', 'c.name as contractor', 'j.name as job_title', 'a.name as work_area']);
        abort_unless($record, 404);

        return $record;
    }

    private function entries(int $order)
    {
        return ClinicalEntry::where('attention_order_id', $order);
    }

    private function latestDiagnosis(int $order): ?string
    {
        $entry = $this->entries($order)->where('is_draft', false)
            ->with('diagnoses.code')->latest('occurred_at')->latest('id')->first();
        return $entry ? $this->entryDiagnoses($entry)->implode("\n") : null;
    }

    private function entryDiagnoses(ClinicalEntry $entry): \Illuminate\Support\Collection
    {
        return $entry->diagnoses->isEmpty() ? collect([$entry->diagnosis])->filter()
            : $entry->diagnoses->map(fn ($item) =>
                $item->code->code.' · '.($item->clinical_description ?? $item->code->description));
    }

    private function referralDefaults(?ClinicalEntry $entry): array
    {
        if (!$entry) {
            return [];
        }
        $anamnesis = collect([
            $entry->illness_duration ? 'TE: '.$entry->illness_duration : null,
            $entry->onset ? 'FI: '.$entry->onset : null,
            $entry->symptoms,
        ])->filter()->implode("\n");
        $background = collect([
            $entry->medical_history,
            $entry->allergies ? 'Alergias: '.$entry->allergies : null,
        ])->filter()->implode("\n");

        return [
            'anamnesis' => $anamnesis,
            'medical_background' => $background,
            'blood_pressure' => $entry->systolic !== null || $entry->diastolic !== null
                ? ($entry->systolic ?? '').'/'.($entry->diastolic ?? '') : null,
            'heart_rate' => $entry->heart_rate,
            'respiratory_rate' => $entry->respiratory_rate,
            'temperature' => $entry->temperature,
            'oxygen_saturation' => $entry->oxygen_saturation,
            'physical_exam' => $entry->physical_exam,
            'diagnoses' => $this->entryDiagnoses($entry)->implode("\n"),
            'treatment' => $entry->diagnoses->pluck('treatment')->filter()->implode("\n") ?: $entry->treatment,
        ];
    }

    private function renderTwoCopyPdf(string $view, array $data): \Barryvdh\DomPDF\PDF
    {
        // Dompdf converts CSS pixels using the configured DPI. The paper and cut line stay fixed in points.
        $dpi = 96;
        do {
            $pdf = Pdf::loadView($view, $data)->setPaper('a4')->setOption('dpi', $dpi);
            $pdf->render();
            $dpi = (int) ceil($dpi * 1.25);
        } while ($pdf->getDomPDF()->getCanvas()->get_page_count() > 1);

        return $pdf;
    }
}
