<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment_assets', function (Blueprint $table) {
            $table->foreignId('work_area_id')->nullable()->after('site_id')->constrained('work_areas')->nullOnDelete();
            $table->foreignId('responsible_user_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->index(['site_id', 'work_area_id', 'responsible_user_id'], 'equipment_assets_assignment_index');
        });
    }

    public function down(): void
    {
        Schema::table('equipment_assets', function (Blueprint $table) {
            $table->dropIndex('equipment_assets_assignment_index');
            $table->dropConstrainedForeignId('responsible_user_id');
            $table->dropConstrainedForeignId('work_area_id');
        });
    }
};
