<?php

namespace App\Modules\Payroll\Services;

use App\Modules\Payroll\Enums\ExpenseCategory;
use App\Modules\Payroll\Enums\PaymentStatus;
use App\Modules\Payroll\Models\Worker;
use App\Modules\Payroll\Models\WorkerDayAssignment;
use App\Modules\Payroll\Models\WorkerWeekEntry;
use App\Modules\Payroll\Models\WorkWeek;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public const MAX_WEEK_DAYS = 14;

    public function getWorkers(): Collection
    {
        return Worker::query()->orderBy('name')->get();
    }

    public function findWorkerOrFail(int $id): Worker
    {
        return Worker::query()->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveWorker(array $data, ?int $id = null): Worker
    {
        $payload = [
            'name' => trim((string) $data['name']),
            'base_weekly_pay' => isset($data['base_weekly_pay']) && $data['base_weekly_pay'] !== '' ? $data['base_weekly_pay'] : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        if ($id !== null) {
            $worker = Worker::query()->findOrFail($id);
            $worker->update($payload);

            return $worker;
        }

        return Worker::query()->create($payload);
    }

    public function toggleWorkerActive(int $id): void
    {
        $worker = Worker::query()->findOrFail($id);
        $worker->update(['is_active' => ! $worker->is_active]);
    }

    public function getWeeks(): Collection
    {
        return WorkWeek::query()
            ->with(['entries' => fn ($q) => $q->orderBy('worker_id')])
            ->orderByDesc('start_date')
            ->get();
    }

    /**
     * Group weeks by year-month key with precomputed totals.
     *
     * @return array<string, array{label: string, total: float, pending_count: int, weeks: list<array{week: WorkWeek, total: float, paid_count: int, worker_count: int}>}>
     */
    public function getGroupedWeeks(): array
    {
        $groups = [];

        foreach ($this->getWeeks() as $week) {
            $key = $week->start_date->format('Y-m');

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'label' => $week->monthLabel(),
                    'total' => 0.0,
                    'pending_count' => 0,
                    'weeks' => [],
                ];
            }

            $weekTotal = (float) $week->entries->sum(fn (WorkerWeekEntry $entry) => $entry->getTotal() ?? 0.0);
            $paidCount = $week->entries->where('payment_status', PaymentStatus::Paid)->count();
            $pendingCount = $week->entries->where('payment_status', PaymentStatus::Pending)->count();

            $groups[$key]['total'] += $weekTotal;
            $groups[$key]['pending_count'] += $pendingCount;
            $groups[$key]['weeks'][] = [
                'week' => $week,
                'total' => $weekTotal,
                'paid_count' => $paidCount,
                'worker_count' => $week->entries->count(),
            ];
        }

        return $groups;
    }

    public function findWeekOrFail(int $id): WorkWeek
    {
        return WorkWeek::query()->findOrFail($id);
    }

    public function findWeekWithDetailsOrFail(int $id): WorkWeek
    {
        return WorkWeek::query()
            ->with([
                'entries' => fn ($q) => $q->with(['worker', 'dayAssignments'])->orderBy('worker_id'),
            ])
            ->findOrFail($id);
    }

    public function findEntryInWeekOrFail(int $weekId, int $entryId): WorkerWeekEntry
    {
        return WorkerWeekEntry::query()
            ->where('work_week_id', $weekId)
            ->findOrFail($entryId);
    }

    public function weekHasOverlap(string $startDate, string $endDate, ?int $excludeId = null): bool
    {
        return WorkWeek::query()
            ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
            ->where('start_date', '<=', $endDate)
            ->where('end_date', '>=', $startDate)
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createWeek(array $data): WorkWeek
    {
        return DB::transaction(function () use ($data) {
            $week = WorkWeek::query()->create([
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'notes' => ($data['notes'] ?? '') !== '' ? trim((string) $data['notes']) : null,
            ]);

            $now = now();
            $rows = Worker::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'base_weekly_pay'])
                ->map(fn (Worker $worker) => [
                    'work_week_id' => $week->id,
                    'worker_id' => $worker->id,
                    'base_pay' => $worker->base_weekly_pay,
                    'extra_amount' => null,
                    'extra_categories' => null,
                    'extra_notes' => null,
                    'payment_status' => PaymentStatus::Pending->value,
                    'payment_notes' => null,
                    'paid_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->all();

            if ($rows !== []) {
                WorkerWeekEntry::query()->insert($rows);
            }

            return $week;
        });
    }

    public function deleteWeek(int $id): void
    {
        WorkWeek::query()->findOrFail($id)->delete();
    }

    public function updateWeekNotes(int $weekId, ?string $notes): WorkWeek
    {
        $week = WorkWeek::query()->findOrFail($weekId);
        $trimmed = trim((string) $notes);
        $week->update(['notes' => $trimmed !== '' ? $trimmed : null]);

        return $week;
    }

    public function getAvailableWorkersForWeek(int $weekId): Collection
    {
        $existingWorkerIds = WorkerWeekEntry::query()
            ->where('work_week_id', $weekId)
            ->pluck('worker_id');

        return Worker::query()
            ->where('is_active', true)
            ->whereNotIn('id', $existingWorkerIds)
            ->orderBy('name')
            ->get();
    }

    public function addWorkerToWeek(int $weekId, int $workerId): WorkerWeekEntry
    {
        WorkWeek::query()->findOrFail($weekId);
        $worker = Worker::query()->findOrFail($workerId);

        $existing = WorkerWeekEntry::query()
            ->where('work_week_id', $weekId)
            ->where('worker_id', $workerId)
            ->first();

        if ($existing) {
            return $existing;
        }

        return WorkerWeekEntry::query()->create([
            'work_week_id' => $weekId,
            'worker_id' => $worker->id,
            'base_pay' => $worker->base_weekly_pay,
            'extra_amount' => null,
            'extra_categories' => null,
            'extra_notes' => null,
            'payment_status' => PaymentStatus::Pending,
            'payment_notes' => null,
            'paid_at' => null,
        ])->load(['worker', 'dayAssignments']);
    }

    public function removeEntry(int $weekId, int $entryId): void
    {
        $this->findEntryInWeekOrFail($weekId, $entryId)->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveEntry(int $weekId, int $entryId, array $data): WorkerWeekEntry
    {
        $entry = $this->findEntryInWeekOrFail($weekId, $entryId);

        $status = $data['payment_status'] instanceof PaymentStatus
            ? $data['payment_status']
            : PaymentStatus::from((string) $data['payment_status']);

        $basePay = ($data['base_pay'] ?? '') !== '' ? $data['base_pay'] : null;
        $extraAmount = ($data['extra_amount'] ?? '') !== '' ? $data['extra_amount'] : null;
        $paidAt = ($data['paid_at'] ?? '') !== '' ? $data['paid_at'] : null;

        if ($status !== PaymentStatus::Pending && ! $paidAt) {
            $paidAt = now()->format('Y-m-d');
        }

        $categories = array_values(array_intersect(
            is_array($data['extra_categories'] ?? null) ? $data['extra_categories'] : [],
            ExpenseCategory::values(),
        ));

        $entry->update([
            'base_pay' => $basePay,
            'extra_amount' => $extraAmount,
            'extra_categories' => $categories !== [] ? $categories : null,
            'extra_notes' => ($data['extra_notes'] ?? '') !== '' ? trim((string) $data['extra_notes']) : null,
            'payment_status' => $status,
            'payment_notes' => ($data['payment_notes'] ?? '') !== '' ? trim((string) $data['payment_notes']) : null,
            'paid_at' => $paidAt,
        ]);

        return $entry;
    }

    public function saveAssignment(int $weekId, int $entryId, string $workDate, string $notes): void
    {
        $this->findEntryInWeekOrFail($weekId, $entryId);

        $now = now();

        WorkerDayAssignment::query()->upsert(
            [
                [
                    'worker_week_entry_id' => $entryId,
                    'work_date' => $workDate,
                    'assignment_notes' => trim($notes) !== '' ? trim($notes) : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ],
            uniqueBy: ['worker_week_entry_id', 'work_date'],
            update: ['assignment_notes', 'updated_at'],
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $entries
     * @return array{base_total: float, extra_total: float, grand_total: float, paid_count: int, total_count: int}
     */
    public function calculateTotals(array $entries): array
    {
        $baseTotal = 0.0;
        $extraTotal = 0.0;
        $grandTotal = 0.0;
        $paidCount = 0;

        foreach ($entries as $entry) {
            $basePay = ($entry['base_pay'] ?? '') !== '' ? (float) $entry['base_pay'] : null;
            $extraAmount = ($entry['extra_amount'] ?? '') !== '' ? (float) $entry['extra_amount'] : null;

            if ($basePay !== null) {
                $baseTotal += $basePay;
            }
            if ($extraAmount !== null) {
                $extraTotal += $extraAmount;
            }
            if ($basePay !== null || $extraAmount !== null) {
                $grandTotal += ($basePay ?? 0.0) + ($extraAmount ?? 0.0);
            }
            if (($entry['payment_status'] ?? '') === PaymentStatus::Paid->value) {
                $paidCount++;
            }
        }

        return [
            'base_total' => $baseTotal,
            'extra_total' => $extraTotal,
            'grand_total' => $grandTotal,
            'paid_count' => $paidCount,
            'total_count' => count($entries),
        ];
    }
}
