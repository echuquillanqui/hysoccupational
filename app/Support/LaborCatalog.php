<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LaborCatalog
{
    public const CONTRACTORS = 'contractors';

    public const JOBS = 'job_positions';

    public const AREAS = 'work_areas';

    public static function names(int $company): array
    {
        return [
            'contractorNames' => DB::table(self::CONTRACTORS)->where('company_id', $company)->orderBy('name')->pluck('name'),
            'jobNames' => DB::table(self::JOBS)->where('company_id', $company)->orderBy('name')->pluck('name'),
            'areaNames' => DB::table(self::AREAS)->where('company_id', $company)->orderBy('name')->pluck('name'),
        ];
    }

    public static function remember(string $table, int $company, ?string $name): ?object
    {
        $name = Str::squish($name ?? '');
        if ($name === '') {
            return null;
        }
        $key = Str::lower($name);
        DB::table($table)->upsert([
            'company_id' => $company, 'name' => $name, 'normalized_name' => $key,
            'created_at' => now(), 'updated_at' => now(),
        ], ['company_id', 'normalized_name'], ['updated_at']);

        return DB::table($table)->where('company_id', $company)->where('normalized_name', $key)->first();
    }
}
