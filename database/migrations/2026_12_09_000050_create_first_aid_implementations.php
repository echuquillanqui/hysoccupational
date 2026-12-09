<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('first_aid_implementations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('contractor_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('implemented_on');
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->index(['site_id', 'implemented_on']);
        });

        Schema::create('first_aid_implementation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('first_aid_implementation_id');
            $table->foreignId('medication_id');
            $table->foreignId('medication_movement_id')->unique();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_cost', 11, 2)->nullable();
            $table->unique(['first_aid_implementation_id', 'medication_id'], 'first_aid_implementation_item_unique');
            $table->foreign('first_aid_implementation_id', 'first_aid_item_implementation_fk')->references('id')->on('first_aid_implementations')->cascadeOnDelete();
            $table->foreign('medication_id', 'first_aid_item_medication_fk')->references('id')->on('medications')->restrictOnDelete();
            $table->foreign('medication_movement_id', 'first_aid_item_movement_fk')->references('id')->on('medication_movements')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('first_aid_implementation_items');
        Schema::dropIfExists('first_aid_implementations');
    }
};
