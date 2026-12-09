<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attention_orders', function (Blueprint $table) {
            $table->string('care_type', 20)->default('consultation')->after('attention_date');
            $table->index(['site_id', 'care_type', 'attention_date']);
        });
    }

    public function down(): void
    {
        Schema::table('attention_orders', function (Blueprint $table) {
            $table->dropIndex(['site_id', 'care_type', 'attention_date']);
            $table->dropColumn('care_type');
        });
    }
};
