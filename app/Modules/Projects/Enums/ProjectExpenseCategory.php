<?php

namespace App\Modules\Projects\Enums;

enum ProjectExpenseCategory: string
{
    case Materials = 'Materiales';
    case Labor = 'Mano de obra';
    case Fuel = 'Gasolina';
    case Tools = 'Herramientas';
    case Subcontract = 'Subcontrato';
    case Permits = 'Permisos';
    case Other = 'Otro';

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Materials => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Labor => 'bg-sky-50 text-sky-700 border-sky-200',
            self::Fuel => 'bg-orange-50 text-orange-700 border-orange-200',
            self::Tools => 'bg-violet-50 text-violet-700 border-violet-200',
            self::Subcontract => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::Permits => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::Other => 'bg-slate-100 text-slate-600 border-slate-200',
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
