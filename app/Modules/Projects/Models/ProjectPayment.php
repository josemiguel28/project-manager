<?php

namespace App\Modules\Projects\Models;

use App\Modules\Projects\Enums\ProjectPaymentMethod;
use Database\Factories\ProjectPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id',
    'payment_date',
    'concept',
    'amount',
    'method',
    'reference',
    'notes',
])]
class ProjectPayment extends Model
{
    /** @use HasFactory<ProjectPaymentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
            'method' => ProjectPaymentMethod::class,
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function referenceUrl(): ?string
    {
        return ProjectExpense::safeUrl($this->reference);
    }

    protected static function newFactory(): ProjectPaymentFactory
    {
        return ProjectPaymentFactory::new();
    }
}
