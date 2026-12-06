<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cie10_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->text('description');
        });

        Schema::create('clinical_diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_entry_id')->constrained()->restrictOnDelete();
            $table->foreignId('cie10_code_id')->constrained('cie10_codes')->restrictOnDelete();
            $table->text('treatment');
            $table->unique(['clinical_entry_id', 'cie10_code_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_diagnoses');
        Schema::dropIfExists('cie10_codes');
    }
};
