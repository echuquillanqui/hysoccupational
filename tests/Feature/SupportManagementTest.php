<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\EquipmentAsset;
use App\Models\EquipmentCaseType;
use App\Models\EquipmentIncident;
use App\Models\Role;
use App\Models\SupportInvoice;
use App\Models\SupportPayment;
use App\Models\SupportPlan;
use App\Models\SupportSubscription;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupportManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_system_admin_manages_monthly_support_billing_and_tickets(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('support.index'))->assertForbidden();
        $admin = User::factory()->create(['is_system_admin' => true]);
        $company = Company::create(['ruc' => '20123456789', 'legal_name' => 'Cliente Soporte']);
        $site = $company->sites()->create(['name' => 'Sede principal']);
        $admin->sites()->attach($site);
        $this->actingAs($admin)->post(route('work-site.select'), ['site_id' => $site->id])->assertRedirect(route('home'));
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
            'notes' => 'Primer abono', 'proof' => UploadedFile::fake()->image('comprobante.jpg'),
        ])->assertRedirect();
        $this->assertDatabaseHas('support_invoices', ['id' => $invoice->id, 'paid_amount' => '50.00', 'status' => 'partial']);
        $payment = SupportPayment::sole();
        Storage::disk('local')->assertExists($payment->proof_path);
        $this->get(route('support.payments.proof', $payment))->assertOk();
        $freePlan = SupportPlan::create(['name' => 'Gratuito', 'monthly_price' => 0, 'currency' => 'PEN', 'active' => true]);
        SupportSubscription::create(['company_id' => $company->id, 'support_plan_id' => $freePlan->id, 'monthly_price' => 0,
            'currency' => 'PEN', 'billing_day' => 5, 'starts_on' => '2026-12-01', 'status' => 'active']);
        $this->post(route('support.invoices.generate'), ['month' => '2026-12'])->assertRedirect();
        $this->assertDatabaseHas('support_invoices', ['amount' => 0, 'paid_amount' => 0, 'status' => 'paid']);
        $requester = User::factory()->create();
        $ticket = SupportTicket::create([
            'company_id' => $company->id, 'support_subscription_id' => $subscription->id, 'created_by' => $requester->id,
            'subject' => 'Error de acceso', 'description' => 'El usuario no puede iniciar sesión.', 'priority' => 'high', 'status' => 'open',
        ]);
        SupportTicketMessage::create(['support_ticket_id' => $ticket->id, 'user_id' => $requester->id, 'message' => $ticket->description]);
        $this->assertDatabaseHas('support_tickets', ['company_id' => $company->id, 'support_subscription_id' => $subscription->id, 'status' => 'open']);
        $this->assertDatabaseHas('support_ticket_messages', ['support_ticket_id' => $ticket->id, 'user_id' => $requester->id]);
        $this->get(route('support.index'))->assertOk()
            ->assertDontSee('Tickets activos')->assertDontSee('Historial de tickets');
        $this->get(route('equipment-support.index', ['tab' => 'system']))
            ->assertOk()->assertSee('Solicitudes del sistema')->assertSee('ST-000001')->assertSee('Error de acceso');
        $this->getJson(route('support.conversations'))->assertOk()->assertJsonPath('conversations.0.id', $ticket->id);
        $this->getJson(route('support.messages.index', $ticket))->assertOk()->assertJsonPath('can_send', true);
        $this->patch(route('support.tickets.update', $ticket), ['status' => 'resolved'])->assertRedirect();
        $this->patch(route('support.tickets.update', $ticket), ['status' => 'open'])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('support_tickets', ['id' => $ticket->id, 'status' => 'resolved']);
        $this->get(route('equipment-support.index', ['tab' => 'system-history']))
            ->assertOk()->assertSee('Historial de solicitudes')->assertSee('Ver historial')->assertSee('El usuario no puede iniciar sesión.');
    }

    public function test_user_requests_support_for_the_active_company_and_follows_the_conversation(): void
    {
        $company = Company::create(['ruc' => '20987654321', 'legal_name' => 'Cliente Portal']);
        $site = $company->sites()->create(['name' => 'Sede principal']);
        $role = Role::create(['name' => 'Solicitante', 'permissions' => []]);
        $user = User::factory()->create(['role_id' => $role->id]);
        $user->sites()->attach($site);

        $this->actingAs($user)->get(route('support.portal'))->assertOk()->assertSee('Solicitar soporte')->assertDontSee('Soporte y cobros')
            ->assertDontSee(route('equipment-support.index'), false)
            ->assertSee('support-kind-card')->assertSee('value="equipment"', false)
            ->assertDontSee('value="equipment" disabled', false);
        $this->post(route('support.request'), [
            'request_kind' => 'system',
            'subject' => 'No puedo registrar una atención',
            'description' => 'El formulario muestra un error al guardar.',
            'priority' => 'high',
        ])->assertRedirect(route('support.portal', ['ticket' => 1]));

        $ticket = SupportTicket::sole();
        $this->assertSame($company->id, $ticket->company_id);
        $this->assertSame($user->id, $ticket->created_by);
        $this->assertDatabaseHas('support_ticket_messages', [
            'support_ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'message' => 'El formulario muestra un error al guardar.',
        ]);
        $this->getJson(route('support.conversations'))->assertOk()->assertJsonPath('conversations.0.id', $ticket->id);
        $this->getJson(route('support.messages.index', $ticket).'?read=1')->assertOk()->assertJsonCount(1, 'messages');

        $this->post(route('support.messages.store', $ticket), ['message' => 'Adjunto más información.'])->assertRedirect();
        $asset = new EquipmentAsset;
        $asset->forceFill([
            'site_id' => $site->id, 'created_by' => $user->id, 'code' => 'EQ-001', 'name' => 'Laptop recepción',
            'category' => 'Computadora', 'status' => 'operational', 'active' => true,
        ]);
        $asset->save();
        $type = EquipmentCaseType::create([
            'company_id' => $company->id, 'name' => 'Falla de hardware', 'normalized_name' => 'falla de hardware', 'active' => true,
        ]);
        $this->post(route('support.request'), [
            'request_kind' => 'equipment', 'equipment_asset_id' => $asset->id, 'equipment_case_type_id' => $type->id,
            'subject' => 'Laptop no enciende', 'description' => 'No responde al botón de encendido.', 'priority' => 'urgent',
        ])->assertRedirect(route('support.portal', ['incident' => 1]));
        $incident = EquipmentIncident::sole();
        $this->assertSame($site->id, $incident->site_id);
        $this->assertSame('faulty', $asset->fresh()->status);
        $this->get(route('support.portal'))->assertOk()->assertSee('ST-000001')->assertSee('AV-000001')->assertSee('Laptop no enciende');
        $this->get(route('equipment-support.show', $incident))->assertOk()->assertSee('No responde al botón de encendido.');
        $this->getJson(route('support.conversations'))->assertOk()
            ->assertJsonFragment(['conversation_key' => 'equipment-'.$incident->id, 'reference' => 'AV-000001']);
        $this->getJson(route('support.incident-messages.index', $incident))->assertOk()->assertJsonCount(1, 'messages');
        $this->postJson(route('support.incident-messages.store', $incident), ['message' => 'El equipo sigue sin encender.'])
            ->assertCreated();
        $this->assertDatabaseHas('equipment_incident_comments', [
            'equipment_incident_id' => $incident->id, 'user_id' => $user->id, 'message' => 'El equipo sigue sin encender.',
        ]);
        $this->get(route('equipment-support.index'))->assertForbidden();
        $other = User::factory()->create();
        $this->actingAs($other)->post(route('support.messages.store', $ticket), ['message' => 'Mensaje ajeno.'])->assertForbidden();
    }
}
