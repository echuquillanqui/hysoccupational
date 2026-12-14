<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->orderBy('id')->each(function ($role) {
            $permissions = json_decode($role->permissions, true) ?: [];
            $isPharmacy = mb_strtolower(trim($role->name)) === 'farmacia';

            if ($isPharmacy) {
                $permissions = array_values(array_diff($permissions, ['logistics.movement', 'logistics.movement.exit']));
                $permissions = array_merge($permissions, ['logistics.view', 'logistics.movement.entry']);
            } elseif (in_array('logistics.movement', $permissions, true)) {
                $permissions = array_merge($permissions, ['logistics.movement.entry', 'logistics.movement.exit']);
            }

            DB::table('roles')->where('id', $role->id)->update([
                'permissions' => json_encode(array_values(array_unique($permissions))),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        DB::table('roles')->orderBy('id')->each(function ($role) {
            $permissions = array_values(array_diff(json_decode($role->permissions, true) ?: [], [
                'logistics.movement.entry', 'logistics.movement.exit',
            ]));
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions), 'updated_at' => now()]);
        });
    }
};
