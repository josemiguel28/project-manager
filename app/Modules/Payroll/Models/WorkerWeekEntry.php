<?php

namespace App\Modules\Payroll\Models;

use App\Modules\Payroll\Enums\PaymentStatus;
use App\Modules\Payroll\Enums\PayrollEntryType;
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

    public function payments(): HasMany
    {
        return $this->hasMany(WorkerPayment::class);
    }

    /**
     * @return array{
     *   base_pay: float,
     *   work_total: float,
     *   expense_total: float,
     *   legacy_extra: float,
     *   total_due: float,
     *   total_paid: float,
     *   balance: float,
     *   pending_receipts: int,
     *   status: PaymentStatus
     * }
     */
    public function summary(): array
    {
        $assignments = $this->relationLoaded('dayAssignments') ? $this->dayAssignments : collect();
        $payments = $this->relationLoaded('payments') ? $this->payments : collect();

        $basePay = (float) ($this->base_pay ?? 0);
        $legacyExtra = (float) ($this->extra_amount ?? 0);

        $workTotal = (float) $assignments
            ->where('entry_type', PayrollEntryType::Work)
            ->sum(fn (WorkerDayAssignment $item) => (float) ($item->amount ?? 0));

        $expenseTotal = (float) $assignments
            ->where('entry_type', PayrollEntryType::Expense)
            ->sum(fn (WorkerDayAssignment $item) => (float) ($item->amount ?? 0));

        $pendingReceipts = $assignments
            ->where('entry_type', PayrollEntryType::Expense)
            ->where('receipt_pending', true)
            ->count();

        $totalDue = round($basePay + $workTotal + $expenseTotal + $legacyExtra, 2);
        $totalPaid = round((float) $payments->sum(fn (WorkerPayment $payment) => (float) $payment->amount), 2);
        $balance = round($totalDue - $totalPaid, 2);

        return [
            'base_pay' => $basePay,
            'work_total' => $workTotal,
            'expense_total' => $expenseTotal,
            'legacy_extra' => $legacyExtra,
            'total_due' => $totalDue,
            'total_paid' => $totalPaid,
            'balance' => $balance,
            'pending_receipts' => $pendingReceipts,
            'status' => PaymentStatus::fromAmounts($totalDue, $totalPaid),
        ];
    }

    public function getTotal(): ?float
    {
        $summary = $this->summary();

        if ($summary['total_due'] <= 0 && $this->base_pay === null && $this->extra_amount === null) {
            return null;
        }

        return $summary['total_due'];
    }

    protected static function newFactory(): WorkerWeekEntryFactory
    {
        return WorkerWeekEntryFactory::new();
    }
}
