<?php

namespace App\Modules\Payroll\Models;

use App\Modules\Payroll\Enums\PaymentStatus;
use Database\Factories\WorkerWeekEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'work_week_id',
    'worker_id',
    'base_pay',
    'extra_amount',
    'extra_categories',
    'extra_notes',
    'payment_status',
    'payment_notes',
    'paid_at',
])]
class WorkerWeekEntry extends Model
{
    /** @use HasFactory<WorkerWeekEntryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'base_pay' => 'decimal:2',
            'extra_amount' => 'decimal:2',
            'extra_categories' => 'array',
            'payment_status' => PaymentStatus::class,
            'paid_at' => 'date',
        ];
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class)->withTrashed();
    }

    public function workWeek(): BelongsTo
    {
        return $this->belongsTo(WorkWeek::class);
    }

    public function dayAssignments(): HasMany
    {
        return $this->hasMany(WorkerDayAssignment::class);
    }

    public function getTotal(): ?float
    {
        if ($this->base_pay === null && $this->extra_amount === null) {
            return null;
        }

        return (float) ($this->base_pay ?? 0) + (float) ($this->extra_amount ?? 0);
    }

    protected static function newFactory(): WorkerWeekEntryFactory
    {
        return WorkerWeekEntryFactory::new();
    }
}
