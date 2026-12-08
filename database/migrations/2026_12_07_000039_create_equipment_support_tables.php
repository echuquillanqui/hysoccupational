<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_case_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('normalized_name', 120);
            $table->string('description', 250)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'normalized_name']);
        });

        Schema::create('equipment_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 160);
            $table->string('category', 100);
            $table->string('brand', 100)->nullable();
            $table->string('model', 120)->nullable();
            $table->string('serial_number', 120)->nullable();
            $table->string('location', 160)->nullable();
            $table->string('responsible', 160)->nullable();
            $table->date('acquisition_date')->nullable();
            $table->date('warranty_until')->nullable();
            $table->string('status', 24)->default('operational');
            $table->text('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['site_id', 'code']);
            $table->index(['site_id', 'status', 'name']);
        });

        Schema::create('equipment_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_asset_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_case_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 180);
            $table->text('description');
            $table->string('priority', 16)->default('medium');
            $table->string('status', 24)->default('open');
            $table->decimal('cost', 12, 2)->nullable();
            $table->text('resolution')->nullable();
            $table->timestamp('reported_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['site_id', 'status', 'reported_at']);
        });

        Schema::create('equipment_incident_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_incident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('message');
            $table->boolean('is_internal')->default(false);
            $table->string('attachment_path', 500)->nullable();
            $table->string('attachment_name', 255)->nullable();
            $table->string('attachment_mime', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_incident_comments');
        Schema::dropIfExists('equipment_incidents');
        Schema::dropIfExists('equipment_assets');
        Schema::dropIfExists('equipment_case_types');
    }
};
