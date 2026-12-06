<?php

namespace App\Support;

use Illuminate\Http\Request;

class PageContext
{
    private const AREAS = [
        'home*' => 'Panel gerencial',
        'roles.*' => 'Roles y permisos',
        'access.*' => 'Usuarios',
        'authorizations.*' => 'Autorizaciones',
        'configuration.*' => 'Configuración',
        'contractors.*' => 'Contratistas',
        'patients.*' => 'Pacientes',
        'attention-orders.*' => 'Órdenes de atención',
        'clinical-history.*' => 'Medicina',
        'pharmacy.*' => 'Farmacia',
        'logistics.*' => 'Logística',
        'valuation.*' => 'Valorización',
        'support.*' => 'Soporte y cobros',
        'work-site.*' => 'Sede de trabajo',
        'modules.*' => 'Módulos',
    ];

    public static function area(Request $request): string
    {
        foreach (self::AREAS as $pattern => $label) {
            if ($request->routeIs($pattern)) {
                return $label;
            }
        }

        return auth()->check() ? 'Inicio' : 'Acceso';
    }
}
