<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('medical_stamp_path')->nullable());
        Schema::table('clinical_entries', fn (Blueprint $table) => $table->string('medical_stamp_path')->nullable());
    }

    public function down(): void
    {
        Schema::table('clinical_entries', fn (Blueprint $table) => $table->dropColumn('medical_stamp_path'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('medical_stamp_path'));
    }
};
