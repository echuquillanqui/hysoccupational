<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescription_items', function (Blueprint $table) {
            $table->string('partial_reason', 500)->nullable();
        });

        DB::table('prescription_items')->update(['partial_reason' => DB::table('medication_movements')
            ->whereColumn('prescription_id', 'prescription_items.prescription_id')
            ->whereColumn('medication_id', 'prescription_items.medication_id')
            ->where('type', 'salida')->whereNotNull('partial_reason')->latest('id')->limit(1)->select('partial_reason')]);
    }

    public function down(): void
    {
        Schema::table('prescription_items', fn (Blueprint $table) => $table->dropColumn('partial_reason'));
    }
};
