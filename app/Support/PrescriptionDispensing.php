<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PrescriptionDispensing
{
    public static function deliveredQuantity(): Builder
    {
        return DB::table('medication_movements')
            ->whereColumn('prescription_id', 'i.prescription_id')
            ->whereColumn('medication_id', 'i.medication_id')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'salida' THEN quantity WHEN type = 'entrada' THEN -quantity ELSE 0 END), 0)");
    }
}
