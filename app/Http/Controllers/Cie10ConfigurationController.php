<?php

namespace App\Http\Controllers;

use App\Models\Cie10Code;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class Cie10ConfigurationController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $search = trim($data['q'] ?? '');
        $codes = Cie10Code::query()->withCount('diagnoses')
            ->when($search !== '', function ($query) use ($search) {
                foreach (preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) as $term) {
                    $query->where(fn ($match) => $match->where('code', 'like', '%'.$term.'%')->orWhere('description', 'like', '%'.$term.'%'));
                }
            })
            ->orderBy('code')->paginate(30)->withQueryString();

        return view('configuration.cie10', compact('codes', 'search'));
    }

    public function store(Request $request, ?Cie10Code $cie10 = null)
    {
        $cie10 ??= new Cie10Code;
        $editing = $cie10->exists;
        $bag = $editing ? 'cie10'.$cie10->id : 'cie10';
        $request->merge(['code' => mb_strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validateWithBag($bag, [
            'code' => ['required', 'string', 'max:16', 'regex:/^[A-Z0-9][A-Z0-9.\-]*$/', Rule::unique('cie10_codes', 'code')->ignore($cie10->id)],
            'description' => ['required', 'string', 'max:1000'],
        ], [
            'code.regex' => 'El código solo puede contener letras, números, puntos y guiones.',
        ], ['code' => 'código', 'description' => 'descripción']);
        $cie10->fill(['code' => $data['code'], 'description' => trim($data['description'])])->save();

        return back()->with('status', $editing ? 'Código CIE-10 actualizado.' : 'Código CIE-10 registrado.');
    }
}
