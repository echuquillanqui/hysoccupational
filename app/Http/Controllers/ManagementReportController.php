<?php

namespace App\Http\Controllers;

use App\Models\ManagementReport;
use App\Support\ManagementPivot;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ManagementReportController extends Controller
{
    public function index(Request $request, ManagementPivot $pivot)
    {
        return view('management-reports.index', [
            'reports' => ManagementReport::where('user_id', $request->user()->id)->latest()->get(),
            'catalog' => $pivot->catalog(), 'charts' => ManagementPivot::CHARTS,
            'preset' => ['source' => 'diagnoses', 'dimension' => 'diagnosis', 'metric' => 'records', 'chart_type' => 'bar',
                'date_from' => now('America/Lima')->startOfYear()->toDateString(), 'date_to' => today('America/Lima')->toDateString(),
                'care_type' => '', 'limit' => 10],
        ]);
    }

    public function preview(Request $request, ManagementPivot $pivot)
    {
        return response()->json($pivot->run($request->all(), $request->user()))->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, ManagementPivot $pivot)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $definition = $pivot->validate($request->all());
        ManagementReport::create(['user_id' => $request->user()->id, 'name' => trim($data['name']), 'definition' => $definition]);

        return back()->with('status', 'Reporte guardado en tu biblioteca.');
    }

    public function destroy(Request $request, ManagementReport $report)
    {
        abort_unless((int) $report->user_id === (int) $request->user()->id, 403);
        $report->delete();

        return back()->with('status', 'Reporte eliminado.');
    }

    public function publish(Request $request, ManagementReport $report)
    {
        abort_unless((int) $report->user_id === (int) $request->user()->id, 403);
        $report->update(['published_at' => $report->published_at ? null : now()]);

        return back()->with('status', $report->published_at ? 'Reporte publicado en el Panel Gerencial.' : 'Reporte retirado del Panel Gerencial.');
    }

    public function pdf(Request $request, ManagementReport $report, ManagementPivot $pivot)
    {
        abort_unless($report->published_at || (int) $report->user_id === (int) $request->user()->id, 403);
        $result = $pivot->run($report->definition, $request->user());

        return Pdf::loadView('reports.management-report', compact('report', 'result'))
            ->setPaper('a4', 'landscape')->download('reporte-gerencial-'.$report->id.'.pdf');
    }

    public function export(Request $request, ManagementReport $report, ManagementPivot $pivot)
    {
        abort_unless((int) $report->user_id === (int) $request->user()->id, 403);
        $result = $pivot->run($report->definition, $request->user());

        return response()->streamDownload(function () use ($report, $result) {
            $book = new Spreadsheet;
            try {
                $sheet = $book->getActiveSheet();
                $sheet->setTitle('Reporte');
                $sheet->fromArray([[$report->name, $result['metric_label']], ...$result['rows']->map(fn ($row) => [$row['label'], $row['value']])->all()]);
                $sheet->getStyle('A1:B1')->getFont()->setBold(true);
                $sheet->getColumnDimension('A')->setWidth(55);
                $sheet->getColumnDimension('B')->setWidth(22);
                $sheet->freezePane('A2');
                (new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, 'reporte-gerencial-'.$report->id.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
