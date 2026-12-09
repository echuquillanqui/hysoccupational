<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinical_referrals', function (Blueprint $table) {
            $table->decimal('oxygen_saturation', 5, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('clinical_referrals', function (Blueprint $table) {
            $table->unsignedTinyInteger('oxygen_saturation')->nullable()->change();
        });
    }
};
