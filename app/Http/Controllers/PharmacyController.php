<?php

namespace App\Http\Controllers;

use App\Models\ActionAuthorization;
use App\Support\DateRange;
use App\Support\PrescriptionDispensing;
use App\Support\WorkSite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PharmacyController extends Controller
{
    public function index(Request $request)
    {
        $site = WorkSite::current($request);
        $data = $request->validate(['status' => 'nullable|in:pending,dispensed']);
        $status = $data['status'] ?? 'pending';
        $dates = DateRange::fromRequest($request, 'date');
        $recipes = null;
        $items = collect();
        $movements = collect();
        $authorizations = collect();
        if ($site) {
            $query = $this->prescriptions($site->id)
                ->join('patients as p', 'p.id', '=', 'o.patient_id')
                ->select('r.id', 'r.created_at', 'r.dispensed_at', 'r.dispensing_completed_at', 'r.reversed_at', 'p.first_names', 'p.last_names', 'p.document_number');
            if ($status === 'dispensed') {
                $query->whereNotNull('r.dispensing_completed_at')->orderByDesc('r.dispensed_at')->orderByDesc('r.id');
            } else {
                $query->whereNull('r.dispensing_completed_at')->orderBy('r.id');
            }
            $dates->apply($query, $status === 'dispensed' ? 'r.dispensed_at' : 'r.created_at');
            $recipes = $query->paginate(15)->withQueryString();
            $items = DB::table('prescription_items as i')->join('medications as m', 'm.id', '=', 'i.medication_id')
                ->whereIn('i.prescription_id', $recipes->pluck('id'))->orderBy('i.id')
                ->select('i.id', 'i.prescription_id', 'i.description', 'i.presentation', 'i.quantity', 'i.posology', 'i.partial_reason', 'm.stock', 'm.active')
                ->selectSub(PrescriptionDispensing::deliveredQuantity(), 'delivered_quantity')->get()
                ->groupBy('prescription_id');
            $movements = DB::table('medication_movements as m')
                ->join('prescription_items as i', function ($join) {
                    $join->on('i.prescription_id', '=', 'm.prescription_id')->on('i.medication_id', '=', 'm.medication_id');
                })
                ->whereIn('m.prescription_id', $recipes->pluck('id'))->whereIn('m.type', ['salida', 'entrada'])
                ->orderByDesc('m.id')->get([
                    'm.prescription_id', 'i.description', 'm.type', 'm.quantity', 'm.stock_after', 'm.created_at', 'm.partial_reason',
                ])->groupBy('prescription_id');
            if ($request->user()->hasPermission('pharmacy.reverse')) {
                $authorizations = ActionAuthorization::where('site_id', $site->id)
                    ->where('type', ActionAuthorization::PRESCRIPTION_REVERSE)
                    ->where('requested_by', $request->user()->id)->whereIn('prescription_id', $recipes->pluck('id'))
                    ->where(fn ($query) => $query->where('status', 'pending')
                        ->orWhere(fn ($approved) => $approved->where('status', 'approved')->where('code_expires_at', '>', now())))
                    ->latest('id')->get()->unique('prescription_id')->keyBy('prescription_id');
            }
        }

        return view('pharmacy.index', compact('site', 'status', 'dates', 'recipes', 'items', 'movements', 'authorizations'));
    }

    public function dispense(Request $request, int $prescription)
    {
        $site = WorkSite::current($request);
        abort_unless($site, 404);
        $data = $request->validate([
            'delivered' => ['accepted'],
            'totals' => ['sometimes', 'required', 'array'],
            'totals.*' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'partial_reasons' => ['sometimes', 'array'],
            'partial_reasons.*' => ['nullable', 'string', 'max:500'],
        ], ['delivered.accepted' => 'Marca la casilla para confirmar la entrega.']);

        $result = DB::transaction(function () use ($request, $site, $prescription, $data) {
            $recipe = $this->prescriptions($site->id)->where('r.id', $prescription)->lockForUpdate()
                ->first(['r.attention_order_id', 'r.dispensing_completed_at']);
            abort_unless($recipe, 404);
            if ($recipe->dispensing_completed_at) {
                return null;
            }
            $items = DB::table('prescription_items as i')->where('i.prescription_id', $prescription)
                ->select('i.*')->selectSub(PrescriptionDispensing::deliveredQuantity(), 'delivered_quantity')
                ->orderBy('i.medication_id')->get();
            $totals = $data['totals'] ?? $items->pluck('quantity', 'id')->all();
            if (count($totals) !== $items->count() || array_diff($items->pluck('id')->all(), array_keys($totals))) {
                throw ValidationException::withMessages(['delivered' => 'Revisa las cantidades de la receta y vuelve a confirmarla.']);
            }
            $medications = DB::table('medications')->where('site_id', $site->id)
                ->whereIn('id', $items->pluck('medication_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $increments = [];
            $pendingItems = [];
            $differentItems = [];
            foreach ($items as $item) {
                $total = (int) $totals[$item->id];
                if ($total < $item->delivered_quantity) {
                    throw ValidationException::withMessages(['delivered' =>
                        "{$item->description}: el total no puede ser menor que las {$item->delivered_quantity} unidades ya entregadas. Actualiza la cola si hubo otra entrega."]);
                }
                if ($total < $item->quantity) {
                    $pendingItems[] = $item;
                }
                if ($total !== (int) $item->quantity) {
                    $differentItems[] = [$item, $total > $item->quantity ? 'more' : 'less'];
                }
                $quantity = $total - $item->delivered_quantity;
                if ($quantity === 0) {
                    continue;
                }
                $medication = $medications->get($item->medication_id);
                if (!$medication || !$medication->active) {
                    throw ValidationException::withMessages(['delivered' => "{$item->description} no está disponible en esta sede."]);
                }
                if ($medication->stock < $quantity) {
                    throw ValidationException::withMessages(['delivered' =>
                        "{$item->description}: stock insuficiente. Disponible: {$medication->stock}, por entregar ahora: {$quantity}."]);
                }
                $increments[$item->medication_id] = $quantity;
            }
            $reasons = [];
            $errors = [];
            foreach ($differentItems as [$item, $difference]) {
                $reason = $data['partial_reasons'][$item->id] ?? null;
                if (blank($reason)) {
                    $errors["partial_reasons.$item->id"] = $difference === 'more'
                        ? "Indica por qué se entregará más de lo recetado de {$item->description}."
                        : "Indica por qué se entregará menos de lo recetado de {$item->description}.";
                } else {
                    $reasons[$item->medication_id] = $reason;
                }
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
            foreach ($differentItems as [$item]) {
                DB::table('prescription_items')->where('id', $item->id)
                    ->update(['partial_reason' => $reasons[$item->medication_id]]);
            }
            if (!$increments) {
                return null;
            }
            $complete = !$pendingItems;
            $hasExcess = collect($differentItems)->contains(fn ($difference) => $difference[1] === 'more');

            $timestamp = now();
            $day = WorkSite::date();
            $user = $request->user()->id;
            $lowStock = [];
            foreach ($increments as $medicationId => $quantity) {
                $medication = $medications->get($medicationId);
                $balance = $medication->stock - $quantity;
                DB::table('medications')->where('id', $medication->id)->update(['stock' => $balance, 'updated_at' => $timestamp]);
                DB::table('medication_movements')->insert([
                    'medication_id' => $medication->id, 'user_id' => $user, 'prescription_id' => $prescription,
                    'type' => 'salida', 'quantity' => $quantity, 'stock_after' => $balance,
                    'occurred_on' => $day, 'reason' => sprintf('Receta RM-%06d · Orden OA-%06d', $prescription, $recipe->attention_order_id),
                    'partial_reason' => $reasons[$medicationId] ?? null,
                    'delivery_unit_cost' => $medication->unit_cost,
                    'created_at' => $timestamp,
                ]);
                if ($balance <= $medication->minimum_stock) {
                    $lowStock[] = "{$medication->description} ($balance)";
                }
            }
            DB::table('prescriptions')->where('id', $prescription)->update([
                'dispensed_at' => $timestamp, 'dispensed_by' => $user,
                'dispensing_completed_at' => $complete ? $timestamp : null,
            ]);

            return ['complete' => $complete, 'hasExcess' => $hasExcess, 'lowStock' => $lowStock];
        }, 3);

        $message = match (true) {
            ($result['hasExcess'] ?? false) => 'Entrega mayor a lo recetado confirmada. El motivo quedó registrado en el kárdex.',
            ($result['complete'] ?? null) === true => 'Entrega completa confirmada y registrada en el kárdex.',
            ($result['complete'] ?? null) === false => 'Entrega parcial confirmada. Las unidades restantes siguen pendientes.',
            default => 'No hay unidades adicionales para confirmar.',
        };

        return back()->with('status', $message)->with('prescription_stock_alert', $result['lowStock'] ?? []);
    }

    private function prescriptions(int $site)
    {
        return DB::table('prescriptions as r')->join('attention_orders as o', 'o.id', '=', 'r.attention_order_id')
            ->where('o.site_id', $site)->whereNull('o.deleted_at');
    }
}
