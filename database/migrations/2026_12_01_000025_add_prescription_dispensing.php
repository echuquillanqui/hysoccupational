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
            $table->timestamp('dispensed_at')->nullable()->index();
            $table->foreignId('dispensed_by')->nullable()->constrained('users')->restrictOnDelete();
        });

        // Previous recipes already posted their inventory movements when they were issued.
        DB::table('prescriptions')->whereExists(function ($query) {
            $query->selectRaw('1')->from('medication_movements')
                ->whereColumn('prescription_id', 'prescriptions.id')->where('type', 'salida');
        })->update(['dispensed_at' => DB::raw('created_at'), 'dispensed_by' => DB::raw('user_id')]);
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dispensed_by');
            $table->dropColumn('dispensed_at');
        });
    }
};
