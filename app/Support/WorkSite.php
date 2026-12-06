<?php

namespace App\Support;

use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;

class WorkSite
{
    public const SESSION_KEY = 'work_site';

    public static function available(User $user)
    {
        return $user->is_system_admin ? Site::query()
            : Site::query()->whereIn('id', $user->sites()->select('sites.id'));
    }

    public static function date(): string
    {
        return today('America/Lima')->toDateString();
    }

    public static function select(Request $request, Site $site): void
    {
        $request->session()->put(self::SESSION_KEY, ['id' => $site->id, 'date' => self::date()]);
        $request->attributes->set(self::SESSION_KEY, $site);
    }

    public static function current(Request $request): ?Site
    {
        return $request->attributes->get(self::SESSION_KEY);
    }
}
