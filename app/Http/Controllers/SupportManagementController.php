<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\EquipmentAsset;
use App\Models\EquipmentCaseType;
use App\Models\EquipmentIncident;
use App\Models\Site;
use App\Models\SupportInvoice;
use App\Models\SupportPayment;
use App\Models\SupportPlan;
use App\Models\SupportSubscription;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Support\WorkSite;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class SupportManagementController extends Controller
{
    public function portal(Request $request)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 403);
        $tickets = DB::table('support_tickets')->where('created_by', $request->user()->id)->select([
            DB::raw("'system' as kind"), 'id', 'subject', 'priority', 'status', 'updated_at', DB::raw('NULL as equipment_name'),
        ]);
        $incidents = DB::table('equipment_incidents as incidents')->join('equipment_assets as asset', 'asset.id', '=', 'incidents.equipment_asset_id')
            ->where('incidents.site_id', $site->id)->where('incidents.created_by', $request->user()->id)->select([
                DB::raw("'equipment' as kind"), 'incidents.id', 'incidents.subject', 'incidents.priority', 'incidents.status',
                'incidents.updated_at', 'asset.name as equipment_name',
            ]);

        return view('support.portal', [
            'site' => $site,
            'requests' => DB::query()->fromSub($tickets->unionAll($incidents), 'requests')->latest('updated_at')->paginate(15)->withQueryString(),
            'assets' => EquipmentAsset::where('site_id', $site->id)->where('active', true)->orderBy('name')->get(),
            'equipmentTypes' => EquipmentCaseType::where('company_id', $site->company_id)->where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function requestTicket(Request $request)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 403);
        $request->mergeIfMissing(['request_kind' => 'system']);
        $data = $request->validate([
            'request_kind' => ['required', Rule::in(['system', 'equipment'])],
            'subject' => ['required', 'string', 'max:200'], 'description' => ['required', 'string', 'max:10000'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'equipment_asset_id' => ['nullable', 'required_if:request_kind,equipment', 'integer',
                Rule::exists('equipment_assets', 'id')->where('site_id', $site->id)->where('active', true)],
            'equipment_case_type_id' => ['nullable', 'integer',
                Rule::exists('equipment_case_types', 'id')->where('company_id', $site->company_id)->where('active', true)],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx', 'max:10240'],
        ]);
        if ($data['request_kind'] === 'equipment') {
            return $this->requestEquipmentIncident($request, $site, $data);
        }
        $subscription = SupportSubscription::where('company_id', $site->company_id)->where('status', 'active')->latest('id')->first();
        $ticket = SupportTicket::create(collect($data)->only(['subject', 'description', 'priority'])->all() + ['company_id' => $site->company_id, 'support_subscription_id' => $subscription?->id,
            'created_by' => $request->user()->id, 'status' => 'open']);
        SupportTicketMessage::create(['support_ticket_id' => $ticket->id, 'user_id' => $request->user()->id, 'message' => $data['description']]);

        return redirect()->route('support.portal', ['ticket' => $ticket->id])->with('status', 'Solicitud de soporte '.sprintf('ST-%06d', $ticket->id).' registrada. Chat activado.');
    }

    private function requestEquipmentIncident(Request $request, Site $site, array $data)
    {
        $attachment = $data['attachment'] ?? null;
        $path = $attachment?->store('equipment-incidents', 'local');
        try {
            $incident = DB::transaction(function () use ($request, $site, $data, $attachment, $path) {
                $incident = new EquipmentIncident;
                $incident->fill([
                    'equipment_case_type_id' => $data['equipment_case_type_id'] ?? null,
                    'subject' => $data['subject'], 'description' => $data['description'], 'priority' => $data['priority'],
                ]);
                $incident->forceFill([
                    'site_id' => $site->id, 'equipment_asset_id' => $data['equipment_asset_id'],
                    'created_by' => $request->user()->id, 'status' => 'open', 'reported_at' => now(),
                ])->save();
                $incident->comments()->create([
                    'user_id' => $request->user()->id, 'message' => 'Avería registrada: '.$data['description'],
                    'attachment_path' => $path, 'attachment_name' => $attachment?->getClientOriginalName(),
                    'attachment_mime' => $attachment?->getMimeType(),
                ]);
                EquipmentAsset::whereKey($data['equipment_asset_id'])->where('status', 'operational')->update(['status' => 'faulty']);

                return $incident;
            }, 3);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return redirect()->route('support.portal', ['incident' => $incident->id])
            ->with('status', 'Solicitud de avería '.sprintf('AV-%06d', $incident->id).' registrada.');
    }

    public function addMessage(Request $request, SupportTicket $ticket)
    {
        $this->authorizeConversation($request, $ticket);
        $data = $request->validate(['message' => ['required', 'string', 'max:5000']]);
        abort_if(in_array($ticket->status, ['resolved', 'closed', 'cancelled'], true), 409, 'El ticket está finalizado.');
        SupportTicketMessage::create(['support_ticket_id' => $ticket->id, 'user_id' => $request->user()->id, 'message' => trim($data['message'])]);
        $ticket->touch();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Respuesta registrada.'], 201);
        }

        return back()->with('status', 'Respuesta registrada.');
    }

    public function conversations(Request $request)
    {
        $query = SupportTicket::with(['company', 'creator'])->withCount(['messages as unread' => fn ($messages) => $messages
            ->where('user_id', '!=', $request->user()->id)->whereNull('read_at')]);
        if (! $request->user()->is_system_admin) {
            $query->where('created_by', $request->user()->id);
        }

        $tickets = $query->whereIn('status', ['open', 'in_progress', 'waiting'])->latest('updated_at')->get();

        $conversations = $tickets->map(fn ($ticket) => [
            'id' => $ticket->id,
            'conversation_key' => 'system-'.$ticket->id,
            'reference' => sprintf('ST-%06d', $ticket->id),
            'subject' => $ticket->subject,
            'company' => $ticket->company->legal_name,
            'requester' => $ticket->creator?->name,
            'status' => $ticket->status,
            'status_label' => ['open' => 'Abierto', 'in_progress' => 'En progreso', 'waiting' => 'En espera'][$ticket->status],
            'unread' => $ticket->unread,
            'messages_url' => route('support.messages.index', $ticket, false),
            'updated_at' => $ticket->updated_at,
        ]);

        $incidents = EquipmentIncident::query()->with(['asset.site.company', 'creator'])
            ->whereIn('status', ['open', 'assigned', 'in_progress', 'waiting'])
            ->when(! $request->user()->is_system_admin, fn ($query) => $query->where('created_by', $request->user()->id))
            ->latest('updated_at')->get()->map(fn ($incident) => [
                'id' => $incident->id,
                'conversation_key' => 'equipment-'.$incident->id,
                'reference' => sprintf('AV-%06d', $incident->id),
                'subject' => $incident->subject,
                'company' => $incident->asset->site->company->legal_name,
                'requester' => $incident->creator?->name,
                'status' => $incident->status,
                'status_label' => EquipmentIncident::STATUSES[$incident->status],
                'unread' => 0,
                'messages_url' => route('support.incident-messages.index', $incident, false),
                'updated_at' => $incident->updated_at,
            ]);

        return response()->json(['conversations' => $conversations->concat($incidents)->sortByDesc('updated_at')->values()]);
    }

    public function messages(Request $request, SupportTicket $ticket)
    {
        $this->authorizeConversation($request, $ticket);
        if ($request->boolean('read')) {
            $ticket->messages()->where('user_id', '!=', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        }
        $messages = $ticket->messages()->with('author')->get();

        return response()->json([
            'messages' => $messages->map(fn ($message) => [
                'id' => $message->id, 'author' => $message->author->name, 'message' => $message->message,
                'mine' => $message->user_id === $request->user()->id, 'read' => (bool) $message->read_at,
                'time' => $message->created_at->setTimezone('America/Lima')->format('d/m/Y H:i'),
            ]),
            'can_send' => ! in_array($ticket->status, ['resolved', 'closed', 'cancelled'], true),
            'unread' => $ticket->messages()->where('user_id', '!=', $request->user()->id)->whereNull('read_at')->count(),
        ]);
    }

    public function incidentMessages(Request $request, EquipmentIncident $incident)
    {
        $this->authorizeIncidentConversation($request, $incident);
        $comments = $incident->comments()->with('user')
            ->when(! $request->user()->is_system_admin, fn ($query) => $query->where('is_internal', false))->get();

        return response()->json([
            'messages' => $comments->map(fn ($comment) => [
                'id' => $comment->id, 'author' => $comment->user->name, 'message' => $comment->message,
                'mine' => $comment->user_id === $request->user()->id, 'read' => true,
                'time' => $comment->created_at->setTimezone('America/Lima')->format('d/m/Y H:i'),
            ]),
            'can_send' => ! in_array($incident->status, ['resolved', 'closed', 'cancelled'], true),
            'unread' => 0,
        ]);
    }

    public function addIncidentMessage(Request $request, EquipmentIncident $incident)
    {
        $this->authorizeIncidentConversation($request, $incident);
        abort_if(in_array($incident->status, ['resolved', 'closed', 'cancelled'], true), 409, 'La avería está finalizada.');
        $data = $request->validate(['message' => ['required', 'string', 'max:5000']]);
        $incident->comments()->create([
            'user_id' => $request->user()->id,
            'message' => trim($data['message']), 'is_internal' => false,
        ]);
        $incident->touch();

        return $request->expectsJson()
            ? response()->json(['message' => 'Respuesta registrada.'], 201)
            : back()->with('status', 'Respuesta registrada.');
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'tab' => ['nullable', Rule::in(['summary', 'plans', 'subscriptions', 'billing', 'tickets', 'history'])],
            'month' => ['nullable', 'date_format:Y-m'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
        ]);
        $tab = $data['tab'] ?? 'summary';
        $month = $data['month'] ?? now('America/Lima')->format('Y-m');
        $companyId = $data['company_id'] ?? null;
        $period = CarbonImmutable::createFromFormat('Y-m-d', $month.'-01', 'America/Lima');
        SupportInvoice::where('status', 'pending')->whereDate('due_on', '<', today('America/Lima'))->update(['status' => 'overdue']);
        $invoices = SupportInvoice::with(['company', 'subscription.plan', 'payments.recorder'])->whereDate('period', $period)->orderByDesc('id')->get();
        $summary = [
            'active' => SupportSubscription::where('status', 'active')->count(),
            'billed' => $invoices->sum('amount'), 'paid' => $invoices->sum('paid_amount'),
            'pending' => $invoices->sum(fn ($invoice) => max(0, (float) $invoice->amount - (float) $invoice->paid_amount)),
            'tickets' => SupportTicket::whereIn('status', ['open', 'in_progress', 'waiting'])->count(),
        ];
        $activeStatuses = ['open', 'in_progress', 'waiting'];
        $finalStatuses = ['resolved', 'closed', 'cancelled'];
        $ticketStats = [
            'active' => SupportTicket::whereIn('status', $activeStatuses)->count(),
            'history' => SupportTicket::whereIn('status', $finalStatuses)->count(),
            'unread' => SupportTicketMessage::whereNull('read_at')->where('user_id', '!=', $request->user()->id)
                ->whereIn('support_ticket_id', SupportTicket::whereIn('status', $activeStatuses)->select('id'))->count(),
        ];
        $activeByCompany = SupportTicket::whereIn('status', $activeStatuses)->groupBy('company_id')
            ->selectRaw('company_id, count(*) as total')->pluck('total', 'company_id');
        $historyByCompany = SupportTicket::whereIn('status', $finalStatuses)->groupBy('company_id')
            ->selectRaw('company_id, count(*) as total')->pluck('total', 'company_id');
        $companies = Company::orderBy('legal_name')->get()->each(function ($company) use ($activeByCompany, $historyByCompany) {
            $company->setAttribute('active_support_tickets_count', (int) ($activeByCompany[$company->id] ?? 0));
            $company->setAttribute('history_support_tickets_count', (int) ($historyByCompany[$company->id] ?? 0));
        });
        $ticketsQuery = SupportTicket::with(['company', 'subscription.plan', 'creator'])->withCount('messages')
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->when($tab === 'history', fn ($query) => $query->with('messages.author')->whereIn('status', $finalStatuses), fn ($query) => $query->whereIn('status', $activeStatuses))
            ->latest('id');

        return view('support.index', [
            'tab' => $tab, 'month' => $month, 'companyId' => $companyId, 'ticketStats' => $ticketStats, 'summary' => $summary, 'invoices' => $invoices,
            'plans' => SupportPlan::orderBy('name')->get(), 'companies' => $companies,
            'subscriptions' => SupportSubscription::with(['company', 'plan'])->latest('id')->get(),
            'tickets' => $ticketsQuery->paginate(15)->withQueryString(),
        ]);
    }

    public function savePlan(Request $request, ?SupportPlan $plan = null)
    {
        $this->authorizeAdmin($request);
        $plan ??= new SupportPlan;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('support_plans', 'name')->ignore($plan->id)],
            'description' => ['nullable', 'string', 'max:2000'], 'monthly_price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'currency' => ['required', Rule::in(['PEN'])], 'ticket_limit' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'hours_limit' => ['nullable', 'numeric', 'min:0.5', 'max:100000'], 'active' => ['nullable', 'boolean'],
        ]);
        $data['active'] = $request->boolean('active');
        $plan->fill($data)->save();

        return redirect()->route('support.index', ['tab' => 'plans'])->with('status', $plan->wasRecentlyCreated ? 'Plan registrado.' : 'Plan actualizado.');
    }

    public function saveSubscription(Request $request)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'], 'support_plan_id' => ['required', 'integer', 'exists:support_plans,id'],
            'monthly_price' => ['required', 'numeric', 'min:0', 'max:9999999999'], 'currency' => ['required', Rule::in(['PEN'])],
            'billing_day' => ['required', 'integer', 'between:1,28'], 'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'], 'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if (SupportSubscription::where('company_id', $data['company_id'])->where('status', 'active')->exists()) {
            throw ValidationException::withMessages(['company_id' => 'La empresa ya tiene una suscripción activa.']);
        }
        SupportSubscription::create($data + ['status' => 'active']);

        return redirect()->route('support.index', ['tab' => 'subscriptions'])->with('status', 'Suscripción registrada.');
    }

    public function updateSubscription(Request $request, SupportSubscription $subscription)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended', 'cancelled'])]]);
        $subscription->update($data + ['ends_on' => $data['status'] === 'cancelled' ? today('America/Lima') : $subscription->ends_on]);

        return back()->with('status', 'Estado de la suscripción actualizado.');
    }

    public function generateInvoices(Request $request)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate(['month' => ['required', 'date_format:Y-m']]);
        $period = CarbonImmutable::createFromFormat('Y-m-d', $data['month'].'-01', 'America/Lima');
        $end = $period->endOfMonth();
        $created = 0;
        SupportSubscription::where('status', 'active')->whereDate('starts_on', '<=', $end)
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $period))->each(function ($subscription) use ($period, &$created) {
                if (SupportInvoice::where('support_subscription_id', $subscription->id)->whereDate('period', $period)->exists()) {
                    return;
                }
                $due = $period->setDay(min($subscription->billing_day, $period->daysInMonth));
                $amount = (float) $subscription->monthly_price;
                $invoice = SupportInvoice::create(['support_subscription_id' => $subscription->id, 'company_id' => $subscription->company_id,
                    'period' => $period, 'due_on' => $due, 'amount' => $amount, 'currency' => $subscription->currency, 'status' => $amount > 0 ? 'pending' : 'paid']);
                $invoice->update(['number' => sprintf('SOP-%s-%06d', $period->format('Ym'), $invoice->id)]);
                $created++;
            });

        return redirect()->route('support.index', ['tab' => 'billing', 'month' => $data['month']])->with('status', "Se generaron $created cargos mensuales.");
    }

    public function savePayment(Request $request, SupportInvoice $invoice)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:0.01'], 'paid_on' => ['required', 'date_format:Y-m-d'],
            'method' => ['required', Rule::in(['transfer', 'yape', 'plin', 'cash', 'deposit', 'other'])], 'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'], 'proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']]);
        $proofPath = $request->file('proof')?->store('support-payments', 'local');
        unset($data['proof']);
        try {
            DB::transaction(function () use ($request, $invoice, $data, $proofPath) {
                $locked = SupportInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
                $balance = (float) $locked->amount - (float) $locked->paid_amount;
                if ($balance <= 0) {
                    throw ValidationException::withMessages(['amount' => 'Este cargo no tiene saldo pendiente.']);
                }
                if ((float) $data['amount'] > $balance + 0.001) {
                    throw ValidationException::withMessages(['amount' => 'El pago supera el saldo pendiente.']);
                }
                SupportPayment::create($data + ['support_invoice_id' => $locked->id, 'recorded_by' => $request->user()->id, 'proof_path' => $proofPath]);
                $paid = (float) $locked->paid_amount + (float) $data['amount'];
                $locked->update(['paid_amount' => $paid, 'status' => $paid + 0.001 >= (float) $locked->amount ? 'paid' : 'partial']);
            });
        } catch (\Throwable $exception) {
            if ($proofPath) {
                Storage::disk('local')->delete($proofPath);
            }
            throw $exception;
        }

        return back()->with('status', 'Pago registrado correctamente.');
    }

    public function paymentProof(Request $request, SupportPayment $payment)
    {
        $this->authorizeAdmin($request);
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->download($payment->proof_path, 'comprobante-'.$payment->id.'.'.pathinfo($payment->proof_path, PATHINFO_EXTENSION));
    }

    public function updateTicket(Request $request, SupportTicket $ticket)
    {
        $this->authorizeAdmin($request);
        if ($ticket->status === 'resolved') {
            throw ValidationException::withMessages(['status' => 'El ticket ya fue resuelto y su estado no puede modificarse.']);
        }
        $data = $request->validate(['status' => ['required', Rule::in(['open', 'in_progress', 'waiting', 'resolved', 'closed', 'cancelled'])]]);
        $ticket->update($data + ['resolved_at' => in_array($data['status'], ['resolved', 'closed'], true) ? now() : null]);

        return back()->with('status', 'Estado del ticket actualizado.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->is_system_admin, 403);
    }

    private function authorizeConversation(Request $request, SupportTicket $ticket): void
    {
        abort_unless($request->user()->is_system_admin || (int) $ticket->created_by === (int) $request->user()->id, 403);
    }

    private function authorizeIncidentConversation(Request $request, EquipmentIncident $incident): void
    {
        abort_unless($request->user()->is_system_admin || (int) $incident->created_by === (int) $request->user()->id, 403);
    }
}
