<?php

namespace App\Modules\Projects\Models;

use App\Modules\Projects\Enums\ProjectExpenseCategory;
use Database\Factories\ProjectExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id',
    'expense_date',
    'category',
    'description',
    'amount',
    'reference',
    'notes',
])]
class ProjectExpense extends Model
{
    /** @use HasFactory<ProjectExpenseFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'category' => ProjectExpenseCategory::class,
            'amount' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function referenceUrl(): ?string
    {
        return self::safeUrl($this->reference);
    }

    public static function safeUrl(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        if ($trimmed === '') {
            return null;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) !== false && preg_match('/^https?:\/\//i', $trimmed) === 1) {
            return $trimmed;
        }

        return null;
    }

    protected static function newFactory(): ProjectExpenseFactory
    {
        return ProjectExpenseFactory::new();
    }
}
