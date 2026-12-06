<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public const MATRIX = [
        'Panel gerencial' => ['view' => 'dashboard.view', 'export' => 'dashboard.export'],
        'Roles y permisos' => ['view' => 'roles.view', 'create' => 'roles.create', 'edit' => 'roles.edit', 'delete' => 'roles.delete'],
        'Usuarios' => ['view' => 'users.view', 'create' => 'users.create', 'edit' => 'users.edit', 'delete' => 'users.delete', 'assign' => 'users.assign', 'status' => 'users.status', 'stamp' => 'users.stamp'],
        'Configuración empresarial' => ['view' => 'configuration.view', 'create' => 'configuration.create', 'edit' => 'configuration.edit', 'delete' => 'configuration.delete'],
        'Logística' => ['view' => 'logistics.view', 'create' => 'logistics.create', 'edit' => 'logistics.edit', 'export' => 'logistics.export', 'status' => 'logistics.status', 'movement' => 'logistics.movement', 'request' => 'logistics.request', 'valuation' => 'logistics.valuation'],
        'Pacientes' => ['view' => 'patients.view', 'create' => 'patients.create', 'edit' => 'patients.edit', 'status' => 'patients.status'],
        'Órdenes de atención' => ['view' => 'attention-orders.view', 'create' => 'attention-orders.create', 'edit' => 'attention-orders.edit', 'delete' => 'attention-orders.delete'],
        'Medicina e historia clínica' => ['view' => 'clinical-history.view', 'edit' => 'clinical-history.edit', 'delete' => 'clinical-history.delete', 'status' => 'clinical-history.status'],
        'Contratistas' => ['view' => 'contractors.view', 'create' => 'contractors.create'],
        'Farmacia' => ['view' => 'pharmacy.view', 'dispense' => 'pharmacy.dispense'],
        'Valorización de atenciones' => ['view' => 'valuation.attentions.view'],
    ];

    protected $fillable = ['name', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    public static function permissionKeys(): array
    {
        return array_merge(...array_values(array_map('array_values', self::MATRIX)));
    }
}
