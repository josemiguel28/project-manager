<?php

namespace App\Modules\Projects\Models;

use Database\Factories\ProjectExtraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id',
    'extra_date',
    'description',
    'amount',
    'is_approved',
    'notes',
])]
class ProjectExtra extends Model
{
    /** @use HasFactory<ProjectExtraFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'extra_date' => 'date',
            'amount' => 'decimal:2',
            'is_approved' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    protected static function newFactory(): ProjectExtraFactory
    {
        return ProjectExtraFactory::new();
    }
}
