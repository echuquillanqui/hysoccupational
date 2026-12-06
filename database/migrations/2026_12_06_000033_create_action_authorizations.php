<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('action_authorizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->string('type', 40);
            $table->foreignId('attention_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('prescription_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('requested_ip', 45)->nullable();
            $table->text('reason');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('approved_ip', 45)->nullable();
            $table->string('code_hash')->nullable();
            $table->timestamp('code_expires_at')->nullable();
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->foreignId('executed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('executed_ip', 45)->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamps();
            $table->index(['site_id', 'type']);
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->timestamp('reversed_at')->nullable()->index();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->restrictOnDelete();
        });
        Schema::table('medication_movements', function (Blueprint $table) {
            $table->foreignId('action_authorization_id')->nullable()->constrained()->restrictOnDelete();
        });

        $this->replacePermission('attention-orders.delete', 'attention-orders.cancel');
    }

    public function down(): void
    {
        $this->replacePermission('attention-orders.cancel', 'attention-orders.delete');
        Schema::table('medication_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('action_authorization_id');
        });
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reversed_by');
            $table->dropColumn('reversed_at');
        });
        Schema::dropIfExists('action_authorizations');
    }

    private function replacePermission(string $from, string $to): void
    {
        DB::table('roles')->orderBy('id')->eachById(function ($role) use ($from, $to) {
            $permissions = json_decode($role->permissions ?: '[]', true) ?: [];
            if (!in_array($from, $permissions, true)) {
                return;
            }
            $permissions = array_values(array_unique(array_map(
                fn ($permission) => $permission === $from ? $to : $permission,
                $permissions,
            )));
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions)]);
        });
    }
};
