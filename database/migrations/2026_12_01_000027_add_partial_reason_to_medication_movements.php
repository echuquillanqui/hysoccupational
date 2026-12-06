<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medication_movements', function (Blueprint $table) {
            $table->string('partial_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('medication_movements', function (Blueprint $table) {
            $table->dropColumn('partial_reason');
        });
    }
};
