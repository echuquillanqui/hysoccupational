<?php

namespace App\Http\Middleware;

use App\Support\WorkSite;
use Closure;
use Illuminate\Http\Request;

class ResolveWorkSite
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()) {
            return $next($request);
        }

        $available = WorkSite::available($request->user());
        $sample = (clone $available)->orderBy('id')->limit(2)->get();
        $request->attributes->set('can_change_work_site', $sample->count() > 1);
        $selection = $request->session()->get(WorkSite::SESSION_KEY, []);
        $site = null;
        if (($selection['date'] ?? null) === WorkSite::date() && isset($selection['id'])) {
            $site = (clone $available)->with('company')->find($selection['id']);
        }
        if (! $site && $sample->count() === 1) {
            $site = $sample->sole()->load('company');
        }
        if ($site) {
            WorkSite::select($request, $site);
        } else {
            $request->session()->forget(WorkSite::SESSION_KEY);
            if ($sample->count() > 1 && $request->routeIs('home', 'home.export', 'patients.*', 'attention-orders.*', 'clinical-history.*', 'logistics.*', 'equipment-support.*', 'contractors.*', 'pharmacy.*', 'authorizations.*', 'support.portal', 'support.request')) {
                return redirect()->route('work-site.show');
            }
        }

        return $next($request);
    }
}
