<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['contractors', 'job_positions'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->restrictOnDelete();
                $table->string('name', 180);
                $table->string('normalized_name', 180);
                $table->unique(['company_id', 'normalized_name']);
                $table->timestamps();
            });
        }

        Schema::create('attention_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('affiliation', 12);
            $table->foreignId('contractor_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('job_position_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('reason', 500)->nullable();
            $table->timestamps();
            $table->index(['site_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attention_orders');
        Schema::dropIfExists('job_positions');
        Schema::dropIfExists('contractors');
    }
};
