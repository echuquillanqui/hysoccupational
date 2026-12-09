<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_settings', function (Blueprint $table) {
            $table->id();
            $table->string('database_frequency', 20)->default('daily');
            $table->string('files_frequency', 20)->default('daily');
            $table->timestamp('database_last_run_at')->nullable();
            $table->timestamp('files_last_run_at')->nullable();
            $table->timestamps();
        });
        DB::table('backup_settings')->insert(['id' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_settings');
    }
};
