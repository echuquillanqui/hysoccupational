<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable();
            $table->string('job_title', 100)->nullable();
            $table->string('profession', 100)->nullable();
            $table->string('specialty', 100)->nullable();
            $table->string('professional_register', 30)->nullable();
            $table->string('professional_license_number', 40)->nullable();
            $table->unique(['professional_register', 'professional_license_number'], 'users_professional_license_unique');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_professional_license_unique');
            $table->dropColumn([
                'phone', 'job_title', 'profession', 'specialty',
                'professional_register', 'professional_license_number',
            ]);
        });
    }
};
