<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medication_movements', function (Blueprint $table) {
            $table->foreignId('contractor_id')->nullable()->after('prescription_id')->constrained()->restrictOnDelete();
            $table->index(['contractor_id', 'occurred_on']);
        });
    }

    public function down(): void
    {
        Schema::table('medication_movements', function (Blueprint $table) {
            $table->dropIndex(['contractor_id', 'occurred_on']);
            $table->dropConstrainedForeignId('contractor_id');
        });
    }
};
