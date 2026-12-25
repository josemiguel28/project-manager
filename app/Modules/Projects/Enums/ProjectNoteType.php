<?php

namespace App\Modules\Projects\Enums;

enum ProjectNoteType: string
{
    case Note = 'note';
    case Progress = 'progress';
    case Agreement = 'agreement';
    case Issue = 'issue';

    public function label(): string
    {
        return match ($this) {
            self::Note => 'Nota',
            self::Progress => 'Avance',
            self::Agreement => 'Acuerdo / Cambio',
            self::Issue => 'Incidencia',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Note => 'bg-slate-100 text-slate-600 border-slate-200',
            self::Progress => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::Agreement => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Issue => 'bg-rose-50 text-rose-700 border-rose-200',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::Note => 'bg-slate-400',
            self::Progress => 'bg-emerald-500',
            self::Agreement => 'bg-amber-500',
            self::Issue => 'bg-rose-500',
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
