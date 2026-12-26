<?php

namespace App\Modules\Payroll\Models;

use App\Modules\Payroll\Enums\PayrollEntryType;
use Database\Factories\WorkerDayAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'worker_week_entry_id',
    'work_date',
    'entry_type',
    'category',
    'assignment_notes',
    'amount',
    'receipt_pending',
])]
class WorkerDayAssignment extends Model
{
    /** @use HasFactory<WorkerDayAssignmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'entry_type' => PayrollEntryType::class,
            'amount' => 'decimal:2',
            'receipt_pending' => 'boolean',
        ];
    }

    public function workerWeekEntry(): BelongsTo
    {
        return $this->belongsTo(WorkerWeekEntry::class);
    }

    protected static function newFactory(): WorkerDayAssignmentFactory
    {
        return WorkerDayAssignmentFactory::new();
    }
}
