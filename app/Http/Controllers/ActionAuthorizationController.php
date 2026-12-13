<?php

namespace App\Http\Controllers;

use App\Models\ActionAuthorization;
use App\Models\ActionAuthorizationMessage;
use App\Models\User;
use App\Support\DateRange;
use App\Support\WorkSite;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ActionAuthorizationController extends Controller
{
    public function conversations(Request $request)
    {
        $site = WorkSite::current($request);
        if (! $site) {
            return response()->json(['conversations' => []])->header('Cache-Control', 'private, no-store');
        }
        $user = $request->user();
        $query = ActionAuthorization::with('requester:id,name')->where('site_id', $site->id)
            ->whereIn('status', ['pending', 'approved'])->latest('id');
        if (! $user->hasAnyPermission('authorizations.view', 'authorizations.approve')) {
            $query->where('requested_by', $user->id);
        }
        $requests = $query->limit(30)->get();
        $unread = ActionAuthorizationMessage::whereIn('action_authorization_id', $requests->pluck('id'))
            ->where('user_id', '<>', $user->id)->whereNull('read_at')
            ->selectRaw('action_authorization_id, count(*) total')->groupBy('action_authorization_id')
            ->pluck('total', 'action_authorization_id');

        return response()->json(['conversations' => $requests->map(fn (ActionAuthorization $authorization) => [
            'id' => $authorization->id,
            'reference' => $authorization->type === ActionAuthorization::ORDER_CANCEL
                ? sprintf('OA-%06d', $authorization->attention_order_id)
                : sprintf('RM-%06d', $authorization->prescription_id),
            'action' => $authorization->type === ActionAuthorization::ORDER_CANCEL ? 'Anulación de orden' : 'Reversión de entrega',
            'requester' => $authorization->requester?->name ?? 'Usuario no disponible',
            'status' => $authorization->status,
            'status_label' => $authorization->status === 'approved' ? 'Código emitido' : 'Pendiente de aprobación',
            'unread' => (int) ($unread[$authorization->id] ?? 0),
            'messages_url' => route('authorizations.messages.index', $authorization, false),
        ])])->header('Cache-Control', 'private, no-store');
    }

    public function messages(Request $request, ActionAuthorization $authorization)
    {
        $this->authorizeChat($request, $authorization);
        $this->expireCodes();
        $markRead = $request->boolean('read');
        if ($markRead) {
            ActionAuthorizationMessage::where('action_authorization_id', $authorization->id)
                ->where('user_id', '<>', $request->user()->id)->whereNull('read_at')
                ->update(['read_at' => now(), 'read_by' => $request->user()->id, 'updated_at' => now()]);
        }
        $authorization->refresh();
        $messages = ActionAuthorizationMessage::with('author:id,name')
            ->where('action_authorization_id', $authorization->id)->latest('id')->limit(100)->get()->reverse()->values()
            ->map(fn (ActionAuthorizationMessage $message) => [
                'id' => $message->id,
                'author' => $message->author?->name ?? 'Usuario no disponible',
                'mine' => (int) $message->user_id === (int) $request->user()->id,
                'message' => $message->message,
                'time' => $message->created_at->setTimezone('America/Lima')->format('d/m/Y H:i'),
                'read' => $message->read_at !== null,
            ]);
        $unread = ActionAuthorizationMessage::where('action_authorization_id', $authorization->id)
            ->where('user_id', '<>', $request->user()->id)->whereNull('read_at')->count();

        return response()->json([
            'messages' => $messages, 'unread' => $unread,
            'can_send' => in_array($authorization->status, ['pending', 'approved'], true),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function sendMessage(Request $request, ActionAuthorization $authorization)
    {
        $this->authorizeChat($request, $authorization);
        $data = $request->validate(['message' => ['required', 'string', 'max:1000']]);
        $authorization->refresh();
        abort_unless(in_array($authorization->status, ['pending', 'approved'], true), 409, 'La conversación está cerrada.');
        ActionAuthorizationMessage::create([
            'action_authorization_id' => $authorization->id,
            'user_id' => $request->user()->id,
            'message' => trim($data['message']),
        ]);

        return response()->json(['saved' => true], 201);
    }

    public function index(Request $request)
    {
        $site = WorkSite::current($request);
        $this->expireCodes();
        $from = $request->query('from');
        $to = $request->query('to');
        if ($from || $to) {
            $from ??= $to;
            $to ??= $from;
            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }
            $request->query->set('period', 'custom');
            $request->query->set('from', $from);
            $request->query->set('to', $to);
        } else {
            $request->query->set('period', 'all');
        }
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['pending', 'approved', 'executed', 'rejected', 'expired'])],
            'type' => ['nullable', Rule::in([ActionAuthorization::ORDER_CANCEL, ActionAuthorization::PRESCRIPTION_REVERSE])],
            'requester_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        $dates = DateRange::fromRequest($request);
        $canApprove = $request->user()->hasPermission('authorizations.approve');
        if (! $site) {
            return view('authorizations.index', [
                'requests' => (new LengthAwarePaginator([], 0, 20))->withPath(route('authorizations.index')),
                'site' => null, 'canApprove' => $canApprove, 'dates' => $dates, 'requesters' => collect(),
            ]);
        }
        $query = ActionAuthorization::with([
            'requester:id,name', 'approver:id,name', 'executor:id,name', 'messages.author:id,name',
        ])
            ->addSelect([
                'order_attention_date' => DB::table('attention_orders')->select('attention_date')
                    ->whereColumn('attention_orders.id', 'action_authorizations.attention_order_id')->limit(1),
                'prescription_attention_date' => DB::table('prescriptions as audit_prescription')
                    ->join('attention_orders as audit_order', 'audit_order.id', '=', 'audit_prescription.attention_order_id')
                    ->select('audit_order.attention_date')->whereColumn('audit_prescription.id', 'action_authorizations.prescription_id')->limit(1),
            ])->where('site_id', $site->id)->latest('id');
        if (! $canApprove) {
            $query->where('requested_by', $request->user()->id);
        }
        if ($dates->from) {
            $fromDate = $dates->from->toDateString();
            $toDate = $dates->to->toDateString();
            $query->where(function ($query) use ($fromDate, $toDate) {
                $query->where(function ($query) use ($fromDate, $toDate) {
                    $query->where('type', ActionAuthorization::ORDER_CANCEL)
                        ->whereIn('attention_order_id', DB::table('attention_orders')->select('id')->whereBetween('attention_date', [$fromDate, $toDate]));
                })->orWhere(function ($query) use ($fromDate, $toDate) {
                    $query->where('type', ActionAuthorization::PRESCRIPTION_REVERSE)
                        ->whereIn('prescription_id', DB::table('prescriptions as filter_prescription')
                            ->join('attention_orders as filter_order', 'filter_order.id', '=', 'filter_prescription.attention_order_id')
                            ->whereBetween('filter_order.attention_date', [$fromDate, $toDate])->select('filter_prescription.id'));
                });
            });
        }
        $query->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value));
        $query->when($filters['type'] ?? null, fn ($query, $value) => $query->where('type', $value));
        $query->when($filters['requester_id'] ?? null, fn ($query, $value) => $query->where('requested_by', $value));
        $query->when(trim($filters['q'] ?? ''), function ($query, $value) {
            $number = preg_replace('/\D+/', '', $value);
            $query->where(function ($query) use ($value, $number) {
                $query->where('reason', 'like', "%{$value}%")
                    ->orWhereHas('requester', fn ($user) => $user->where('name', 'like', "%{$value}%"));
                if ($number !== '') {
                    $query->orWhere('id', (int) $number)->orWhere('attention_order_id', (int) $number)
                        ->orWhere('prescription_id', (int) $number);
                }
            });
        });

        return view('authorizations.index', [
            'requests' => $query->paginate(20)->withQueryString(), 'site' => $site, 'canApprove' => $canApprove,
            'dates' => $dates,
            'requesters' => User::withTrashed()->whereIn('id', ActionAuthorization::where('site_id', $site->id)->select('requested_by'))
                ->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function requestOrder(Request $request, int $order)
    {
        $this->expireCodes();
        $data = $request->validate(['reason' => ['required', 'string', 'min:20', 'max:1000']]);
        $site = WorkSite::current($request);
        abort_unless($site, 403);
        $error = DB::transaction(function () use ($request, $site, $order, $data) {
            $record = DB::table('attention_orders')->where('id', $order)->where('site_id', $site->id)
                ->whereNull('deleted_at')->lockForUpdate()->first();
            abort_unless($record, 404);
            if (DB::table('clinical_entries')->where('attention_order_id', $order)->where('is_draft', false)->whereNull('deleted_at')->exists()
                || DB::table('prescriptions')->where('attention_order_id', $order)->exists()) {
                return 'La orden tiene evoluciones clínicas o recetas y no puede anularse.';
            }
            if ($this->activeRequest(ActionAuthorization::ORDER_CANCEL, 'attention_order_id', $order)->exists()) {
                return 'Ya existe una solicitud activa para esta orden.';
            }
            ActionAuthorization::create([
                'site_id' => $site->id, 'type' => ActionAuthorization::ORDER_CANCEL,
                'attention_order_id' => $order, 'requested_by' => $request->user()->id,
                'requested_ip' => $request->ip(), 'reason' => trim($data['reason']),
            ]);

            return null;
        }, 3);

        return $error ? back()->withErrors(['authorization' => $error])
            : back()->with('status', 'Solicitud enviada al supervisor. Ingresa aquí el código cuando sea aprobada.');
    }

    public function requestPrescription(Request $request, int $prescription)
    {
        $this->expireCodes();
        $data = $request->validate(['reason' => ['required', 'string', 'min:20', 'max:1000']]);
        $site = WorkSite::current($request);
        abort_unless($site, 403);
        $error = DB::transaction(function () use ($request, $site, $prescription, $data) {
            $record = DB::table('prescriptions as r')->join('attention_orders as o', 'o.id', '=', 'r.attention_order_id')
                ->where('r.id', $prescription)->where('o.site_id', $site->id)->whereNotNull('r.dispensed_at')
                ->whereNull('r.reversed_at')->lockForUpdate()->first(['r.id']);
            abort_unless($record, 404);
            if ($this->activeRequest(ActionAuthorization::PRESCRIPTION_REVERSE, 'prescription_id', $prescription)->exists()) {
                return 'Ya existe una solicitud activa para esta receta.';
            }
            ActionAuthorization::create([
                'site_id' => $site->id, 'type' => ActionAuthorization::PRESCRIPTION_REVERSE,
                'prescription_id' => $prescription, 'requested_by' => $request->user()->id,
                'requested_ip' => $request->ip(), 'reason' => trim($data['reason']),
            ]);

            return null;
        }, 3);

        return $error ? back()->withErrors(['authorization' => $error])
            : back()->with('status', 'Solicitud enviada al supervisor. Ingresa aquí el código cuando sea aprobada.');
    }

    public function approve(Request $request, ActionAuthorization $authorization)
    {
        $site = WorkSite::current($request);
        abort_unless($site && $authorization->site_id === $site->id, 404);
        abort_if($authorization->requested_by === $request->user()->id, 403, 'No puedes aprobar tu propia solicitud.');
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DB::transaction(function () use ($request, $authorization, $code) {
            $locked = ActionAuthorization::whereKey($authorization->id)->where('status', 'pending')->lockForUpdate()->firstOrFail();
            $locked->update([
                'status' => 'approved', 'approved_by' => $request->user()->id,
                'approved_ip' => $request->ip(),
                'code_hash' => Hash::make($code), 'code_expires_at' => now()->addMinutes(5),
                'failed_attempts' => 0, 'approved_at' => now(),
            ]);
        });

        return back()->with('status', 'Solicitud aprobada. Comparte el código con el solicitante.')
            ->with('authorization_code', $code)->with('authorization_id', $authorization->id);
    }

    public function reject(Request $request, ActionAuthorization $authorization)
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'min:10', 'max:500']]);
        $site = WorkSite::current($request);
        abort_unless($site && $authorization->site_id === $site->id, 404);
        abort_if($authorization->requested_by === $request->user()->id, 403);
        ActionAuthorization::whereKey($authorization->id)->where('status', 'pending')->update([
            'status' => 'rejected', 'rejected_at' => now(), 'rejected_by' => $request->user()->id,
            'rejection_reason' => trim($data['rejection_reason']),
        ]);

        return back()->with('status', 'Solicitud rechazada.');
    }

    public function execute(Request $request, ActionAuthorization $authorization)
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $result = DB::transaction(function () use ($request, $authorization, $data) {
            $locked = ActionAuthorization::whereKey($authorization->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->requested_by === $request->user()->id, 403);
            $requiredPermission = $locked->type === ActionAuthorization::ORDER_CANCEL
                ? 'attention-orders.cancel' : 'pharmacy.reverse';
            abort_unless($request->user()->hasPermission($requiredPermission), 403);
            if ($locked->status !== 'approved') {
                return 'La solicitud ya no tiene un código activo.';
            }
            if (! $locked->code_expires_at || $locked->code_expires_at->isPast()) {
                $locked->update(['status' => 'expired', 'code_hash' => null]);

                return 'El código venció. Presenta una nueva solicitud.';
            }
            if (! Hash::check($data['code'], $locked->code_hash)) {
                $attempts = $locked->failed_attempts + 1;
                $locked->update([
                    'failed_attempts' => $attempts, 'status' => $attempts >= 3 ? 'expired' : 'approved',
                    'code_hash' => $attempts >= 3 ? null : $locked->code_hash,
                ]);

                return $attempts >= 3 ? 'Código bloqueado tras tres intentos.' : 'Código incorrecto.';
            }
            $locked->type === ActionAuthorization::ORDER_CANCEL
                ? $this->cancelOrder($locked, $request->user()->id)
                : $this->reversePrescription($locked, $request->user()->id);
            $locked->update([
                'status' => 'executed', 'executed_at' => now(), 'executed_by' => $request->user()->id,
                'executed_ip' => $request->ip(),
                'code_hash' => null,
            ]);

            return null;
        }, 3);

        if ($result) {
            return back()->withErrors(['code' => $result])->withInput();
        }

        return redirect()->route(
            $authorization->type === ActionAuthorization::ORDER_CANCEL ? 'attention-orders.index' : 'pharmacy.index',
            $authorization->type === ActionAuthorization::PRESCRIPTION_REVERSE ? ['status' => 'dispensed'] : [],
        )->with('status', 'Acción ejecutada y registrada en la auditoría.');
    }

    private function cancelOrder(ActionAuthorization $authorization, int $user): void
    {
        abort_if(DB::table('clinical_entries')->where('attention_order_id', $authorization->attention_order_id)
            ->where('is_draft', false)->whereNull('deleted_at')->exists()
            || DB::table('prescriptions')->where('attention_order_id', $authorization->attention_order_id)->exists(),
            409, 'La orden recibió información clínica después de la solicitud y ya no puede anularse.');
        $updated = DB::table('attention_orders')->where('id', $authorization->attention_order_id)
            ->where('site_id', $authorization->site_id)->whereNull('deleted_at')->update([
                'deleted_at' => now(), 'deleted_by' => $user, 'updated_at' => now(),
            ]);
        abort_unless($updated, 409, 'La orden ya no está disponible.');
    }

    private function reversePrescription(ActionAuthorization $authorization, int $user): void
    {
        $recipe = DB::table('prescriptions')->where('id', $authorization->prescription_id)
            ->whereNull('reversed_at')->lockForUpdate()->first();
        abort_unless($recipe, 409, 'La receta ya fue revertida.');
        $quantities = DB::table('medication_movements')->where('prescription_id', $recipe->id)
            ->select('medication_id')->selectRaw("SUM(CASE WHEN type = 'salida' THEN quantity ELSE -quantity END) quantity")
            ->groupBy('medication_id')->havingRaw('quantity > 0')->orderBy('medication_id')->get();
        foreach ($quantities as $quantity) {
            $medication = DB::table('medications')->where('id', $quantity->medication_id)->lockForUpdate()->first();
            abort_unless($medication && (int) $medication->site_id === (int) $authorization->site_id, 409);
            $stock = (int) $medication->stock + (int) $quantity->quantity;
            DB::table('medications')->where('id', $medication->id)->update(['stock' => $stock, 'updated_at' => now()]);
            DB::table('medication_movements')->insert([
                'medication_id' => $medication->id, 'user_id' => $user, 'prescription_id' => $recipe->id,
                'action_authorization_id' => $authorization->id,
                'type' => 'entrada', 'quantity' => $quantity->quantity, 'stock_after' => $stock,
                'occurred_on' => today('America/Lima'), 'reason' => 'Reversión autorizada de receta',
                'partial_reason' => $authorization->reason, 'created_at' => now(),
            ]);
        }
        DB::table('prescriptions')->where('id', $recipe->id)->update(['reversed_at' => now(), 'reversed_by' => $user]);
    }

    private function activeRequest(string $type, string $column, int $id)
    {
        return ActionAuthorization::where('type', $type)->where($column, $id)->whereIn('status', ['pending', 'approved']);
    }

    private function authorizeChat(Request $request, ActionAuthorization $authorization): void
    {
        $site = WorkSite::current($request);
        abort_unless($site && (int) $authorization->site_id === (int) $site->id, 404);
        abort_unless((int) $authorization->requested_by === (int) $request->user()->id
            || $request->user()->hasAnyPermission('authorizations.view', 'authorizations.approve'), 403);
    }

    private function expireCodes(): void
    {
        ActionAuthorization::where('status', 'approved')->where('code_expires_at', '<', now())
            ->update(['status' => 'expired', 'code_hash' => null]);
    }
}
