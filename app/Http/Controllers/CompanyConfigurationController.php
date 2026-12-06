<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Site;
use App\Support\DateRange;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class CompanyConfigurationController extends Controller
{
    public function index(Request $request)
    {
        $dates = DateRange::fromRequest($request);
        $selected = $request->filled('company')
            ? Company::with(['sites' => fn ($query) => $dates->apply($query, 'created_at')->orderBy('name')])->findOrFail($request->integer('company'))
            : null;

        return view('configuration.companies', [
            'companies' => $selected ? null : $dates->apply(Company::withCount('sites'), 'created_at')->orderBy('legal_name')->orderBy('id')->paginate(15)->withQueryString(),
            'selected' => $selected,
            'dates' => $dates,
        ]);
    }

    public function storeCompany(Request $request, ?Company $company = null)
    {
        $company ??= new Company;
        $editing = $company->exists;
        $bag = $editing ? 'company'.$company->id : 'company';
        $data = $request->validateWithBag($bag, [
            'ruc' => ['required', 'digits:11', Rule::unique('companies', 'ruc')->ignore($company->id)],
            'legal_name' => ['required', 'string', 'max:180'],
            'trade_name' => ['nullable', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:250'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:30'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ], [
            'logo.image' => 'El logo debe ser una imagen PNG, JPG o WebP.',
            'logo.mimes' => 'El logo debe ser una imagen PNG, JPG o WebP.',
            'logo.max' => 'El logo no puede superar los 2 MB.',
            'logo.dimensions' => 'El logo no puede superar los 4096 píxeles por lado.',
        ], ['legal_name' => 'razón social', 'trade_name' => 'nombre comercial']);

        $previousLogo = $company->logo_path;
        $newLogo = null;
        if (!empty($data['logo'])) {
            $newLogo = $data['logo']->store('company-logos', 'local');
            if ($newLogo === false) {
                throw ValidationException::withMessages(['logo' => 'No se pudo guardar el logo. Intenta otra vez.'])->errorBag($bag);
            }
            $company->logo_path = $newLogo;
        }
        unset($data['logo']);

        try {
            $company->fill($data)->save();
        } catch (Throwable $exception) {
            if ($newLogo) {
                Storage::disk('local')->delete($newLogo);
            }
            throw $exception;
        }

        if ($newLogo && $previousLogo) {
            Storage::disk('local')->delete($previousLogo);
        }

        return $editing
            ? back()->with('status', 'Empresa actualizada.')
            : redirect()->route('configuration.index', ['company' => $company->id])->with('status', 'Empresa registrada.');
    }

    public function logo(Company $company)
    {
        $disk = Storage::disk('local');
        abort_unless($company->logo_path && $disk->exists($company->logo_path), 404);

        return $disk->response($company->logo_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function storeSite(Request $request, Company $company, ?Site $site = null)
    {
        $site ??= new Site;
        abort_if($site->exists && (int) $site->company_id !== $company->id, 404);
        $editing = $site->exists;
        $bag = $editing ? 'site'.$site->id : 'site';
        $site->fill($request->validateWithBag($bag, [
            'name' => ['required', 'string', 'max:150', Rule::unique('sites', 'name')->where('company_id', $company->id)->ignore($site->id)],
            'address' => ['nullable', 'string', 'max:250'],
            'phone' => ['nullable', 'string', 'max:30'],
        ], [], ['name' => 'nombre de la sede']));
        $company->sites()->save($site);

        return redirect()->route('configuration.index', ['company' => $company->id])
            ->with('status', $editing ? 'Sede actualizada.' : 'Sede registrada.');
    }

    public function destroyCompany(Company $company)
    {
        if ($company->sites()->exists()) {
            return back()->withErrors(['company' => 'Retira primero las sedes de la empresa.']);
        }

        $company->delete();
        if ($company->logo_path) {
            Storage::disk('local')->delete($company->logo_path);
        }

        return redirect()->route('configuration.index')->with('status', 'Empresa eliminada.');
    }

    public function destroySite(Company $company, Site $site)
    {
        abort_unless((int) $site->company_id === $company->id, 404);
        if ($site->users()->withTrashed()->exists()) {
            return back()->withErrors(['site' => 'Retira primero las asignaciones de esta sede.']);
        }
        if (DB::table('patients')->where('site_id', $site->id)->exists()) {
            return back()->withErrors(['site' => 'Esta sede conserva pacientes registrados y no se puede eliminar.']);
        }
        if (DB::table('medications')->where('site_id', $site->id)->exists()
            || DB::table('medication_requests')->where('site_id', $site->id)->exists()) {
            return back()->withErrors(['site' => 'Esta sede conserva registros de logística y no se puede eliminar.']);
        }

        $site->delete();

        return redirect()->route('configuration.index', ['company' => $company->id])->with('status', 'Sede eliminada.');
    }
}
