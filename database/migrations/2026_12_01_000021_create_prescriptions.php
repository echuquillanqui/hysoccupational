<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attention_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('submission_id');
            $table->text('diagnosis')->nullable();
            $table->text('instructions')->nullable();
            $table->string('medical_stamp_path')->nullable();
            $table->timestamp('created_at');
            $table->unique(['attention_order_id', 'submission_id']);
        });

        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained()->restrictOnDelete();
            $table->foreignId('medication_id')->constrained()->restrictOnDelete();
            $table->string('code', 30);
            $table->string('description', 180);
            $table->string('presentation', 100);
            $table->string('posology', 500);
            $table->unsignedInteger('quantity');
            $table->unique(['prescription_id', 'medication_id']);
        });

        Schema::table('medication_movements', function (Blueprint $table) {
            $table->foreignId('prescription_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('medication_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prescription_id');
        });
        Schema::dropIfExists('prescription_items');
        Schema::dropIfExists('prescriptions');
    }
};
