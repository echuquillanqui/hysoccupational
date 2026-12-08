<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('normalized_name', 120);
            $table->timestamps();
            $table->unique(['company_id', 'normalized_name']);
        });

        Schema::table('equipment_assets', function (Blueprint $table) {
            $table->foreignId('equipment_area_id')->nullable()->after('work_area_id')->constrained('equipment_areas')->nullOnDelete();
        });

        DB::table('equipment_assets as assets')
            ->join('sites', 'sites.id', '=', 'assets.site_id')
            ->join('work_areas', 'work_areas.id', '=', 'assets.work_area_id')
            ->select('assets.id', 'sites.company_id', 'work_areas.name', 'work_areas.normalized_name')
            ->orderBy('assets.id')->get()->each(function ($asset) {
                $areaId = DB::table('equipment_areas')->where([
                    'company_id' => $asset->company_id,
                    'normalized_name' => $asset->normalized_name,
                ])->value('id');
                if (! $areaId) {
                    $areaId = DB::table('equipment_areas')->insertGetId([
                        'company_id' => $asset->company_id, 'name' => $asset->name,
                        'normalized_name' => $asset->normalized_name, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                DB::table('equipment_assets')->where('id', $asset->id)->update(['equipment_area_id' => $areaId]);
            });
    }

    public function down(): void
    {
        Schema::table('equipment_assets', fn (Blueprint $table) => $table->dropConstrainedForeignId('equipment_area_id'));
        Schema::dropIfExists('equipment_areas');
    }
};
