<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('patient_type', 20)->nullable()->change();
            $table->string('allergy_status', 20)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        DB::table('patients')->whereNull('patient_type')->update(['patient_type' => 'other']);
        DB::table('patients')->whereNull('allergy_status')->update(['allergy_status' => 'unknown']);
        Schema::table('patients', function (Blueprint $table) {
            $table->string('patient_type', 20)->nullable(false)->change();
            $table->string('allergy_status', 20)->nullable(false)->default('unknown')->change();
        });
    }
};
