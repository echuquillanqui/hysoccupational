<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('drive_settings')->update(['enabled' => false, 'updated_at' => now()]);
    }

    public function down(): void
    {
        // La preferencia elegida por el usuario no debe alterarse al revertir código.
    }
};
