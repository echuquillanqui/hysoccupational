<?php

namespace App\Http\Controllers;

use App\Support\WorkSite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BrandingController extends Controller
{
    public function favicon(Request $request)
    {
        $company = WorkSite::current($request)?->company;
        $disk = Storage::disk('local');

        abort_unless($company?->logo_path && $disk->exists($company->logo_path), 404);

        return $disk->response($company->logo_path, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
