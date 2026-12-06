<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\SupportInvoice;
use App\Models\SupportPlan;
use App\Models\SupportSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_system_admin_manages_monthly_support_billing_and_tickets(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('support.index'))->assertForbidden();
        $admin = User::factory()->create(['is_system_admin' => true]);
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Cliente Soporte']);
        $this->actingAs($admin)->post(route('support.plans.store'), [
            'name' => 'Plan mensual', 'monthly_price' => '150.00', 'currency' => 'PEN', 'ticket_limit' => 10, 'hours_limit' => 5, 'active' => 1,
        ])->assertRedirect(route('support.index', ['tab' => 'plans']));
        $plan = SupportPlan::sole();
        $this->post(route('support.subscriptions.store'), [
            'company_id' => $company->id, 'support_plan_id' => $plan->id, 'monthly_price' => '150.00', 'currency' => 'PEN',
            'billing_day' => 5, 'starts_on' => '2026-12-01',
        ])->assertRedirect(route('support.index', ['tab' => 'subscriptions']));
        $subscription = SupportSubscription::sole();
        $this->post(route('support.invoices.generate'), ['month' => '2026-12'])->assertRedirect();
        $this->post(route('support.invoices.generate'), ['month' => '2026-12'])->assertRedirect();
        $invoice = SupportInvoice::sole();
        $this->assertSame('SOP-202612-000001', $invoice->number);
        $this->post(route('support.payments.store', $invoice), [
            'amount' => '50.00', 'paid_on' => '2026-12-05', 'method' => 'yape', 'reference' => 'OP-001',
        ])->assertRedirect();
        $this->assertDatabaseHas('support_invoices', ['id' => $invoice->id, 'paid_amount' => '50.00', 'status' => 'partial']);
        $this->post(route('support.tickets.store'), [
            'company_id' => $company->id, 'subject' => 'Error de acceso', 'description' => 'El usuario no puede iniciar sesión.', 'priority' => 'high',
        ])->assertRedirect(route('support.index', ['tab' => 'tickets']));
        $this->assertDatabaseHas('support_tickets', ['company_id' => $company->id, 'support_subscription_id' => $subscription->id, 'status' => 'open']);
    }
}
