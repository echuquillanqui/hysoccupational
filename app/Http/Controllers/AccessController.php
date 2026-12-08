<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Models\Company;
use App\Support\DateRange;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccessController extends Controller
{
    public function index(Request $request)
    {
        return view('access.roles', [
            'roles' => Role::withCount('users')->orderBy('name')->get(),
        ]);
    }

    public function createRole()
    {
        return view('access.role-form', ['role' => null]);
    }

    public function editRole(Request $request, Role $role)
    {
        $this->authorizePermissions($request->user(), $role->permissions);
        abort_if(!$request->user()->is_system_admin && $request->user()->role_id === $role->id, 403);

        return view('access.role-form', compact('role'));
    }

    public function save(Request $request, ?Role $role = null)
    {
        $actor = $request->user();
        if ($role?->exists) {
            $this->authorizePermissions($actor, $role->permissions);
            abort_if(!$actor->is_system_admin && $actor->role_id === $role->id, 403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', $role?->exists
                ? Rule::unique('roles')->ignore($role) : Rule::unique('roles')],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::in(Role::permissionKeys())],
        ]);
        $permissions = $data['permissions'] ?? [];
        $this->authorizePermissions($actor, $permissions);

        $role = $role?->exists ? $role : new Role;
        $role->fill(['name' => $data['name'], 'permissions' => $permissions])->save();

        $destination = $actor->hasPermission('roles.edit') ? route('roles.edit', $role) : route('roles.index');

        return redirect($destination)->with('status', 'Rol guardado.');
    }

    public function destroy(Request $request, Role $role)
    {
        $this->authorizePermissions($request->user(), $role->permissions);
        if (User::withTrashed()->where('role_id', $role->id)->exists()) {
            return back()->withErrors(['role' => 'Primero retira el rol de los usuarios que lo tienen asignado.']);
        }
        $role->delete();

        return redirect()->route('roles.index')->with('status', 'Rol eliminado.');
    }

    public function users(Request $request)
    {
        $dates = DateRange::fromRequest($request);
        return view('access.users', [
            'users' => $dates->apply(User::with(['role', 'sites.company']), 'created_at')->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
            'dates' => $dates,
        ]);
    }

    public function saveUser(Request $request, ?User $user = null)
    {
        $actor = $request->user();
        $creating = !$user?->exists;
        if (!$creating) {
            $this->authorizeAccount($actor, $user);
        }
        $data = $request->validateWithBag($creating ? 'newUser' : 'user'.$user->id, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'password' => [$creating ? 'required' : 'nullable', 'string', 'min:8', 'max:72', 'confirmed'],
            'username' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users')->ignore($user?->id)],
        ]);

        $account = $user ?? new User;
        $account->fill(collect($data)->only(['name', 'email', 'username'])->all());
        if ($account->isDirty('email')) {
            $account->email_verified_at = null;
        }
        if (!empty($data['password'])) {
            $account->password = $data['password'];
            $account->remember_token = null;
        }
        $account->save();

        if ($creating && $actor->hasPermission('users.assign')) {
            return redirect()->route('access.assignment', $account)
                ->with('status', 'Usuario registrado. Ya puedes asignar sus accesos.');
        }

        return back()->with('status', $creating ? 'Usuario registrado.' : 'Usuario actualizado.');
    }

    public function assignment(Request $request, User $user)
    {
        $this->authorizeAccount($request->user(), $user);

        return view('access.assignment', [
            'account' => $user->load(['role', 'sites']),
            'roles' => Role::orderBy('name')->get()
                ->filter(fn (Role $role) => collect($role->permissions)->every(fn ($key) => $request->user()->hasPermission($key))),
            'companies' => Company::with(['sites' => fn ($query) => $query->orderBy('name')])->orderBy('legal_name')->get(),
        ]);
    }

    public function assign(Request $request, User $user)
    {
        $actor = $request->user();
        $this->authorizeAccount($actor, $user);
        $data = $request->validate([
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'sites' => ['sometimes', 'array'],
            'sites.*' => ['integer', 'distinct', 'exists:sites,id'],
        ]);
        $role = isset($data['role_id']) ? Role::findOrFail($data['role_id']) : null;
        $this->authorizePermissions($actor, $role?->permissions ?? []);

        DB::transaction(function () use ($user, $data, $role) {
            $user->role()->associate($role)->save();
            $user->sites()->sync($data['sites'] ?? []);
        });

        return redirect()->route('access.assignment', $user)->with('status', 'Accesos actualizados.');
    }

    public function deleteUser(Request $request, User $user)
    {
        $this->authorizeAccount($request->user(), $user);
        DB::transaction(function () use ($user) {
            $user->sites()->detach();
            $user->role()->dissociate()->save();
            $user->delete();
        });

        return back()->with('status', 'Usuario dado de baja.');
    }

    public function changeStatus(Request $request, User $user)
    {
        $this->authorizeAccount($request->user(), $user);
        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        $enabled = (bool) $data['enabled'];

        DB::transaction(function () use ($user, $enabled) {
            $user->is_enabled = $enabled;
            if (!$enabled) {
                $user->remember_token = null;
            }
            $user->save();

            if (!$enabled && config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $user->id)->delete();
            }
        });

        return back()->with('status', $enabled ? 'Usuario habilitado.' : 'Usuario deshabilitado. Su acceso está bloqueado.');
    }

    private function authorizeAccount(User $actor, User $user): void
    {
        abort_if($user->is_system_admin || $user->is($actor), 403);
        $this->authorizePermissions($actor, $user->permissions());
    }

    private function authorizePermissions(User $actor, array $permissions): void
    {
        foreach ($permissions as $permission) {
            abort_unless($actor->hasPermission($permission), 403);
        }
    }
}
