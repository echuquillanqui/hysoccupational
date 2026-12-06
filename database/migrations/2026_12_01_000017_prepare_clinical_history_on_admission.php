<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attention_orders', function (Blueprint $table) {
            $table->date('attention_date')->nullable();
            $table->unique(['patient_id', 'attention_date'], 'orders_unique_patient_day');
        });
        Schema::table('clinical_entries', fn (Blueprint $table) => $table->boolean('is_draft')->default(false));

        DB::table('attention_orders')->orderBy('id')->chunkById(250, function ($orders) {
            foreach ($orders as $order) {
                $date = Carbon::parse($order->created_at, config('app.timezone'))
                    ->setTimezone('America/Lima')->toDateString();
                $exists = DB::table('attention_orders')->where('patient_id', $order->patient_id)->where('attention_date', $date)->exists();
                if (!$exists) {
                    DB::table('attention_orders')->where('id', $order->id)->update(['attention_date' => $date]);
                }
                if ($order->deleted_at || $order->completed_at
                    || DB::table('clinical_entries')->where('attention_order_id', $order->id)->whereNull('deleted_at')->exists()) {
                    continue;
                }
                $patient = DB::table('patients')->where('id', $order->patient_id)->first(['medical_history', 'allergy_status', 'allergies']);
                DB::table('clinical_entries')->insert([
                    'attention_order_id' => $order->id, 'created_by' => $order->created_by,
                    'occurred_at' => $order->created_at, 'created_at' => $order->created_at, 'updated_at' => $order->created_at,
                    'is_draft' => true, 'medical_history' => $patient->medical_history,
                    'allergy_status' => $patient->allergy_status, 'allergies' => $patient->allergies,
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::table('clinical_entries')->where('is_draft', true)->delete();
        Schema::table('clinical_entries', fn (Blueprint $table) => $table->dropColumn('is_draft'));
        Schema::table('attention_orders', function (Blueprint $table) {
            $table->dropUnique('orders_unique_patient_day');
            $table->dropColumn('attention_date');
        });
    }
};
