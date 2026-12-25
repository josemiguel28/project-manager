<?php

namespace App\Modules\Payroll\Enums;

enum ExpenseCategory: string
{
    case Materials = 'Materiales';
    case Fuel = 'Gasolina';
    case Food = 'Comida';
    case Tools = 'Herramientas';
    case Transport = 'Transporte';
    case Other = 'Otro';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
