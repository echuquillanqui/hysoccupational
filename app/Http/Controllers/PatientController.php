<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Site;
use App\Support\LaborCatalog;
use App\Support\WorkSite;
use App\Support\DateRange;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'site' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'all'])],
        ]);
        $sites = $this->sites($request)->with('company')->orderBy('name')->get();
        $siteId = $filters['site'] ?? null;
        abort_if($siteId && !$sites->contains('id', $siteId), 403);
        $status = $filters['status'] ?? 'active';
        $query = Patient::with('site.company')->whereIn('site_id', $siteId ? [$siteId] : $sites->modelKeys());
        if ($status !== 'all') {
            $query->where('active', $status === 'active');
        }
        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            foreach (preg_split('/\s+/', $search) as $term) {
                $pattern = '%'.$term.'%';
                $query->where(fn ($nested) => $nested
                    ->where('document_number', 'like', $pattern)
                    ->orWhere('first_names', 'like', $pattern)
                    ->orWhere('last_names', 'like', $pattern)
                    ->orWhere('employee_code', 'like', $pattern));
            }
        }

        $dates = DateRange::fromRequest($request);
        $patients = $dates->apply($query, 'created_at')->orderBy('last_names')->orderBy('first_names')->orderBy('id')->paginate(20)->withQueryString();

        return view('patients.index', compact('patients', 'sites', 'siteId', 'search', 'status', 'dates'));
    }

    public function form(Request $request, ?Patient $patient = null)
    {
        $sites = $this->sites($request)->with('company')->orderBy('name');
        if ($patient?->exists) {
            $this->authorizePatient($request, $patient);
            $sites->where('company_id', $patient->company_id);
        }

        $available = $sites->get();
        $fromOrder = $request->boolean('for_order')
            && $request->user()->hasPermission('attention-orders.view') && $request->user()->hasPermission('attention-orders.create');
        $catalog = $available->isNotEmpty() ? LaborCatalog::names($available->sole()->company_id)
            : ['contractorNames' => [], 'jobNames' => [], 'areaNames' => []];

        return view('patients.form', [
            'patient' => $patient?->exists ? $patient : null, 'sites' => $available, 'fromOrder' => $fromOrder,
        ] + $catalog);
    }

    public function show(Request $request, Patient $patient)
    {
        $this->authorizePatient($request, $patient);

        return view('patients.show', ['patient' => $patient->load('site.company')]);
    }

    public function save(Request $request, ?Patient $patient = null)
    {
        $patient ??= new Patient;
        $editing = $patient->exists;
        $bag = $request->boolean('for_order') && $request->boolean('patient_modal')
            ? ($editing ? 'orderPatientEdit' : 'orderPatientNew') : 'default';
        if ($editing) {
            $this->authorizePatient($request, $patient);
        }
        $scope = $this->sites($request);
        $site = $request->filled('site_id') ? $scope->whereKey($request->integer('site_id'))->first() : $scope->first();
        if ($site && $editing && (int) $site->company_id !== (int) $patient->company_id) {
            $site = null;
        }
        if (!$site) {
            throw ValidationException::withMessages(['site_id' => 'Selecciona una sede autorizada de la empresa del paciente.'])->errorBag($bag);
        }

        if (is_string($request->input('document_number'))) {
            $request->merge(['document_number' => strtoupper(trim($request->input('document_number')))]);
        }
        $documentType = $request->input('document_type');
        $rules = [
            'site_id' => ['nullable', 'integer'],
            'document_type' => ['required', Rule::in(array_keys(Patient::DOCUMENT_TYPES))],
            'document_number' => ['required', 'string', 'max:24',
                $documentType === 'dni' ? 'regex:/^[0-9]{8}$/' : 'regex:/^[A-Z0-9-]{3,24}$/',
                Rule::unique('patients')->where('company_id', $site->company_id)
                    ->where('document_type', is_string($documentType) ? $documentType : '')->ignore($patient->id)],
            'first_names' => ['required', 'string', 'max:100'],
            'last_names' => ['required', 'string', 'max:120'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:'.today('America/Lima')->toDateString()],
            'sex' => ['required', Rule::in(array_keys(Patient::SEX_OPTIONS))],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:180'],
            'address' => ['nullable', 'string', 'max:250'],
        ];
        if ($bag === 'default') {
            $rules += [
            'patient_type' => ['required', Rule::in(array_keys(Patient::PATIENT_TYPES))],
            'contractor' => ['nullable', 'required_if:patient_type,contractor', 'string', 'max:180'],
            'work_area' => ['nullable', 'string', 'max:120'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'employee_code' => ['nullable', 'string', 'max:40'],
            'emergency_name' => ['nullable', 'required_with:emergency_phone,emergency_relationship', 'string', 'max:140'],
            'emergency_relationship' => ['nullable', 'string', 'max:60'],
            'emergency_phone' => ['nullable', 'required_with:emergency_name', 'string', 'max:30'],
            'allergy_status' => ['required', Rule::in(array_keys(Patient::ALLERGY_OPTIONS))],
            'allergies' => ['nullable', 'required_if:allergy_status,reported', 'string', 'max:3000'],
            'medical_history' => ['nullable', 'string', 'max:5000'],
            ];
        }
        $data = $request->validateWithBag($bag, $rules, [
            'document_number.unique' => 'Ya existe un paciente con este documento en la empresa.',
            'document_number.regex' => 'El DNI requiere ocho dígitos. Para otros documentos usa letras, números o guiones.',
            'allergies.required_if' => 'Describe las alergias reportadas.',
            'contractor.required_if' => 'Indica el nombre de la contrata.',
        ]);
        $data['site_id'] = $site->id;
        try {
            DB::transaction(function () use ($request, $patient, $site, $editing, $data, $bag) {
                if ($bag === 'default') {
                    $data['allergies'] = $data['allergy_status'] === 'reported' ? $data['allergies'] : null;
                    $contractor = $data['patient_type'] === 'contractor' ? $data['contractor'] : null;
                    $data['contractor'] = LaborCatalog::remember(LaborCatalog::CONTRACTORS, $site->company_id, $contractor)?->name;
                    $data['job_title'] = LaborCatalog::remember(LaborCatalog::JOBS, $site->company_id, $data['job_title'] ?? null)?->name;
                    $data['work_area'] = LaborCatalog::remember(LaborCatalog::AREAS, $site->company_id, $data['work_area'] ?? null)?->name;
                }
                $patient->fill($data);
                if (!$editing) {
                    $patient->forceFill(['created_by' => $request->user()->id, 'company_id' => $site->company_id]);
                }
                $patient->save();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['document_number' => 'Ya existe un paciente con este documento en la empresa.'])->errorBag($bag);
        }

        if ($request->boolean('for_order') && $request->user()->hasPermission('attention-orders.view')
            && $request->user()->hasPermission('attention-orders.create')) {
            return redirect()->route('attention-orders.create', ['patient' => $patient->id])
                ->with('status', $editing ? 'Paciente actualizado y seleccionado para la orden.' : 'Paciente registrado y seleccionado para la orden.');
        }

        return redirect()->route('patients.show', $patient)
            ->with('status', $editing ? 'Paciente actualizado.' : 'Paciente registrado.');
    }

    public function status(Request $request, Patient $patient)
    {
        $this->authorizePatient($request, $patient);
        $data = $request->validate(['active' => ['required', 'boolean']]);
        $patient->forceFill(['active' => (bool) $data['active']])->save();

        return back()->with('status', $patient->active ? 'Paciente activado.' : 'Paciente desactivado.');
    }

    private function sites(Request $request)
    {
        $site = WorkSite::current($request);

        return $site ? Site::query()->whereKey($site->id) : Site::query()->whereRaw('1 = 0');
    }

    private function authorizePatient(Request $request, Patient $patient): void
    {
        abort_unless($this->sites($request)->whereKey($patient->site_id)->exists(), 404);
    }
}
