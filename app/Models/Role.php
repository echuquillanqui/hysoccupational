<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const MATRIX = [
        'Panel gerencial' => ['view' => 'dashboard.view', 'export' => 'dashboard.export'],
        'Roles y permisos' => ['view' => 'roles.view', 'create' => 'roles.create', 'edit' => 'roles.edit', 'delete' => 'roles.delete'],
        'Usuarios' => ['view' => 'users.view', 'create' => 'users.create', 'edit' => 'users.edit', 'delete' => 'users.delete', 'assign' => 'users.assign', 'status' => 'users.status', 'stamp' => 'users.stamp'],
        'Configuración empresarial' => ['view' => 'configuration.view', 'create' => 'configuration.create', 'edit' => 'configuration.edit', 'delete' => 'configuration.delete'],
        'Logística' => ['view' => 'logistics.view', 'create' => 'logistics.create', 'edit' => 'logistics.edit', 'export' => 'logistics.export', 'status' => 'logistics.status', 'movement' => 'logistics.movement', 'request' => 'logistics.request', 'valuation' => 'logistics.valuation'],
        'Pacientes' => ['view' => 'patients.view', 'create' => 'patients.create', 'edit' => 'patients.edit', 'status' => 'patients.status'],
        'Órdenes de atención' => ['view' => 'attention-orders.view', 'create' => 'attention-orders.create', 'edit' => 'attention-orders.edit', 'cancel' => 'attention-orders.cancel'],
        'Medicina e historia clínica' => ['view' => 'clinical-history.view', 'edit' => 'clinical-history.edit', 'delete' => 'clinical-history.delete', 'status' => 'clinical-history.status'],
        'Contratistas' => ['view' => 'contractors.view', 'create' => 'contractors.create'],
        'Farmacia' => ['view' => 'pharmacy.view', 'dispense' => 'pharmacy.dispense', 'reverse' => 'pharmacy.reverse'],
        'Autorizaciones' => ['view' => 'authorizations.view', 'approve' => 'authorizations.approve'],
        'Valorización de atenciones' => ['view' => 'valuation.attentions.view'],
        'Soporte técnico' => ['request' => 'support.request'],
        'Equipos y averías' => [
            'view' => 'equipment-support.view', 'create' => 'equipment-support.create',
            'edit' => 'equipment-support.edit', 'report' => 'equipment-support.report',
            'manage' => 'equipment-support.manage', 'comment' => 'equipment-support.comment',
            'types' => 'equipment-support.types', 'export' => 'equipment-support.export',
        ],
    ];

    protected $fillable = ['name', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public static function permissionKeys(): array
    {
        return array_values(array_unique(array_merge(...array_values(array_map('array_values', self::MATRIX)))));
    }

    public static function presets(): array
    {
        return [
            'Administrador' => [
                'support.request',
                'dashboard.view', 'dashboard.export',
                'roles.view', 'roles.create', 'roles.edit', 'roles.delete',
                'users.view', 'users.create', 'users.edit', 'users.delete',
                'users.assign', 'users.status', 'users.stamp',
                'configuration.view', 'configuration.create', 'configuration.edit', 'configuration.delete',
                'contractors.view', 'contractors.create',
                'attention-orders.cancel', 'pharmacy.reverse',
                'authorizations.view', 'authorizations.approve',
                'equipment-support.view', 'equipment-support.create', 'equipment-support.edit',
                'equipment-support.report', 'equipment-support.manage', 'equipment-support.comment',
                'equipment-support.types', 'equipment-support.export',
            ],
            'Gerencia' => [
                'support.request',
                'dashboard.view', 'dashboard.export',
                'configuration.view',
                'logistics.view', 'logistics.valuation',
                'valuation.attentions.view',
                'authorizations.view', 'authorizations.approve',
            ],
            'Logística' => [
                'support.request',
                'configuration.view',
                'logistics.view', 'logistics.create', 'logistics.edit', 'logistics.export',
                'logistics.status', 'logistics.movement', 'logistics.request', 'logistics.valuation',
                'equipment-support.view', 'equipment-support.create', 'equipment-support.edit',
                'equipment-support.report', 'equipment-support.manage', 'equipment-support.comment', 'equipment-support.types', 'equipment-support.export',
            ],
            'Médico' => [
                'support.request',
                'patients.view',
                'attention-orders.view',
                'clinical-history.view', 'clinical-history.edit', 'clinical-history.delete', 'clinical-history.status',
            ],
            'Enfermería' => [
                'support.request',
                'patients.view', 'patients.create', 'patients.edit',
                'attention-orders.view', 'attention-orders.create', 'attention-orders.edit',
                'clinical-history.view', 'clinical-history.edit',
            ],
            'Técnico asistencial' => [
                'support.request',
                'patients.view',
                'attention-orders.view',
                'clinical-history.view', 'clinical-history.edit',
            ],
            'Admisión' => [
                'support.request',
                'patients.view', 'patients.create', 'patients.edit', 'patients.status',
                'attention-orders.view', 'attention-orders.create', 'attention-orders.edit', 'attention-orders.cancel',
                'contractors.view', 'contractors.create',
            ],
            'Farmacia' => [
                'support.request',
                'pharmacy.view', 'pharmacy.dispense', 'pharmacy.reverse',
            ],
            'Seguridad y salud ocupacional' => [
                'support.request',
                'dashboard.view', 'dashboard.export',
                'patients.view',
                'attention-orders.view',
                'clinical-history.view',
                'valuation.attentions.view',
                'equipment-support.view', 'equipment-support.report', 'equipment-support.comment', 'equipment-support.export',
            ],
            'Recursos humanos' => [
                'support.request',
                'dashboard.view', 'dashboard.export',
                'patients.view',
                'attention-orders.view',
                'valuation.attentions.view',
            ],
        ];
    }
}
