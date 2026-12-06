<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinical_diagnoses', function (Blueprint $table) {
            $table->text('clinical_description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('clinical_diagnoses', fn (Blueprint $table) => $table->dropColumn('clinical_description'));
    }
};
