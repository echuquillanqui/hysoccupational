<?php

namespace App\Support;

use Illuminate\Http\Request;

class PageContext
{
    private const AREAS = [
        'home*' => 'SIG gerencial',
        'management-reports.*' => 'SIG · Constructor de reportes',
        'roles.*' => 'Roles y permisos',
        'access.*' => 'Usuarios',
        'audit.*' => 'Auditoría',
        'authorizations.*' => 'Autorizaciones',
        'configuration.*' => 'Configuración',
        'contractors.*' => 'Contratistas',
        'patients.*' => 'Pacientes',
        'attention-orders.*' => 'Órdenes de atención',
        'clinical-history.*' => 'Medicina',
        'pharmacy.*' => 'Farmacia',
        'logistics.*' => 'Logística',
        'valuation.*' => 'Valorización',
        'support.*' => 'Soporte',
        'equipment-support.*' => 'Soporte · Equipos y averías',
        'security.index' => 'Seguridad · Respaldos',
        'security.system' => 'Seguridad · Sistema',
        'work-site.*' => 'Sede de trabajo',
        'modules.*' => 'Módulos',
    ];

    public static function area(Request $request): string
    {
        if ($request->routeIs('support.portal', 'support.request', 'support.messages.store') && ! $request->user()?->is_system_admin) {
            return 'Soporte';
        }

        foreach (self::AREAS as $pattern => $label) {
            if ($request->routeIs($pattern)) {
                return $label;
            }
        }

        return auth()->check() ? 'Inicio' : 'Acceso';
    }
}
