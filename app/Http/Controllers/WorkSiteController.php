<?php

namespace App\Http\Controllers;

use App\Support\WorkSite;
use Illuminate\Http\Request;

class WorkSiteController extends Controller
{
    public function show(Request $request)
    {
        $sites = WorkSite::available($request->user())->with('company')->orderBy('name')->get();

        return view('work-site.select', ['sites' => $sites, 'current' => WorkSite::current($request)]);
    }

    public function select(Request $request)
    {
        $request->validate(['site_id' => ['required', 'integer']]);
        $site = WorkSite::available($request->user())->with('company')->find($request->integer('site_id'));
        abort_unless($site, 403);
        WorkSite::select($request, $site);
        $request->session()->forget('url.intended');

        return redirect()->route('home')->with('status', 'Sede de trabajo seleccionada.');
    }
}
