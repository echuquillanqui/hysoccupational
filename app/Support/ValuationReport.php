<?php

namespace App\Support;

use App\Models\Site;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ValuationReport
{
    public function download(string $format, Site $site, string $tab, string $status, DateRange $dates, string $search,
        object $summary, LazyCollection $records, ?Collection $medicationTotals, ?Collection $contractorTotals,
        string $contractorFilter = '')
    {
        $medications = $tab === 'medicamentos';
        $title = 'Valorización de '.$tab;
        $scope = [
            $medications
                ? ['Empresa y sede', $site->company->legal_name.' · '.$site->name]
                : ['Sede', $site->name],
            ['Período', $dates->from ? $dates->from->format('d/m/Y').' – '.$dates->to->format('d/m/Y') : 'Todas las fechas'],
        ];
        if (!$medications) {
            $scope[] = ['Estado', ucfirst($status)];
        }
        if ($search !== '') {
            $scope[] = ['Búsqueda', $search];
        }
        $attentionTotals = $medications ? [] : [
            ['Atenciones finalizadas', (int) $summary->finished],
            ['Atenciones pendientes', (int) $summary->pending],
            ['Total de atenciones', (int) $summary->record_count],
        ];
        $medicationSummary = $medicationTotals?->map(fn ($item) => [
            $item->description.' · '.$item->presentation,
            $item->initial_cost === null ? null : (float) $item->initial_cost,
            (int) $item->units,
            $item->total === null ? null : (float) $item->total,
        ])->push(['TOTAL GENERAL', null, (int) $summary->units, (float) $summary->total]);
        $medicationSummaryHeaders = ['Medicamento', 'Costo inicial (S/)', 'Cantidad total entregada', 'Precio total (S/)'];
        $medicationSummaryNote = 'La cantidad descuenta devoluciones. El costo inicial es el primer costo registrado del período. El precio total usa el costo de cada movimiento.';
        if ($summary->missing) {
            $medicationSummaryNote .= ' Movimientos sin costo: '.(int) $summary->missing.'.';
        }
        $contractorSummary = $contractorTotals?->map(fn ($item) => [
            $item->affiliation === 'kolpa' ? 'KOLPA' : ($item->contractor ?? 'Contrata sin identificar'),
            (int) $item->units, $item->total === null ? null : (float) $item->total, (int) $item->missing,
        ])->push(['TOTAL GENERAL', (int) $summary->units, (float) $summary->total, (int) $summary->missing]);
        $headers = $medications
            ? ['Fecha', 'Receta', 'Vínculo', 'Contrata', 'Código', 'Medicamento', 'Presentación', 'Movimiento', 'Unidades', 'Costo unitario (S/)', 'Importe neto (S/)']
            : ['Orden', 'Nombres', 'Apellidos', 'DNI / documento', 'Vínculo laboral', 'Subcontrata', 'Área', 'Cargo', 'Fecha', 'Estado'];
        $moneyColumns = $medications ? [9, 10] : [];
        $rows = $records->map(fn ($row) => $medications ? [
            $this->date($row->created_at), sprintf('RM-%06d', $row->prescription_id),
            $row->affiliation === 'kolpa' ? 'KOLPA' : 'CONTRATA', $row->contractor,
            $row->code, $row->description, $row->presentation, $row->type === 'entrada' ? 'Devolución' : 'Entrega', (int) $row->quantity,
            $row->delivery_unit_cost === null ? null : (float) $row->delivery_unit_cost,
            $row->delivery_value === null ? null : (float) $row->delivery_value,
        ] : [
            sprintf('OA-%06d', $row->id), $row->first_names, $row->last_names, $row->document_number,
            match ($row->affiliation) {
                'kolpa' => 'KOLPA',
                'contractor' => 'CONTRATA',
                default => null,
            },
            $row->affiliation === 'contractor' ? $row->contractor : null, $row->work_area, $row->job_position,
            $this->date($row->completed_at ?? $row->created_at), $row->completed_at ? 'Finalizada' : 'Pendiente',
        ]);
        if ($medications && $contractorFilter === '') {
            $rows = $rows->collect();
        }
        $filename = 'valorizacion-'.$tab.'.'.$format;
        if ($format === 'pdf') {
            return Pdf::loadView('valuation.report', compact('title', 'scope', 'attentionTotals', 'headers', 'rows', 'moneyColumns',
                'medicationSummary', 'medicationSummaryHeaders', 'medicationSummaryNote', 'contractorSummary'))
                ->setPaper('a4', 'landscape')->download($filename)
                ->header('Cache-Control', 'private, no-store');
        }

        return response()->streamDownload(function () use ($headers, $rows, $scope, $attentionTotals, $moneyColumns,
            $medicationSummary, $medicationSummaryHeaders, $medicationSummaryNote, $contractorSummary, $medications, $contractorFilter) {
            $book = new Spreadsheet;
            try {
                $book->getProperties()->setDescription(implode(' | ', array_map(fn ($entry) => implode(': ', $entry), $scope)));
                if ($medications && $contractorFilter === '') {
                    $groups = $rows->groupBy(fn ($row) => $row[2] === 'KOLPA' ? 'KOLPA' : ($row[3] ?: 'SIN CONTRATA'));
                    $usedTitles = [];
                    $firstSheet = true;
                    foreach ($groups as $companyRows) {
                        $sheet = $firstSheet ? $book->getActiveSheet() : $book->createSheet();
                        $firstSheet = false;
                        $title = $this->sheetTitle((string) $companyRows->first()[2] === 'KOLPA' ? 'KOLPA' : (string) $companyRows->first()[3], $usedTitles);
                        $this->writeSheet($sheet->setTitle($title), $headers, $companyRows);
                    }
                    if ($groups->isEmpty()) {
                        $book->getActiveSheet()->setTitle('SIN MOVIMIENTOS');
                    }
                    $global = $book->createSheet()->setTitle('GLOBAL');
                    $lastRow = $this->writeSheet($global,
                        ['Contrata', 'Unidades netas', 'Importe sin IGV (S/)', 'Movimientos sin costo'], $contractorSummary);
                    $global->getColumnDimension('A')->setWidth(42);
                    $global->getColumnDimension('B')->setWidth(20);
                    $global->getColumnDimension('C')->setWidth(24);
                    $global->getColumnDimension('D')->setWidth(24);
                    $global->getStyle('C2:C'.$lastRow)->getNumberFormat()->setFormatCode('#,##0.00');
                    $global->getStyle('A'.$lastRow.':D'.$lastRow)->getFont()->setBold(true);
                    $book->setActiveSheetIndex(0);
                    (new Xlsx($book))->save('php://output');
                    return;
                }
                $detail = $book->getActiveSheet()->setTitle('Detalle');
                $lastRow = $this->writeSheet($detail, $headers, $rows);
                foreach ($moneyColumns as $column) {
                    if ($lastRow > 1) {
                        $letter = Coordinate::stringFromColumnIndex($column + 1);
                        $detail->getStyle($letter.'2:'.$letter.$lastRow)->getNumberFormat()->setFormatCode('#,##0.00');
                    }
                }
                $totalsSheet = $book->createSheet()->setTitle('Totales');
                if ($medicationSummary !== null) {
                    $lastRow = $this->writeSheet($totalsSheet, $medicationSummaryHeaders, $medicationSummary);
                    $totalsSheet->getColumnDimension('A')->setWidth(48);
                    $totalsSheet->getColumnDimension('C')->setWidth(28);
                    $totalsSheet->getStyle('B2:B'.$lastRow)->getNumberFormat()->setFormatCode('#,##0.00');
                    $totalsSheet->getStyle('D2:D'.$lastRow)->getNumberFormat()->setFormatCode('#,##0.00');
                    $totalsSheet->getStyle('A'.$lastRow.':D'.$lastRow)->getFont()->setBold(true);
                    $totalsSheet->getComment('B1')->getText()->createTextRun($medicationSummaryNote);
                    $contractorsSheet = $book->createSheet()->setTitle('Por contrata');
                    $contractorLastRow = $this->writeSheet($contractorsSheet,
                        ['Contrata', 'Unidades netas', 'Importe sin IGV (S/)', 'Movimientos sin costo'], $contractorSummary);
                    $contractorsSheet->getColumnDimension('A')->setWidth(42);
                    $contractorsSheet->getColumnDimension('B')->setWidth(20);
                    $contractorsSheet->getColumnDimension('C')->setWidth(24);
                    $contractorsSheet->getColumnDimension('D')->setWidth(24);
                    $contractorsSheet->getStyle('C2:C'.$contractorLastRow)->getNumberFormat()->setFormatCode('#,##0.00');
                    $contractorsSheet->getStyle('A'.$contractorLastRow.':D'.$contractorLastRow)->getFont()->setBold(true);
                } else {
                    $lastRow = $this->writeSheet($totalsSheet, ['Concepto', 'Valor'], [...$scope, ...$attentionTotals]);
                    $totalsSheet->getColumnDimension('A')->setWidth(31);
                    $totalsSheet->getColumnDimension('B')->setWidth(58);
                    $totalsSheet->getStyle('A'.$lastRow.':B'.$lastRow)->getFont()->setBold(true);
                }
                (new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function writeSheet(Worksheet $sheet, array $headers, iterable $rows): int
    {
        $sheet->fromArray($headers);
        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle('A1:'.$lastColumn.'1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        foreach ($headers as $column => $header) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column + 1))->setWidth(24);
        }
        $rowNumber = 1;
        foreach ($rows as $row) {
            $rowNumber++;
            foreach ($row as $column => $value) {
                $coordinate = Coordinate::stringFromColumnIndex($column + 1).$rowNumber;
                $type = is_int($value) || is_float($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING;
                $sheet->setCellValueExplicit($coordinate, $value ?? '', $type);
            }
        }

        return $rowNumber;
    }

    private function date(string $value): string
    {
        return Carbon::parse($value)->setTimezone('America/Lima')->format('d/m/Y H:i');
    }

    private function sheetTitle(string $name, array &$used): string
    {
        $base = mb_substr(trim(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $name)) ?: 'SIN CONTRATA', 0, 31);
        $title = $base;
        $suffix = 2;
        while (in_array(mb_strtolower($title), $used, true)) {
            $tail = ' '.$suffix++;
            $title = mb_substr($base, 0, 31 - mb_strlen($tail)).$tail;
        }
        $used[] = mb_strtolower($title);
        return $title;
    }
}
