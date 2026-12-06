<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diet_requests', function (Blueprint $table) {
            $table->text('diagnosis')->nullable()->change();
            $table->string('diet_type', 180)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('diet_requests')->whereNull('diagnosis')->update(['diagnosis' => '']);
        DB::table('diet_requests')->whereNull('diet_type')->update(['diet_type' => '']);
        Schema::table('diet_requests', function (Blueprint $table) {
            $table->text('diagnosis')->nullable(false)->change();
            $table->string('diet_type', 180)->nullable(false)->change();
        });
    }
};
