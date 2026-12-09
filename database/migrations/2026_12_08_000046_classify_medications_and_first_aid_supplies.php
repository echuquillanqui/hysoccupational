<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medications', function (Blueprint $table) {
            $table->string('inventory_type', 20)->default('medication')->after('site_id');
            $table->index(['site_id', 'inventory_type', 'active']);
        });
    }

    public function down(): void
    {
        Schema::table('medications', function (Blueprint $table) {
            $table->dropIndex(['site_id', 'inventory_type', 'active']);
            $table->dropColumn('inventory_type');
        });
    }
};
