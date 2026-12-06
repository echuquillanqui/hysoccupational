<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\WorkSite;
use App\Support\DateRange;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('dashboard.view')) {
            return view('home-access');
        }

        return view('home', $this->report($request));
    }

    public function export(Request $request, string $format)
    {
        $report = $this->report($request);

        if ($format === 'pdf') {
            return Pdf::loadView('reports.accounts', $report)->download('cuentas-registradas.pdf');
        }

        return response()->streamDownload(function () use ($report) {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Cuentas registradas');
            $rows = [['Mes', 'Cuentas registradas']];
            foreach ($report['rows'] as $row) {
                $rows[] = [$row['month'], $row['count']];
            }
            $rows[] = ['Total del período', $report['periodTotal']];
            $sheet->fromArray($rows);
            $sheet->getStyle('A1:B1')->getFont()->setBold(true);
            $sheet->getColumnDimension('A')->setWidth(23);
            $sheet->getColumnDimension('B')->setWidth(23);
            $sheet->freezePane('A2');
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'cuentas-registradas.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function report(Request $request): array
    {
        $validated = $request->validate(['months' => 'nullable|integer|in:3,6,12']);
        $months = (int) ($validated['months'] ?? 6);
        $dates = DateRange::fromRequest($request);
        $lastMonth = ($dates->to ?? now('America/Lima')->toImmutable())->startOfMonth();
        $firstMonth = $dates->from?->startOfMonth() ?? $lastMonth->subMonths($months - 1);
        if ($lastMonth->greaterThanOrEqualTo($firstMonth->addMonths(120))) {
            throw ValidationException::withMessages(['from' => 'Selecciona un rango de hasta 120 meses para el gráfico.']);
        }
        $rows = [];
        $site = WorkSite::current($request);
        $accounts = User::query();
        if ($site) {
            $accounts->whereHas('sites', fn ($sites) => $sites->where('sites.id', $site->id));
        } elseif (!$request->user()->is_system_admin) {
            $accounts->whereRaw('1 = 0');
        }

        $dates->apply($accounts, 'created_at');

        for ($month = $firstMonth; $month->lessThanOrEqualTo($lastMonth); $month = $month->addMonth()) {
            $rows[] = [
                'month' => $month->format('Y-m'),
                'count' => (clone $accounts)
                    ->where('created_at', '>=', $month->setTimezone(config('app.timezone')))
                    ->where('created_at', '<', $month->addMonth()->setTimezone(config('app.timezone')))
                    ->count(),
            ];
        }

        return [
            'months' => $months,
            'rows' => $rows,
            'periodTotal' => array_sum(array_column($rows, 'count')),
            'totalAccounts' => $accounts->count(),
            'workSite' => $site,
            'dates' => $dates,
        ];
    }
}
