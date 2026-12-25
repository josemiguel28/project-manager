<?php

namespace App\Modules\WorkOrders\Models;

use App\Modules\WorkOrders\Enums\WorkOrderStatus;
use Database\Factories\WorkOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'store_number',
    'site',
    'service_description',
    'work_order_id',
    'gmail_link',
    'date_started',
    'day_done',
    'assigned_name',
    'amount',
    'invoice_number',
    'invoice_link',
    'notes',
    'status',
])]
class WorkOrder extends Model
{
    /** @use HasFactory<WorkOrderFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date_started' => 'date',
            'day_done' => 'date',
            'amount' => 'decimal:2',
            'status' => WorkOrderStatus::class,
        ];
    }

    protected static function newFactory(): WorkOrderFactory
    {
        return WorkOrderFactory::new();
    }
}
