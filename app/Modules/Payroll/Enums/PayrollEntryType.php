<?php

namespace App\Modules\Payroll\Enums;

enum PayrollEntryType: string
{
    case Work = 'work';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Work => 'Jornada / Trabajo',
            self::Expense => 'Gasto / Reembolso',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Work => 'bg-sky-50 text-sky-700 border-sky-200',
            self::Expense => 'bg-amber-50 text-amber-800 border-amber-200',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
