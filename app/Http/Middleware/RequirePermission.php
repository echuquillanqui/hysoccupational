<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequirePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        abort_unless($request->user()?->hasAnyPermission(...$permissions), 403);

        return $next($request);
    }
}
