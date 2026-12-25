<?php

namespace App\Modules\Projects\Enums;

enum ProjectPaymentMethod: string
{
    case Cash = 'cash';
    case Transfer = 'transfer';
    case Check = 'check';
    case Zelle = 'zelle';
    case Card = 'card';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Efectivo',
            self::Transfer => 'Transferencia',
            self::Check => 'Cheque',
            self::Zelle => 'Zelle',
            self::Card => 'Tarjeta',
            self::Other => 'Otro',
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
