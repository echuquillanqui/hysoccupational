<?php

namespace App\Http\Controllers;

use App\Support\DateRange;
use App\Support\ValuationReport;
use App\Support\WorkSite;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ValuationController extends Controller
{
    private const NET_UNITS = "CASE WHEN m.type = 'entrada' THEN -m.quantity ELSE m.quantity END";

    public function index(Request $request)
    {
        $data = $request->validate([
            'tab' => ['nullable', 'in:medicamentos,atenciones'],
            'status' => ['nullable', 'in:finalizadas,pendientes,todas'],
            'q' => ['nullable', 'string', 'max:100'],
            'format' => ['nullable', 'in:xlsx,pdf'],
            'contractor' => ['nullable', 'string', 'max:30'],
        ]);
        $user = $request->user();
        $canValueStock = $user->hasPermission('logistics.valuation');
        $canViewAttentions = $user->hasPermission('valuation.attentions.view');
        $tab = $data['tab'] ?? ($canValueStock ? 'medicamentos' : 'atenciones');
        abort_unless($tab === 'medicamentos' ? $canValueStock : $canViewAttentions, 403);

        $site = WorkSite::current($request);
        $format = $data['format'] ?? null;
        abort_if($format && !$site, 404);
        $dates = DateRange::fromRequest($request);
        $status = $data['status'] ?? 'finalizadas';
        $search = $data['q'] ?? '';
        $contractor = $data['contractor'] ?? '';
        if ($contractor !== '' && $contractor !== 'kolpa') {
            abort_unless(ctype_digit($contractor), 422);
            abort_unless(DB::table('contractors')->where('id', $contractor)->where('company_id', $site?->company_id)->exists(), 422);
        }
        $contractorOptions = $site ? DB::table('contractors')->where('company_id', $site->company_id)->orderBy('name')->pluck('name', 'id') : collect();
        $summary = null;
        $query = null;
        $medicationTotals = null;
        $contractorTotals = null;
        $firstAidRows = collect();
        if ($site && $tab === 'medicamentos') {
            $query = $this->deliveryMovements($site->id)
                ->join('prescription_items as i', fn ($join) => $join
                    ->on('i.prescription_id', '=', 'r.id')->on('i.medication_id', '=', 'm.medication_id'));
            if ($contractor === 'kolpa') {
                $query->where('delivered_order.affiliation', 'kolpa');
            } elseif ($contractor !== '') {
                $query->where('delivered_order.contractor_id', (int) $contractor);
            }
            if ($search !== '') {
                $query->where(fn ($match) => $match->where('i.description', 'like', '%'.$search.'%')
                    ->orWhere('i.code', 'like', '%'.$search.'%'));
            }
            $dates->apply($query, 'm.occurred_on', dateOnly: true);
            $summary = (clone $query)->selectRaw('COUNT(*) AS record_count, SUM('.self::NET_UNITS.') AS units,
                SUM(CASE WHEN m.type = \'salida\' THEN m.quantity ELSE 0 END) AS delivered,
                SUM(CASE WHEN m.type = \'entrada\' THEN m.quantity ELSE 0 END) AS returned,
                SUM(('.self::NET_UNITS.') * m.delivery_unit_cost) AS total,
                COUNT(CASE WHEN m.delivery_unit_cost IS NULL THEN 1 END) AS missing')->first();
            $contractorTotals = (clone $query)->leftJoin('contractors as contractor_summary', 'contractor_summary.id', '=', 'delivered_order.contractor_id')
                ->groupBy('delivered_order.affiliation', 'delivered_order.contractor_id', 'contractor_summary.name')
                ->selectRaw("delivered_order.affiliation, contractor_summary.name AS contractor,
                    SUM(".self::NET_UNITS.") AS units, SUM((".self::NET_UNITS.") * m.delivery_unit_cost) AS total,
                    COUNT(CASE WHEN m.delivery_unit_cost IS NULL THEN 1 END) AS missing")
                ->orderByDesc('total')->get();
            $firstAidQuery = DB::table('medication_movements as fm')->join('medications as fi', 'fi.id', '=', 'fm.medication_id')
                ->join('contractors as fc', 'fc.id', '=', 'fm.contractor_id')
                ->where('fi.site_id', $site->id)->where('fi.inventory_type', 'first_aid')->where('fm.type', 'salida');
            if ($contractor === 'kolpa') $firstAidQuery->whereRaw('1 = 0');
            elseif ($contractor !== '') $firstAidQuery->where('fm.contractor_id', (int) $contractor);
            if ($search !== '') $firstAidQuery->where(fn ($match) => $match->where('fi.description', 'like', '%'.$search.'%')->orWhere('fi.code', 'like', '%'.$search.'%'));
            $dates->apply($firstAidQuery, 'fm.occurred_on', dateOnly: true);
            $firstAidRows = (clone $firstAidQuery)->select('fm.*', 'fi.code', 'fi.description', 'fi.presentation', 'fc.name as contractor')->get();
            $firstAidSummary = (clone $firstAidQuery)->selectRaw('SUM(fm.quantity) AS units, SUM(fm.quantity * fm.delivery_unit_cost) AS total,
                COUNT(CASE WHEN fm.delivery_unit_cost IS NULL THEN 1 END) AS missing')->first();
            $summary->units = (int) $summary->units + (int) ($firstAidSummary->units ?? 0);
            $summary->total = (float) $summary->total + (float) ($firstAidSummary->total ?? 0);
            $summary->missing = (int) $summary->missing + (int) ($firstAidSummary->missing ?? 0);
            $firstAidByContractor = $firstAidRows->groupBy('contractor')->map(fn ($items, $name) => (object) [
                'affiliation' => 'contractor', 'contractor' => $name, 'units' => $items->sum('quantity'),
                'total' => $items->sum(fn ($item) => $item->delivery_unit_cost === null ? 0 : $item->quantity * $item->delivery_unit_cost),
                'missing' => $items->whereNull('delivery_unit_cost')->count(),
            ]);
            $contractorTotals = $contractorTotals->concat($firstAidByContractor)->groupBy(fn ($item) => $item->affiliation === 'kolpa' ? 'KOLPA' : $item->contractor)
                ->map(fn ($items) => (object) ['affiliation' => $items->first()->affiliation, 'contractor' => $items->first()->contractor,
                    'units' => $items->sum('units'), 'total' => $items->sum('total'), 'missing' => $items->sum('missing')])
                ->sortByDesc('total')->values();
            if ($format) {
                $grouped = (clone $query)->groupBy('m.medication_id')
                    ->selectRaw('MAX(i.description) AS description, MAX(i.presentation) AS presentation,
                        MIN(CASE WHEN m.delivery_unit_cost IS NOT NULL THEN m.id END) AS first_priced_movement_id,
                        SUM('.self::NET_UNITS.') AS units, SUM(('.self::NET_UNITS.') * m.delivery_unit_cost) AS total');
                $medicationTotals = DB::query()->fromSub($grouped, 'g')
                    ->leftJoin('medication_movements as first_price', 'first_price.id', '=', 'g.first_priced_movement_id')
                    ->orderBy('g.description')->orderBy('g.presentation')->orderBy('g.first_priced_movement_id')
                    ->get(['g.description', 'g.presentation', 'first_price.delivery_unit_cost as initial_cost', 'g.units', 'g.total']);
            }
            $query->select('m.id', 'm.prescription_id', 'm.created_at', 'm.type', 'm.quantity', 'm.delivery_unit_cost',
                'i.code', 'i.description', 'i.presentation', 'delivered_order.affiliation')
                ->leftJoin('contractors as delivery_contractor', 'delivery_contractor.id', '=', 'delivered_order.contractor_id')
                ->addSelect('delivery_contractor.name as contractor')
                ->selectRaw('('.self::NET_UNITS.') * m.delivery_unit_cost AS delivery_value')
                ->orderByDesc('m.created_at')->orderByDesc('m.id');
        } elseif ($site) {
            $deliveries = $this->deliveryMovements($site->id)->select('r.attention_order_id')
                ->selectRaw('SUM('.self::NET_UNITS.') AS delivered_units, SUM(('.self::NET_UNITS.') * m.delivery_unit_cost) AS amount,
                    COUNT(CASE WHEN m.delivery_unit_cost IS NULL THEN 1 END) AS missing')
                ->groupBy('r.attention_order_id');
            $query = DB::table('attention_orders as o')->join('patients as p', 'p.id', '=', 'o.patient_id')
                ->leftJoinSub($deliveries, 'v', 'v.attention_order_id', '=', 'o.id')
                ->where('o.site_id', $site->id)->whereNull('o.deleted_at');
            if ($status === 'finalizadas') {
                $query->whereNotNull('o.completed_at');
            } elseif ($status === 'pendientes') {
                $query->whereNull('o.completed_at');
            }
            foreach (preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $term) {
                $pattern = '%'.$term.'%';
                $query->where(fn ($match) => $match->where('p.first_names', 'like', $pattern)
                    ->orWhere('p.last_names', 'like', $pattern)->orWhere('p.document_number', 'like', $pattern));
            }
            $attentionDate = DB::raw('COALESCE(o.completed_at, o.created_at)');
            $dates->apply($query, $attentionDate);
            $summary = (clone $query)->selectRaw(
                'COUNT(*) AS record_count, SUM(v.delivered_units) AS units, SUM(v.amount) AS total, SUM(v.missing) AS missing,
                COUNT(CASE WHEN o.completed_at IS NOT NULL THEN 1 END) AS finished,
                COUNT(CASE WHEN o.completed_at IS NULL THEN 1 END) AS pending'
            )->first();
            $query->select('o.id', 'o.created_at', 'o.completed_at', 'p.first_names', 'p.last_names', 'p.document_number',
                'v.amount', 'v.delivered_units', 'v.missing')
                ->orderByDesc($attentionDate)->orderByDesc('o.id');
            if ($format) {
                $query->leftJoin('contractors as c', 'c.id', '=', 'o.contractor_id')
                    ->leftJoin('work_areas as a', 'a.id', '=', 'o.work_area_id')
                    ->leftJoin('job_positions as j', 'j.id', '=', 'o.job_position_id')
                    ->addSelect('o.affiliation', 'c.name as contractor', 'a.name as work_area', 'j.name as job_position');
            }
        }

        if ($format) {
            return (new ValuationReport)->download($format, $site, $tab, $status, $dates, $search, $summary, $query->cursor(),
                $medicationTotals, $contractorTotals, $contractor, $firstAidRows);
        }
        $rows = $query?->paginate(20)->withQueryString();

        return view('valuation.index', compact('site', 'tab', 'dates', 'status', 'search', 'rows', 'summary', 'canValueStock',
            'canViewAttentions', 'contractor', 'contractorOptions', 'contractorTotals'));
    }

    private function deliveryMovements(int $site): Builder
    {
        return DB::table('medication_movements as m')
            ->join('prescriptions as r', 'r.id', '=', 'm.prescription_id')
            ->join('attention_orders as delivered_order', 'delivered_order.id', '=', 'r.attention_order_id')
            ->where('delivered_order.site_id', $site)->whereNull('delivered_order.deleted_at')
            ->whereIn('m.type', ['salida', 'entrada']);
    }
}
