<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medication_movements', fn (Blueprint $table) => $table->decimal('delivery_unit_cost', 11, 2)->nullable());
        DB::table('medication_movements')->whereNotNull('prescription_id')->update([
            'delivery_unit_cost' => DB::table('medications')->whereColumn('id', 'medication_movements.medication_id')->select('unit_cost'),
        ]);
    }

    public function down(): void
    {
        Schema::table('medication_movements', fn (Blueprint $table) => $table->dropColumn('delivery_unit_cost'));
    }
};
