<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medication_requests', function (Blueprint $table) {
            $table->timestamp('attended_at')->nullable()->after('submitted_by');
            $table->foreignId('attended_by')->nullable()->after('attended_at')->constrained('users')->nullOnDelete();
            $table->timestamp('dispatched_at')->nullable()->after('attended_by');
            $table->foreignId('dispatched_by')->nullable()->after('dispatched_at')->constrained('users')->nullOnDelete();
        });
        DB::table('roles')->orderBy('id')->each(function ($role) {
            $permissions = json_decode($role->permissions, true) ?: [];
            if (in_array('logistics.movement', $permissions, true) && in_array('logistics.request', $permissions, true)) {
                $permissions[] = 'logistics.dispatch';
                DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode(array_values(array_unique($permissions))), 'updated_at' => now()]);
            }
        });
        if (! DB::table('roles')->where('name', 'Almacén de despacho')->exists()) {
            DB::table('roles')->insert(['name' => 'Almacén de despacho', 'permissions' => json_encode(['logistics.view', 'logistics.dispatch', 'logistics.export']), 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('roles')->orderBy('id')->each(function ($role) {
            $permissions = array_values(array_diff(json_decode($role->permissions, true) ?: [], ['logistics.dispatch']));
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions), 'updated_at' => now()]);
        });
        Schema::table('medication_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dispatched_by');
            $table->dropColumn('dispatched_at');
            $table->dropConstrainedForeignId('attended_by');
            $table->dropColumn('attended_at');
        });
    }
};
