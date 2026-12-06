<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medications', fn (Blueprint $table) => $table->decimal('unit_cost', 11, 2)->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('medications', fn (Blueprint $table) => $table->decimal('unit_cost', 12, 4)->nullable()->change());
    }
};
