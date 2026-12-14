<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('management_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->json('definition');
            $table->timestamps();
            $table->index(['user_id', 'name']);
        });

        DB::table('roles')->orderBy('id')->each(function ($role) {
            $permissions = json_decode($role->permissions, true) ?: [];
            if (! in_array('dashboard.view', $permissions, true)) {
                return;
            }
            $permissions = array_values(array_unique(array_merge($permissions, ['dashboard.reports.view', 'dashboard.reports.export'])));
            if (in_array($role->name, ['Gerencia', 'Administrador'], true)) {
                $permissions = array_values(array_unique(array_merge($permissions, ['dashboard.reports.create', 'dashboard.reports.delete'])));
            }
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions), 'updated_at' => now()]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('management_reports');
        DB::table('roles')->orderBy('id')->each(function ($role) {
            $permissions = array_values(array_diff(json_decode($role->permissions, true) ?: [], [
                'dashboard.reports.view', 'dashboard.reports.create', 'dashboard.reports.delete', 'dashboard.reports.export',
            ]));
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions), 'updated_at' => now()]);
        });
    }
};
