<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('action_authorization_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('action_authorization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('message');
            $table->timestamp('read_at')->nullable()->index();
            $table->foreignId('read_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['action_authorization_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('action_authorization_messages');
    }
};
