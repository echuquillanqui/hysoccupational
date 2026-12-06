<?php

namespace App\Http\Controllers;

use App\Support\LaborCatalog;
use App\Support\WorkSite;
use App\Support\DateRange;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContractorController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:180']]);
        $site = WorkSite::current($request);
        $search = $data['q'] ?? '';
        $dates = DateRange::fromRequest($request);
        $contractors = null;
        if ($site) {
            $query = DB::table(LaborCatalog::CONTRACTORS)->where('company_id', $site->company_id);
            if ($search !== '') {
                $query->where('name', 'like', '%'.$search.'%');
            }
            $contractors = $dates->apply($query, 'created_at')->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();
        }

        return view('contractors.index', compact('site', 'search', 'contractors', 'dates'));
    }

    public function store(Request $request)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 403);
        $data = $request->validate([
            'site_id' => ['required', 'integer', 'in:'.$site->id],
            'name' => ['required', 'string', 'max:180'],
        ], [
            'site_id.in' => 'La sede activa cambió. Vuelve a abrir el formulario.',
            'name.required' => 'Escribe el nombre de la contrata.',
        ]);
        $contractor = LaborCatalog::remember(LaborCatalog::CONTRACTORS, $site->company_id, $data['name']);

        return redirect()->route('contractors.index', ['q' => $contractor->name])
            ->with('status', 'Contrata disponible en el catálogo.');
    }
}
