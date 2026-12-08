<?php

return [
    'gerencia' => [
        'label' => 'SIG gerencial',
        'icon' => 'fa-chart-column',
        'links' => [
            ['home', 'dashboard.view', 'Indicadores y decisiones'],
        ],
        'planned' => [],
    ],
    'administracion' => [
        'label' => 'Administración',
        'icon' => 'fa-gear',
        'links' => [
            ['roles.index', 'roles.view', 'Roles y permisos'],
            ['access.users', ['users.view', 'users.create', 'users.edit', 'users.assign', 'users.delete', 'users.status', 'users.stamp'], 'Usuarios'],
            ['authorizations.index', ['authorizations.view', 'authorizations.approve', 'attention-orders.cancel', 'pharmacy.reverse'], 'Autorizaciones'],
            ['configuration.index', 'configuration.view', 'Configuración'],
            ['configuration.cie10.index', 'configuration.view', 'Catálogo CIE-10'],
            ['contractors.index', 'contractors.view', 'Contratistas'],
        ],
        'planned' => ['Configuración de documentos', 'Otros catálogos generales'],
    ],
    'soporte' => [
        'label' => 'Soporte y cobros',
        'user_label' => 'Soporte',
        'icon' => 'fa-headset',
        'links' => [
            ['support.portal', 'support.request', 'Solicitar soporte'],
            ['support.index', 'system-support.manage', 'Gestión de soporte'],
        ],
        'planned' => [],
    ],
    'atenciones' => [
        'label' => 'Atenciones',
        'icon' => 'fa-stethoscope',
        'links' => [
            ['patients.index', 'patients.view', 'Pacientes'],
            ['attention-orders.index', 'attention-orders.view', 'Órdenes de atención'],
            ['clinical-history.queue', 'clinical-history.view', 'Medicina'],
        ],
        'planned' => ['Atención e historia clínica', 'Descansos, referencias y solicitudes de dieta', 'Seguimiento clínico'],
    ],
    'farmacia' => [
        'label' => 'Farmacia',
        'icon' => 'fa-capsules',
        'links' => [['pharmacy.index', 'pharmacy.view', 'Entrega de recetas']],
        'planned' => [],
    ],
    'logistica' => [
        'label' => 'Logística',
        'icon' => 'fa-boxes-stacked',
        'links' => [['logistics.index', 'logistics.view', 'Inventario y solicitudes']],
        'planned' => ['Transferencias entre sedes', 'Lotes y vencimientos'],
    ],
    'valorizacion' => [
        'label' => 'Valorización',
        'icon' => 'fa-calculator',
        'links' => [['valuation.index', ['logistics.valuation', 'valuation.attentions.view'], 'Medicamentos y atenciones']],
        'planned' => [],
    ],
    'seguridad' => [
        'label' => 'Seguridad ocupacional',
        'icon' => 'fa-helmet-safety',
        'links' => [['equipment-support.index', 'equipment-support.view', 'Equipos y averías']],
        'planned' => ['Checklist preuso de ambulancia', 'Órdenes de trabajo', 'IPERC continuo', 'Capacitaciones y registro de asistencia'],
    ],
];
