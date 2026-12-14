<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medication_request_items', function (Blueprint $table) {
            $table->unsignedInteger('dispatched_quantity')->nullable()->after('quantity');
            $table->string('dispatch_reason', 500)->nullable()->after('dispatched_quantity');
        });

        DB::table('medication_request_items as i')
            ->join('medication_requests as r', 'r.id', '=', 'i.medication_request_id')
            ->whereIn('r.status', ['dispatched', 'received'])
            ->update(['i.dispatched_quantity' => DB::raw('i.quantity')]);
    }

    public function down(): void
    {
        Schema::table('medication_request_items', function (Blueprint $table) {
            $table->dropColumn(['dispatched_quantity', 'dispatch_reason']);
        });
    }
};
