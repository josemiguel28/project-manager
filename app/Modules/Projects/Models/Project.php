<?php

namespace App\Modules\Projects\Models;

use App\Modules\Clients\Models\Client;
use App\Modules\Projects\Enums\ProjectStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'client_id',
    'name',
    'client_name',
    'location',
    'description',
    'contract_amount',
    'estimated_budget',
    'status',
    'started_at',
    'estimated_end_at',
    'completed_at',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'contract_amount' => 'decimal:2',
            'estimated_budget' => 'decimal:2',
            'status' => ProjectStatus::class,
            'started_at' => 'date',
            'estimated_end_at' => 'date',
            'completed_at' => 'date',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }

    public function extras(): HasMany
    {
        return $this->hasMany(ProjectExtra::class);
    }

    public function approvedExtras(): HasMany
    {
        return $this->hasMany(ProjectExtra::class)->where('is_approved', true);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ProjectExpense::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ProjectPayment::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ProjectNote::class);
    }

    public function isClosed(): bool
    {
        return $this->status->isClosed();
    }

    protected static function newFactory(): ProjectFactory
    {
        return ProjectFactory::new();
    }
}
