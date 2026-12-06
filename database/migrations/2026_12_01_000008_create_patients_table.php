<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('document_type', 18);
            $table->string('document_number', 24);
            $table->string('first_names', 100);
            $table->string('last_names', 120);
            $table->date('birth_date');
            $table->string('sex', 20);
            $table->string('phone', 30)->nullable();
            $table->string('email', 180)->nullable();
            $table->string('address', 250)->nullable();
            $table->string('patient_type', 20);
            $table->string('contractor', 180)->nullable();
            $table->string('work_area', 120)->nullable();
            $table->string('job_title', 120)->nullable();
            $table->string('employee_code', 40)->nullable();
            $table->string('emergency_name', 140)->nullable();
            $table->string('emergency_relationship', 60)->nullable();
            $table->string('emergency_phone', 30)->nullable();
            $table->string('allergy_status', 20)->default('unknown');
            $table->text('allergies')->nullable();
            $table->text('medical_history')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'document_type', 'document_number'], 'patients_company_document_unique');
            $table->index(['site_id', 'active', 'last_names']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
