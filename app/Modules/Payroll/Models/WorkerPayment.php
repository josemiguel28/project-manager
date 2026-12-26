<?php

namespace App\Modules\Payroll\Models;

use Database\Factories\WorkerPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'worker_week_entry_id',
    'payment_date',
    'amount',
    'method',
    'reference',
    'notes',
])]
class WorkerPayment extends Model
{
    /** @use HasFactory<WorkerPaymentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function workerWeekEntry(): BelongsTo
    {
        return $this->belongsTo(WorkerWeekEntry::class);
    }

    public function referenceUrl(): ?string
    {
        $trimmed = trim((string) $this->reference);

        if ($trimmed === '') {
            return null;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) !== false && preg_match('/^https?:\/\//i', $trimmed) === 1) {
            return $trimmed;
        }

        return null;
    }

    protected static function newFactory(): WorkerPaymentFactory
    {
        return WorkerPaymentFactory::new();
    }
}
