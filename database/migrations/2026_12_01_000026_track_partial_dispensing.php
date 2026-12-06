<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->timestamp('dispensing_completed_at')->nullable()->index();
        });

        DB::table('prescriptions')->whereNotNull('dispensed_at')
            ->update(['dispensing_completed_at' => DB::raw('dispensed_at')]);
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn('dispensing_completed_at');
        });
    }
};
