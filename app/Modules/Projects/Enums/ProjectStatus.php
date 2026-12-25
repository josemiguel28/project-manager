<?php

namespace App\Modules\Projects\Enums;

enum ProjectStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Paused = 'paused';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Cotización',
            self::Active => 'Activo',
            self::Paused => 'En pausa',
            self::Completed => 'Finalizado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-600',
            self::Active => 'bg-amber-100 text-amber-800',
            self::Paused => 'bg-sky-100 text-sky-700',
            self::Completed => 'bg-emerald-100 text-emerald-700',
            self::Cancelled => 'bg-rose-100 text-rose-700',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-400',
            self::Active => 'bg-amber-500',
            self::Paused => 'bg-sky-500',
            self::Completed => 'bg-emerald-500',
            self::Cancelled => 'bg-rose-500',
        };
    }

    public function indicatorClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-300',
            self::Active => 'bg-amber-400',
            self::Paused => 'bg-sky-400',
            self::Completed => 'bg-emerald-400',
            self::Cancelled => 'bg-rose-400',
        };
    }

    public function isClosed(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
