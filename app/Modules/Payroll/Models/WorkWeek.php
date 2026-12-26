<?php

namespace App\Modules\Payroll\Models;

use Carbon\CarbonImmutable;
use Database\Factories\WorkWeekFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'start_date',
    'end_date',
    'notes',
    'is_closed',
    'closed_at',
])]
class WorkWeek extends Model
{
    /** @use HasFactory<WorkWeekFactory> */
    use HasFactory;

    private const MONTHS_ES = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_closed' => 'boolean',
            'closed_at' => 'date',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(WorkerWeekEntry::class);
    }

    /**
     * @return list<CarbonImmutable>
     */
    public function days(): array
    {
        $days = [];
        $current = CarbonImmutable::parse($this->start_date)->startOfDay();
        $end = CarbonImmutable::parse($this->end_date)->startOfDay();

        while ($current->lte($end)) {
            $days[] = $current;
            $current = $current->addDay();
        }

        return $days;
    }

    public function monthLabel(): string
    {
        return self::MONTHS_ES[$this->start_date->month].' '.$this->start_date->year;
    }

    public function formattedRange(bool $includeYear = true): string
    {
        $start = $this->start_date;
        $end = $this->end_date;
        $startMonth = self::MONTHS_ES[$start->month];
        $endMonth = self::MONTHS_ES[$end->month];

        if ($start->year !== $end->year) {
            return "{$start->day} de {$startMonth} {$start->year} - {$end->day} de {$endMonth} {$end->year}";
        }

        $yearSuffix = $includeYear ? " {$start->year}" : '';

        if ($start->month === $end->month) {
            return "{$start->day} - {$end->day} de {$startMonth}{$yearSuffix}";
        }

        return "{$start->day} de {$startMonth} - {$end->day} de {$endMonth}{$yearSuffix}";
    }

    protected static function newFactory(): WorkWeekFactory
    {
        return WorkWeekFactory::new();
    }
}
