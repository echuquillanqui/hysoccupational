<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attention_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('occurred_at');
            $table->text('medical_history')->nullable();
            $table->string('allergy_status', 20)->nullable();
            $table->text('allergies')->nullable();
            $table->string('illness_duration', 180)->nullable();
            $table->string('onset', 180)->nullable();
            $table->text('symptoms')->nullable();
            $table->text('physical_exam')->nullable();
            $table->unsignedSmallInteger('systolic')->nullable();
            $table->unsignedSmallInteger('diastolic')->nullable();
            $table->unsignedSmallInteger('heart_rate')->nullable();
            $table->decimal('temperature', 5, 2)->nullable();
            $table->unsignedSmallInteger('respiratory_rate')->nullable();
            $table->decimal('oxygen_saturation', 5, 2)->nullable();
            $table->decimal('weight', 7, 2)->nullable();
            $table->decimal('height', 7, 2)->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('treatment')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['attention_order_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_entries');
    }
};
