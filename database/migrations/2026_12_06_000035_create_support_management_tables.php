<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->text('description')->nullable();
            $table->decimal('monthly_price', 12, 2);
            $table->char('currency', 3)->default('PEN');
            $table->unsignedInteger('ticket_limit')->nullable();
            $table->decimal('hours_limit', 8, 2)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('support_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('support_plan_id')->constrained()->restrictOnDelete();
            $table->decimal('monthly_price', 12, 2);
            $table->char('currency', 3)->default('PEN');
            $table->unsignedTinyInteger('billing_day')->default(1);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'status']);
        });
        Schema::create('support_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_subscription_id')->constrained()->restrictOnDelete();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('number', 30)->nullable()->unique();
            $table->date('period');
            $table->date('due_on');
            $table->decimal('amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->char('currency', 3)->default('PEN');
            $table->string('status', 20)->default('pending')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['support_subscription_id', 'period']);
        });
        Schema::create('support_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('paid_on');
            $table->string('method', 30);
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('support_subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('subject', 200);
            $table->text('description');
            $table->string('priority', 20)->default('medium')->index();
            $table->string('status', 20)->default('open')->index();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('support_payments');
        Schema::dropIfExists('support_invoices');
        Schema::dropIfExists('support_subscriptions');
        Schema::dropIfExists('support_plans');
    }
};
