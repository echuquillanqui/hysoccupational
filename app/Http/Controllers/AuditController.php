<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\DateRange;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');
        if ($from || $to) {
            $from ??= $to;
            $to ??= $from;
            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }
            $request->query->set('period', 'custom');
            $request->query->set('from', $from);
            $request->query->set('to', $to);
        } else {
            $request->query->set('period', 'all');
        }
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'module' => ['nullable', 'string', 'max:80'],
            'action' => ['nullable', 'string', 'max:40'],
        ]);
        $dates = DateRange::fromRequest($request);
        $query = AuditLog::with(['user:id,name,username', 'site:id,name'])->latest('id');
        $dates->apply($query, 'created_at');
        $query->when($data['user_id'] ?? null, fn ($query, $value) => $query->where('user_id', $value));
        $query->when($data['module'] ?? null, fn ($query, $value) => $query->where('module', $value));
        $query->when($data['action'] ?? null, fn ($query, $value) => $query->where('action', $value));
        $query->when(trim($data['q'] ?? ''), function ($query, $value) {
            $query->where(fn ($query) => $query->where('description', 'like', "%{$value}%")
                ->orWhere('resource_type', 'like', "%{$value}%")
                ->orWhere('resource_id', 'like', "%{$value}%")
                ->orWhere('ip_address', 'like', "%{$value}%"));
        });

        return view('audit.index', [
            'logs' => $query->paginate(25)->withQueryString(),
            'users' => User::withTrashed()->orderBy('name')->get(['id', 'name']),
            'modules' => [
                'Autorizaciones', 'Configuración', 'Equipos y averías', 'Farmacia', 'Historia clínica',
                'Logística', 'Órdenes de atención', 'Pacientes', 'Perfil', 'Roles y permisos', 'Sistema', 'Soporte', 'Usuarios',
            ],
            'actions' => [
                'actualizar' => 'Actualizar', 'cambiar_estado' => 'Cambiar estado', 'crear' => 'Crear',
                'eliminar' => 'Eliminar', 'procesar' => 'Procesar',
            ],
            'dates' => $dates,
        ]);
    }

    public function show(AuditLog $auditLog)
    {
        return response()->json([
            'id' => $auditLog->id,
            'old_values' => $auditLog->old_values,
            'new_values' => $auditLog->new_values,
            'user_agent' => $auditLog->user_agent,
            'url' => $auditLog->url,
        ])->header('Cache-Control', 'private, no-store');
    }
}
