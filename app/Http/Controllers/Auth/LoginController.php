<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\WorkSite;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    public function username(): string
    {
        return 'identity';
    }

    protected function credentials(Request $request): array
    {
        $identity = trim($request->string('identity')->toString());
        $field = str_contains($identity, '@') ? 'email' : 'username';

        return [
            $field => $field === 'username' ? strtolower($identity) : $identity,
            'password' => $request->input('password'),
            'is_enabled' => true,
        ];
    }

    protected function authenticated(Request $request)
    {
        $request->session()->flash('status', 'Sesión iniciada correctamente.');

        if (WorkSite::available($request->user())->limit(2)->get(['id'])->count() > 1) {
            return redirect()->route('work-site.show');
        }
    }

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }
}
