<?php

namespace App\Modules\WorkOrders\Enums;

enum WorkOrderStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::InProgress => 'En Progreso',
            self::Completed => 'Completado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Completed => 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200',
            self::InProgress => 'bg-amber-100 text-amber-700 hover:bg-amber-200',
            self::Pending => 'bg-slate-100 text-slate-600 hover:bg-slate-200',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::Completed => 'bg-emerald-500',
            self::InProgress => 'animate-pulse bg-amber-500',
            self::Pending => 'bg-slate-400',
        };
    }

    public function indicatorClasses(): string
    {
        return match ($this) {
            self::Completed => 'bg-emerald-400',
            self::InProgress => 'bg-amber-400',
            self::Pending => 'bg-transparent',
        };
    }

    public function rowClasses(bool $isEven): string
    {
        return match ($this) {
            self::Completed => 'bg-emerald-50 hover:bg-emerald-100/60',
            self::InProgress => 'bg-amber-50 hover:bg-amber-100/60',
            self::Pending => ($isEven ? 'bg-slate-50' : 'bg-white').' hover:bg-amber-50',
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
