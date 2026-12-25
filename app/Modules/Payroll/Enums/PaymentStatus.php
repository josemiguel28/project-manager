<?php

namespace App\Modules\Payroll\Enums;

enum PaymentStatus: string
{
    case Empty = 'empty';
    case Pending = 'pending';
    case Partial = 'partial';
    case Paid = 'paid';
    case Advance = 'advance';

    // Legacy value kept only so historical DB rows cast cleanly before recalculation
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Empty => 'Sin monto',
            self::Pending => 'Pendiente',
            self::Partial => 'Parcial',
            self::Paid => 'Pagado',
            self::Advance => 'Adelanto a favor',
            self::Refund => 'Por revisar',
        };
    }

    public function indicatorClasses(): string
    {
        return match ($this) {
            self::Paid => 'bg-emerald-400',
            self::Partial => 'bg-amber-400',
            self::Pending => 'bg-rose-400',
            self::Advance => 'bg-sky-400',
            self::Empty, self::Refund => 'bg-slate-300',
        };
    }

    public function rowClasses(): string
    {
        return match ($this) {
            self::Paid => 'bg-emerald-50/60',
            self::Partial => 'bg-amber-50/60',
            self::Pending => 'bg-rose-50/50',
            self::Advance => 'bg-sky-50/60',
            self::Empty, self::Refund => 'bg-white',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Paid => 'bg-emerald-100 text-emerald-700',
            self::Partial => 'bg-amber-100 text-amber-800',
            self::Pending => 'bg-rose-100 text-rose-700',
            self::Advance => 'bg-sky-100 text-sky-700',
            self::Empty, self::Refund => 'bg-slate-100 text-slate-600',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::Paid => 'bg-emerald-500',
            self::Partial => 'bg-amber-500',
            self::Pending => 'bg-rose-500',
            self::Advance => 'bg-sky-500',
            self::Empty, self::Refund => 'bg-slate-400',
        };
    }

    public static function fromAmounts(float $totalDue, float $totalPaid): self
    {
        $balance = round($totalDue - $totalPaid, 2);

        if ($totalDue <= 0 && $totalPaid <= 0) {
            return self::Empty;
        }

        if ($balance < 0) {
            return self::Advance;
        }

        if ($balance == 0.0) {
            return self::Paid;
        }

        return $totalPaid > 0 ? self::Partial : self::Pending;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return [
            self::Empty->value,
            self::Pending->value,
            self::Partial->value,
            self::Paid->value,
            self::Advance->value,
        ];
    }
}
