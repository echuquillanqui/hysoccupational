<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medication_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('received_on');
            $table->string('evidence_path')->nullable();
            $table->timestamp('created_at');
        });

        Schema::table('medication_request_items', function (Blueprint $table) {
            $table->unsignedInteger('received_quantity')->default(0);
        });

        Schema::table('medication_movements', function (Blueprint $table) {
            $table->foreignId('medication_receipt_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('medication_movements', fn (Blueprint $table) => $table->dropConstrainedForeignId('medication_receipt_id'));
        Schema::table('medication_request_items', fn (Blueprint $table) => $table->dropColumn('received_quantity'));
        Schema::dropIfExists('medication_receipts');
    }
};
