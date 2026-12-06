<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_payments', function (Blueprint $table) {
            $table->string('proof_path')->nullable()->after('reference');
        });
        DB::table('support_invoices')->where('amount', 0)->where('paid_amount', 0)->update(['status' => 'paid']);
    }

    public function down(): void
    {
        Schema::table('support_payments', function (Blueprint $table) {
            $table->dropColumn('proof_path');
        });
        DB::table('support_invoices')->where('amount', 0)->where('paid_amount', 0)->update(['status' => 'pending']);
    }
};
