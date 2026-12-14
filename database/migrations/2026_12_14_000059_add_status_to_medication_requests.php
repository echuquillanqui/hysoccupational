<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medication_requests', function (Blueprint $table) {
            $table->string('status', 20)->default('draft')->after('notes')->index();
            $table->timestamp('submitted_at')->nullable()->after('status');
            $table->foreignId('submitted_by')->nullable()->after('submitted_at')->constrained('users')->nullOnDelete();
            $table->timestamp('updated_at')->nullable()->after('created_at');
        });
        DB::table('medication_requests')->update(['status' => 'sent', 'submitted_at' => DB::raw('created_at'), 'updated_at' => DB::raw('created_at')]);
        DB::table('medication_requests')->whereExists(function ($query) {
            $query->selectRaw('1')->from('medication_request_items as d')->whereColumn('d.medication_request_id', 'medication_requests.id')
                ->groupBy('d.medication_request_id')->havingRaw('SUM(d.received_quantity) >= SUM(d.quantity)');
        })->update(['status' => 'received']);
    }

    public function down(): void
    {
        Schema::table('medication_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropColumn(['status', 'submitted_at', 'updated_at']);
        });
    }
};
