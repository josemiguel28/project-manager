<?php

namespace App\Modules\WorkOrders\Services;

use App\Modules\WorkOrders\Enums\WorkOrderStatus;
use App\Modules\WorkOrders\Models\WorkOrder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class WorkOrderService
{
    public function getFiltered(string $search, string $statusFilter, int $perPage = 25): LengthAwarePaginator
    {
        $term = trim($search);

        return WorkOrder::query()
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($q) use ($term) {
                    $q->where('store_number', 'like', "%{$term}%")
                        ->orWhere('site', 'like', "%{$term}%")
                        ->orWhere('work_order_id', 'like', "%{$term}%")
                        ->orWhere('assigned_name', 'like', "%{$term}%")
                        ->orWhere('service_description', 'like', "%{$term}%")
                        ->orWhere('invoice_number', 'like', "%{$term}%");
                });
            })
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findOrFail(int $id): WorkOrder
    {
        return WorkOrder::findOrFail($id);
    }

    /**
     * @return Collection<int, WorkOrder>
     */
    public function getActivePreview(int $limit = 5): Collection
    {
        return WorkOrder::query()
            ->whereIn('status', [WorkOrderStatus::Pending, WorkOrderStatus::InProgress])
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [WorkOrderStatus::InProgress->value])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(array $data, ?int $id = null): WorkOrder
    {
        $status = $data['status'] instanceof WorkOrderStatus
            ? $data['status']
            : WorkOrderStatus::from((string) $data['status']);

        $dayDone = ($data['day_done'] ?? '') !== '' ? $data['day_done'] : null;

        if ($status === WorkOrderStatus::Completed && ! $dayDone) {
            $dayDone = now()->format('Y-m-d');
        }

        $payload = [
            'store_number' => trim((string) $data['store_number']),
            'site' => strtoupper(trim((string) $data['site'])),
            'service_description' => trim((string) $data['service_description']),
            'work_order_id' => strtoupper(trim((string) $data['work_order_id'])),
            'gmail_link' => ($data['gmail_link'] ?? '') !== '' ? trim((string) $data['gmail_link']) : null,
            'date_started' => ($data['date_started'] ?? '') !== '' ? $data['date_started'] : null,
            'day_done' => $dayDone,
            'assigned_name' => ($data['assigned_name'] ?? '') !== '' ? trim((string) $data['assigned_name']) : null,
            'amount' => ($data['amount'] ?? '') !== '' ? $data['amount'] : null,
            'invoice_number' => ($data['invoice_number'] ?? '') !== '' ? trim((string) $data['invoice_number']) : null,
            'invoice_link' => ($data['invoice_link'] ?? '') !== '' ? trim((string) $data['invoice_link']) : null,
            'notes' => ($data['notes'] ?? '') !== '' ? trim((string) $data['notes']) : null,
            'status' => $status,
        ];

        if ($id !== null) {
            $workOrder = WorkOrder::findOrFail($id);
            $workOrder->update($payload);

            return $workOrder;
        }

        return WorkOrder::create($payload);
    }

    public function delete(int $id): void
    {
        WorkOrder::findOrFail($id)->delete();
    }

    public function quickChangeStatus(int $id, WorkOrderStatus $status): void
    {
        $workOrder = WorkOrder::findOrFail($id);
        $data = ['status' => $status];

        if ($status === WorkOrderStatus::Completed && ! $workOrder->day_done) {
            $data['day_done'] = now()->format('Y-m-d');
        }

        $workOrder->update($data);
    }

    /**
     * @return array{total_billed_month: float, total_billed_year: float, completed_this_month: int, pending_count: int}
     */
    public function stats(): array
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $yearStart = now()->startOfYear()->toDateString();
        $yearEnd = now()->endOfYear()->toDateString();

        $row = WorkOrder::query()
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? AND day_done BETWEEN ? AND ? THEN amount ELSE 0 END), 0) as total_billed_month,
                 COALESCE(SUM(CASE WHEN status = ? AND day_done BETWEEN ? AND ? THEN amount ELSE 0 END), 0) as total_billed_year,
                 COUNT(CASE WHEN status = ? AND day_done BETWEEN ? AND ? THEN 1 END) as completed_this_month,
                 COUNT(CASE WHEN status IN (?, ?) THEN 1 END) as pending_count',
                [
                    WorkOrderStatus::Completed->value, $monthStart, $monthEnd,
                    WorkOrderStatus::Completed->value, $yearStart, $yearEnd,
                    WorkOrderStatus::Completed->value, $monthStart, $monthEnd,
                    WorkOrderStatus::Pending->value, WorkOrderStatus::InProgress->value,
                ],
            )
            ->first();

        return [
            'total_billed_month' => (float) ($row?->total_billed_month ?? 0),
            'total_billed_year' => (float) ($row?->total_billed_year ?? 0),
            'completed_this_month' => (int) ($row?->completed_this_month ?? 0),
            'pending_count' => (int) ($row?->pending_count ?? 0),
        ];
    }
}
