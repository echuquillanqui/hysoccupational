<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('normalized_name', 100);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'normalized_name']);
        });

        DB::table('equipment_assets as asset')->join('sites as site', 'site.id', '=', 'asset.site_id')
            ->select('site.company_id', 'asset.category')->distinct()->orderBy('site.company_id')->each(function ($row) {
                DB::table('equipment_categories')->insertOrIgnore([
                    'company_id' => $row->company_id, 'name' => $row->category,
                    'normalized_name' => Str::lower(Str::squish($row->category)), 'active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_categories');
    }
};
