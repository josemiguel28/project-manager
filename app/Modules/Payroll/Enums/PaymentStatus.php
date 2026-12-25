<?php

namespace App\Modules\Payroll\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Partial = 'partial';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Paid => 'Pagado',
            self::Partial => 'Parcial',
            self::Refund => 'Devolución',
        };
    }

    public function indicatorClasses(): string
    {
        return match ($this) {
            self::Paid => 'bg-emerald-400',
            self::Partial => 'bg-amber-400',
            self::Refund => 'bg-rose-400',
            self::Pending => 'bg-transparent',
        };
    }

    public function rowClasses(): string
    {
        return match ($this) {
            self::Paid => 'bg-emerald-50',
            self::Partial => 'bg-amber-50',
            self::Refund => 'bg-rose-50',
            self::Pending => 'bg-white',
        };
    }

    public function selectClasses(): string
    {
        return match ($this) {
            self::Paid => 'border-emerald-200 bg-emerald-100 text-emerald-700 focus:border-emerald-400',
            self::Partial => 'border-amber-200 bg-amber-100 text-amber-700 focus:border-amber-400',
            self::Refund => 'border-rose-200 bg-rose-100 text-rose-700 focus:border-rose-400',
            self::Pending => 'border-slate-200 bg-slate-100 text-slate-600 focus:border-slate-400',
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
