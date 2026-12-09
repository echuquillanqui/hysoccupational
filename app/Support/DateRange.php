<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Expression;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DateRange
{
    public const PERIODS = [
        'all' => 'Todas las fechas', 'date' => 'Fecha exacta', 'week' => 'Esta semana',
        'fortnight' => 'Esta quincena', 'month' => 'Este mes', 'calendar_month' => 'Mes específico',
        'custom' => 'Rango personalizado',
    ];

    private function __construct(
        public readonly string $period,
        public readonly ?CarbonImmutable $from,
        public readonly ?CarbonImmutable $to,
    ) {}

    public static function fromRequest(Request $request, string $defaultPeriod = 'all'): self
    {
        if (!array_key_exists($defaultPeriod, self::PERIODS)) {
            throw new \InvalidArgumentException('Periodo predeterminado no válido.');
        }

        $today = CarbonImmutable::today('America/Lima');
        $query = $request->query();
        if (!isset($query['period'])) {
            $query['period'] = $defaultPeriod;
            if ($defaultPeriod === 'date') {
                $query['date'] = $today->toDateString();
            }
        }

        $data = validator($query, [
            'period' => ['nullable', Rule::in(array_keys(self::PERIODS))],
            'date' => ['exclude_unless:period,date', 'required', 'date_format:Y-m-d'],
            'month' => ['exclude_unless:period,calendar_month', 'required', 'date_format:Y-m'],
            'from' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d'],
            'to' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], ['to.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.'],
            ['date' => 'fecha', 'from' => 'fecha inicial', 'to' => 'fecha final'])->validate();
        $period = $data['period'];
        [$from, $to] = match ($period) {
            'date' => [$day = CarbonImmutable::parse($data['date'], 'America/Lima'), $day],
            'week' => [$today->startOfWeek(), $today->endOfWeek()],
            'fortnight' => $today->day <= 15 ? [$today->startOfMonth(), $today->setDay(15)] : [$today->setDay(16), $today->endOfMonth()],
            'month' => [$today->startOfMonth(), $today->endOfMonth()],
            'calendar_month' => [
                $month = CarbonImmutable::createFromFormat('!Y-m', $data['month'], 'America/Lima')->startOfMonth(),
                $month->endOfMonth(),
            ],
            'custom' => [CarbonImmutable::parse($data['from'], 'America/Lima'), CarbonImmutable::parse($data['to'], 'America/Lima')],
            default => [null, null],
        };

        return new self($period, $from, $to);
    }

    public function apply($query, string|Expression $column, bool $dateOnly = false)
    {
        if (!$this->from) {
            return $query;
        }
        if ($dateOnly) {
            return $query->whereBetween($column, [$this->from->toDateString(), $this->to->toDateString()]);
        }

        return $query->where($column, '>=', $this->from->startOfDay()->setTimezone(config('app.timezone')))
            ->where($column, '<', $this->to->addDay()->startOfDay()->setTimezone(config('app.timezone')));
    }

    public function parameters(): array
    {
        return match ($this->period) {
            'all' => [],
            'date' => ['period' => 'date', 'date' => $this->from->toDateString()],
            'calendar_month' => ['period' => 'calendar_month', 'month' => $this->from->format('Y-m')],
            'custom' => ['period' => 'custom', 'from' => $this->from->toDateString(), 'to' => $this->to->toDateString()],
            default => ['period' => $this->period],
        };
    }
}
