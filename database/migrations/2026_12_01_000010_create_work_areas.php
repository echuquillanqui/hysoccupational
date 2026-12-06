<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('normalized_name', 120);
            $table->unique(['company_id', 'normalized_name']);
            $table->timestamps();
        });

        Schema::table('attention_orders', function (Blueprint $table) {
            $table->foreignId('work_area_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attention_orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('work_area_id'));
        Schema::dropIfExists('work_areas');
    }
};
