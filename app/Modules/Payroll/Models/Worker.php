<?php

namespace App\Modules\Payroll\Models;

use Database\Factories\WorkerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'base_weekly_pay',
    'is_active',
])]
class Worker extends Model
{
    /** @use HasFactory<WorkerFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'base_weekly_pay' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function weekEntries(): HasMany
    {
        return $this->hasMany(WorkerWeekEntry::class);
    }

    protected static function newFactory(): WorkerFactory
    {
        return WorkerFactory::new();
    }
}
