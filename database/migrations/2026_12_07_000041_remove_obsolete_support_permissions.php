<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $obsolete = [
            'support.request',
            'equipment-support.view', 'equipment-support.create', 'equipment-support.edit',
            'equipment-support.report', 'equipment-support.manage', 'equipment-support.comment',
            'equipment-support.types', 'equipment-support.export',
        ];

        DB::table('roles')->orderBy('id')->each(function ($role) use ($obsolete) {
            $permissions = json_decode($role->permissions ?: '[]', true) ?: [];
            $permissions = array_values(array_diff($permissions, $obsolete));
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions)]);
        });
    }

    public function down(): void
    {
        // Estos permisos dejaron de ser asignables: soporte es universal y equipos es exclusivo del administrador del sistema.
    }
};
