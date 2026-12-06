<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attention_orders', fn (Blueprint $table) => $table->index(['patient_id', 'created_at']));
    }

    public function down(): void
    {
        Schema::table('attention_orders', fn (Blueprint $table) => $table->dropIndex(['patient_id', 'created_at']));
    }
};
