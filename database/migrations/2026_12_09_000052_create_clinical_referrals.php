<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attention_order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('referred_on');
            $table->string('destination', 180)->nullable();
            $table->string('specialty', 180)->nullable();
            $table->text('anamnesis');
            $table->text('medical_background')->nullable();
            $table->string('blood_pressure', 20)->nullable();
            $table->unsignedSmallInteger('heart_rate')->nullable();
            $table->unsignedSmallInteger('respiratory_rate')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->unsignedTinyInteger('oxygen_saturation')->nullable();
            $table->text('physical_exam')->nullable();
            $table->text('diagnoses');
            $table->text('treatment')->nullable();
            $table->text('requested_service');
            $table->string('receiving_doctor', 180)->nullable();
            $table->string('medical_stamp_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_referrals');
    }
};
