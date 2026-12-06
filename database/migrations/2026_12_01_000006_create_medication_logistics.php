<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('description', 180);
            $table->string('presentation', 100);
            $table->unsignedInteger('minimum_stock');
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('medication_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 12);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('stock_after');
            $table->date('occurred_on');
            $table->string('reason', 250);
            $table->timestamp('created_at');
        });

        Schema::create('medication_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('notes', 500)->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('medication_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medication_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unique(['medication_request_id', 'medication_id'], 'medication_request_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_request_items');
        Schema::dropIfExists('medication_requests');
        Schema::dropIfExists('medication_movements');
        Schema::dropIfExists('medications');
    }
};
