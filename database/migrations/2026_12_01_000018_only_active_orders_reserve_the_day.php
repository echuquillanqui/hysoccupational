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
            $table->date('active_attention_date')->virtualAs('CASE WHEN deleted_at IS NULL THEN attention_date ELSE NULL END');
            $table->unique(['patient_id', 'active_attention_date'], 'orders_unique_active_patient_day');
        });
        Schema::table('attention_orders', fn (Blueprint $table) => $table->dropUnique('orders_unique_patient_day'));

        DB::table('attention_orders')->whereNull('attention_date')->chunkById(250, function ($orders) {
            foreach ($orders as $order) {
                $date = Carbon::parse($order->created_at, config('app.timezone'))->setTimezone('America/Lima')->toDateString();
                $reserved = !$order->deleted_at && DB::table('attention_orders')
                    ->where('patient_id', $order->patient_id)->where('active_attention_date', $date)->exists();
                if (!$reserved) {
                    DB::table('attention_orders')->where('id', $order->id)->update(['attention_date' => $date]);
                }
            }
        });
    }

    public function down(): void
    {
        DB::table('attention_orders')->whereNotNull('attention_date')->chunkById(250, function ($orders) {
            foreach ($orders as $order) {
                $first = DB::table('attention_orders')->where('patient_id', $order->patient_id)
                    ->where('attention_date', $order->attention_date)->orderBy('id')->value('id');
                if ((int) $first !== (int) $order->id) {
                    DB::table('attention_orders')->where('id', $order->id)->update(['attention_date' => null]);
                }
            }
        });

        Schema::table('attention_orders', function (Blueprint $table) {
            $table->unique(['patient_id', 'attention_date'], 'orders_unique_patient_day');
            $table->dropUnique('orders_unique_active_patient_day');
        });
        Schema::table('attention_orders', fn (Blueprint $table) => $table->dropColumn('active_attention_date'));
    }
};
