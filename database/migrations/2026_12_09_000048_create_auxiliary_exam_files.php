<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auxiliary_exam_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('attention_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('category', 20);
            $table->date('exam_date');
            $table->string('title', 180);
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->string('storage_disk', 30);
            $table->string('storage_path', 1000);
            $table->string('drive_file_id', 255)->nullable();
            $table->timestamps();
            $table->index(['patient_id', 'exam_date', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auxiliary_exam_files');
    }
};
