<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('message');
            $table->timestamps();
            $table->index(['support_ticket_id', 'id']);
        });
        DB::table('roles')->orderBy('id')->eachById(function ($role) {
            $permissions = json_decode($role->permissions ?: '[]', true) ?: [];
            if (! in_array('support.request', $permissions, true)) {
                $permissions[] = 'support.request';
                DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode(array_values($permissions))]);
            }
        });
    }

    public function down(): void
    {
        DB::table('roles')->orderBy('id')->eachById(function ($role) {
            $permissions = array_values(array_filter(json_decode($role->permissions ?: '[]', true) ?: [], fn ($permission) => $permission !== 'support.request'));
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions)]);
        });
        Schema::dropIfExists('support_ticket_messages');
    }
};
