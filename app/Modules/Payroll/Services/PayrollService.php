<?php

namespace App\Modules\Payroll\Services;

use App\Modules\Payroll\Enums\ExpenseCategory;
use App\Modules\Payroll\Enums\PaymentStatus;
use App\Modules\Payroll\Enums\PayrollEntryType;
use App\Modules\Payroll\Enums\PayrollPaymentMethod;
use App\Modules\Payroll\Models\Worker;
use App\Modules\Payroll\Models\WorkerDayAssignment;
use App\Modules\Payroll\Models\WorkerPayment;
use App\Modules\Payroll\Models\WorkerWeekEntry;
use App\Modules\Payroll\Models\WorkWeek;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public const MAX_WEEK_DAYS = 14;

    public function getWorkers(): Collection
    {
        return Worker::query()
            ->with([
                'weekEntries' => fn ($q) => $q->with(['dayAssignments', 'payments']),
            ])
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<int, array{worker: Worker, total_due: float, total_paid: float, balance: float, open_weeks_count: int, pending_receipts: int}>
     */
    public function getWorkersWithBalances(): array
    {
        $result = [];

        foreach ($this->getWorkers() as $worker) {
            $totalDue = 0.0;
            $totalPaid = 0.0;
            $openWeeks = 0;
            $pendingReceipts = 0;

            foreach ($worker->weekEntries as $entry) {
                $summary = $entry->summary();
                $totalDue += $summary['total_due'];
                $totalPaid += $summary['total_paid'];
                $pendingReceipts += $summary['pending_receipts'];

                if ($summary['balance'] > 0) {
                    $openWeeks++;
                }
            }

            $result[$worker->id] = [
                'worker' => $worker,
                'total_due' => round($totalDue, 2),
                'total_paid' => round($totalPaid, 2),
                'balance' => round($totalDue - $totalPaid, 2),
                'open_weeks_count' => $openWeeks,
                'pending_receipts' => $pendingReceipts,
            ];
        }

        return $result;
    }

    /**
     * @return array{
     *   summary: array{total_owed: float, workers_owed: int, weeks_owed: int, pending_receipts: int, total_advance: float},
     *   rows: list<array{worker: Worker, total_due: float, total_paid: float, balance: float, pending_receipts: int, weeks: list<array{entry: WorkerWeekEntry, week: WorkWeek, summary: array<string, mixed>}>}>
     * }
     */
    public function getPayablesOverview(string $filter = 'owed'): array
    {
        $workers = Worker::query()
            ->withTrashed()
            ->with([
                'weekEntries' => fn ($q) => $q
                    ->with(['workWeek', 'dayAssignments', 'payments'])
                    ->orderByDesc('id'),
            ])
            ->orderBy('name')
            ->get();

        $totalOwed = 0.0;
        $totalAdvance = 0.0;
        $workersOwed = 0;
        $weeksOwed = 0;
        $totalReceipts = 0;
        $rows = [];

        foreach ($workers as $worker) {
            if ($worker->weekEntries->isEmpty()) {
                continue;
            }

            $workerDue = 0.0;
            $workerPaid = 0.0;
            $workerReceipts = 0;
            $weekItems = [];

            foreach ($worker->weekEntries as $entry) {
                $summary = $entry->summary();
                $workerDue += $summary['total_due'];
                $workerPaid += $summary['total_paid'];
                $workerReceipts += $summary['pending_receipts'];

                if ($summary['balance'] > 0) {
                    $weeksOwed++;
                }

                $weekItems[] = [
                    'entry' => $entry,
                    'week' => $entry->workWeek,
                    'summary' => $summary,
                ];
            }

            usort($weekItems, fn ($a, $b) => strcmp($b['week']->start_date->toDateString(), $a['week']->start_date->toDateString()));

            $balance = round($workerDue - $workerPaid, 2);
            $totalReceipts += $workerReceipts;

            if ($balance > 0) {
                $totalOwed += $balance;
                $workersOwed++;
            } elseif ($balance < 0) {
                $totalAdvance += abs($balance);
            }

            $include = match ($filter) {
                'owed' => $balance > 0 || $workerReceipts > 0,
                'advance' => $balance < 0,
                default => true,
            };

            if (! $include) {
                continue;
            }

            $rows[] = [
                'worker' => $worker,
                'total_due' => round($workerDue, 2),
                'total_paid' => round($workerPaid, 2),
                'balance' => $balance,
                'pending_receipts' => $workerReceipts,
                'weeks' => $weekItems,
            ];
        }

        usort($rows, fn ($a, $b) => $b['balance'] <=> $a['balance']);

        return [
            'summary' => [
                'total_owed' => round($totalOwed, 2),
                'workers_owed' => $workersOwed,
                'weeks_owed' => $weeksOwed,
                'pending_receipts' => $totalReceipts,
                'total_advance' => round($totalAdvance, 2),
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{worker: Worker, total_due: float, total_paid: float, balance: float, pending_receipts: int, weeks: list<array{entry: WorkerWeekEntry, week: WorkWeek, summary: array<string, mixed>, payments: Collection}>}
     */
    public function getWorkerStatement(int $workerId): array
    {
        $worker = Worker::query()
            ->withTrashed()
            ->with([
                'weekEntries' => fn ($q) => $q->with([
                    'workWeek',
                    'dayAssignments',
                    'payments' => fn ($pq) => $pq->orderByDesc('payment_date')->orderByDesc('id'),
                ]),
            ])
            ->findOrFail($workerId);

        $totalDue = 0.0;
        $totalPaid = 0.0;
        $pendingReceipts = 0;
        $weeks = [];

        foreach ($worker->weekEntries as $entry) {
            $summary = $entry->summary();
            $totalDue += $summary['total_due'];
            $totalPaid += $summary['total_paid'];
            $pendingReceipts += $summary['pending_receipts'];

            $weeks[] = [
                'entry' => $entry,
                'week' => $entry->workWeek,
                'summary' => $summary,
                'payments' => $entry->payments,
            ];
        }

        usort($weeks, fn ($a, $b) => strcmp($b['week']->start_date->toDateString(), $a['week']->start_date->toDateString()));

        return [
            'worker' => $worker,
            'total_due' => round($totalDue, 2),
            'total_paid' => round($totalPaid, 2),
            'balance' => round($totalDue - $totalPaid, 2),
            'pending_receipts' => $pendingReceipts,
            'weeks' => $weeks,
        ];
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
            ->with([
                'entries' => fn ($q) => $q->with(['dayAssignments', 'payments'])->orderBy('worker_id'),
            ])
            ->orderByDesc('start_date')
            ->get();
    }

    /**
     * @return array<string, array{label: string, total_due: float, total_paid: float, balance: float, labor_total: float, expense_total: float, legacy_extra_total: float, expenses_by_category: array<string, float>, pending_count: int, pending_receipts: int, weeks: list<array{week: WorkWeek, total_due: float, total_paid: float, balance: float, labor_total: float, expense_total: float, legacy_extra_total: float, expenses_by_category: array<string, float>, paid_count: int, worker_count: int, pending_receipts: int}>}>
     */
    public function getGroupedWeeks(): array
    {
        $groups = [];

        foreach ($this->getWeeks() as $week) {
            $key = $week->start_date->format('Y-m');

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'label' => $week->monthLabel(),
                    'total_due' => 0.0,
                    'total_paid' => 0.0,
                    'balance' => 0.0,
                    'labor_total' => 0.0,
                    'expense_total' => 0.0,
                    'legacy_extra_total' => 0.0,
                    'expenses_by_category' => [],
                    'pending_count' => 0,
                    'pending_receipts' => 0,
                    'weeks' => [],
                ];
            }

            $weekDue = 0.0;
            $weekPaid = 0.0;
            $weekLabor = 0.0;
            $weekExpenses = 0.0;
            $weekLegacyExtra = 0.0;
            $weekCategories = [];
            $paidCount = 0;
            $pendingCount = 0;
            $receiptsCount = 0;

            foreach ($week->entries as $entry) {
                $summary = $entry->summary();
                $weekDue += $summary['total_due'];
                $weekPaid += $summary['total_paid'];
                $weekLabor += $summary['base_pay'] + $summary['work_total'];
                $weekExpenses += $summary['expense_total'];
                $weekLegacyExtra += $summary['legacy_extra'];
                $receiptsCount += $summary['pending_receipts'];

                foreach ($summary['expenses_by_category'] as $category => $amount) {
                    $weekCategories[$category] = ($weekCategories[$category] ?? 0.0) + $amount;
                    $groups[$key]['expenses_by_category'][$category] = ($groups[$key]['expenses_by_category'][$category] ?? 0.0) + $amount;
                }

                if ($summary['status'] === PaymentStatus::Paid) {
                    $paidCount++;
                }
                if ($summary['balance'] > 0) {
                    $pendingCount++;
                }
            }

            $weekCategories = array_map(fn (float $sum) => round($sum, 2), $weekCategories);
            arsort($weekCategories);
            $weekBalance = round($weekDue - $weekPaid, 2);

            $groups[$key]['total_due'] += $weekDue;
            $groups[$key]['total_paid'] += $weekPaid;
            $groups[$key]['balance'] += $weekBalance;
            $groups[$key]['labor_total'] += $weekLabor;
            $groups[$key]['expense_total'] += $weekExpenses;
            $groups[$key]['legacy_extra_total'] += $weekLegacyExtra;
            $groups[$key]['pending_count'] += $pendingCount;
            $groups[$key]['pending_receipts'] += $receiptsCount;
            $groups[$key]['weeks'][] = [
                'week' => $week,
                'total_due' => round($weekDue, 2),
                'total_paid' => round($weekPaid, 2),
                'balance' => $weekBalance,
                'labor_total' => round($weekLabor, 2),
                'expense_total' => round($weekExpenses, 2),
                'legacy_extra_total' => round($weekLegacyExtra, 2),
                'expenses_by_category' => $weekCategories,
                'paid_count' => $paidCount,
                'worker_count' => $week->entries->count(),
                'pending_receipts' => $receiptsCount,
            ];
        }

        foreach ($groups as $key => $group) {
            $groups[$key]['total_due'] = round($group['total_due'], 2);
            $groups[$key]['total_paid'] = round($group['total_paid'], 2);
            $groups[$key]['balance'] = round($group['balance'], 2);
            $groups[$key]['labor_total'] = round($group['labor_total'], 2);
            $groups[$key]['expense_total'] = round($group['expense_total'], 2);
            $groups[$key]['legacy_extra_total'] = round($group['legacy_extra_total'], 2);

            $categories = array_map(fn (float $sum) => round($sum, 2), $group['expenses_by_category']);
            arsort($categories);
            $groups[$key]['expenses_by_category'] = $categories;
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
                'entries' => fn ($q) => $q
                    ->with([
                        'worker',
                        'dayAssignments' => fn ($dq) => $dq->orderBy('work_date')->orderBy('id'),
                        'payments' => fn ($pq) => $pq->orderByDesc('payment_date')->orderByDesc('id'),
                    ])
                    ->orderBy('worker_id'),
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
                'is_closed' => false,
                'closed_at' => null,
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

    public function closeWeek(int $weekId): WorkWeek
    {
        $week = WorkWeek::query()->findOrFail($weekId);
        $week->update([
            'is_closed' => true,
            'closed_at' => now()->format('Y-m-d'),
        ]);

        return $week;
    }

    public function reopenWeek(int $weekId): WorkWeek
    {
        $week = WorkWeek::query()->findOrFail($weekId);
        $week->update([
            'is_closed' => false,
            'closed_at' => null,
        ]);

        return $week;
    }

    public function updateWeekNotes(int $weekId, ?string $notes): WorkWeek
    {
        $week = $this->ensureOpenWeek($weekId);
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
        $this->ensureOpenWeek($weekId);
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
        ]);
    }

    public function removeEntry(int $weekId, int $entryId): void
    {
        $this->ensureOpenWeek($weekId);
        $this->findEntryInWeekOrFail($weekId, $entryId)->delete();
    }

    public function updateEntryBasePay(int $weekId, int $entryId, ?string $basePay, ?string $paymentNotes = null): WorkerWeekEntry
    {
        $this->ensureOpenWeek($weekId);
        $entry = $this->findEntryInWeekOrFail($weekId, $entryId);

        $payload = [
            'base_pay' => ($basePay !== null && $basePay !== '') ? $basePay : null,
        ];

        if ($paymentNotes !== null) {
            $payload['payment_notes'] = trim($paymentNotes) !== '' ? trim($paymentNotes) : null;
        }

        $entry->update($payload);
        $this->syncEntryStatus($entry);

        return $entry->fresh(['dayAssignments', 'payments']);
    }

    public function updateEntryLegacyExtra(int $weekId, int $entryId, ?string $extraAmount, ?string $extraNotes): WorkerWeekEntry
    {
        $this->ensureOpenWeek($weekId);
        $entry = $this->findEntryInWeekOrFail($weekId, $entryId);

        $entry->update([
            'extra_amount' => ($extraAmount !== null && $extraAmount !== '') ? $extraAmount : null,
            'extra_notes' => ($extraNotes !== null && trim($extraNotes) !== '') ? trim($extraNotes) : null,
        ]);

        $this->syncEntryStatus($entry);

        return $entry->fresh(['dayAssignments', 'payments']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveDayItem(int $weekId, int $entryId, array $data, ?int $itemId = null): WorkerDayAssignment
    {
        $this->ensureOpenWeek($weekId);
        $entry = $this->findEntryInWeekOrFail($weekId, $entryId);

        $type = $data['entry_type'] instanceof PayrollEntryType
            ? $data['entry_type']
            : PayrollEntryType::from((string) $data['entry_type']);

        $category = null;
        if ($type === PayrollEntryType::Expense && ($data['category'] ?? '') !== '') {
            $category = in_array($data['category'], ExpenseCategory::values(), true)
                ? $data['category']
                : ExpenseCategory::Other->value;
        }

        $payload = [
            'work_date' => $data['work_date'],
            'entry_type' => $type,
            'category' => $category,
            'assignment_notes' => ($data['assignment_notes'] ?? '') !== '' ? trim((string) $data['assignment_notes']) : null,
            'amount' => ($data['amount'] ?? '') !== '' ? $data['amount'] : null,
            'receipt_pending' => $type === PayrollEntryType::Expense && (bool) ($data['receipt_pending'] ?? false),
        ];

        if ($itemId !== null) {
            $item = WorkerDayAssignment::query()
                ->where('worker_week_entry_id', $entry->id)
                ->findOrFail($itemId);
            $item->update($payload);
        } else {
            $item = $entry->dayAssignments()->create($payload);
        }

        $this->syncEntryStatus($entry);

        return $item;
    }

    public function toggleReceiptPending(int $weekId, int $entryId, int $itemId): WorkerDayAssignment
    {
        $this->ensureOpenWeek($weekId);
        $entry = $this->findEntryInWeekOrFail($weekId, $entryId);
        $item = WorkerDayAssignment::query()
            ->where('worker_week_entry_id', $entry->id)
            ->findOrFail($itemId);

        $item->update(['receipt_pending' => ! $item->receipt_pending]);

        return $item;
    }

    public function deleteDayItem(int $weekId, int $entryId, int $itemId): void
    {
        $this->ensureOpenWeek($weekId);
        $entry = $this->findEntryInWeekOrFail($weekId, $entryId);

        WorkerDayAssignment::query()
            ->where('worker_week_entry_id', $entry->id)
            ->findOrFail($itemId)
            ->delete();

        $this->syncEntryStatus($entry);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addPayment(int $entryId, array $data, ?int $expectedWeekId = null): WorkerPayment
    {
        $entry = $expectedWeekId !== null
            ? $this->findEntryInWeekOrFail($expectedWeekId, $entryId)
            : WorkerWeekEntry::query()->findOrFail($entryId);

        $this->ensureOpenWeek($entry->work_week_id);

        $method = $data['method'] instanceof PayrollPaymentMethod
            ? $data['method']->value
            : PayrollPaymentMethod::from((string) $data['method'])->value;

        $payment = $entry->payments()->create([
            'payment_date' => $data['payment_date'],
            'amount' => $data['amount'],
            'method' => $method,
            'reference' => ($data['reference'] ?? '') !== '' ? trim((string) $data['reference']) : null,
            'notes' => ($data['notes'] ?? '') !== '' ? trim((string) $data['notes']) : null,
        ]);

        $this->syncEntryStatus($entry);

        return $payment;
    }

    public function payEntryFull(int $entryId, string $paymentDate, string $method = 'cash', ?string $reference = null, ?string $notes = null): ?WorkerPayment
    {
        $entry = WorkerWeekEntry::query()
            ->with(['dayAssignments', 'payments'])
            ->findOrFail($entryId);

        $summary = $entry->summary();

        if ($summary['balance'] <= 0) {
            return null;
        }

        return $this->addPayment($entry->id, [
            'payment_date' => $paymentDate,
            'amount' => $summary['balance'],
            'method' => $method,
            'reference' => $reference ?? '',
            'notes' => $notes ?: 'Liquidación completa',
        ], $entry->work_week_id);
    }

    public function deletePayment(int $weekId, int $entryId, int $paymentId): void
    {
        $this->ensureOpenWeek($weekId);
        $entry = $this->findEntryInWeekOrFail($weekId, $entryId);

        WorkerPayment::query()
            ->where('worker_week_entry_id', $entry->id)
            ->findOrFail($paymentId)
            ->delete();

        $this->syncEntryStatus($entry);
    }

    public function syncEntryStatus(WorkerWeekEntry $entry): void
    {
        $fresh = $entry->fresh(['dayAssignments', 'payments']);
        $summary = $fresh->summary();
        $lastPaymentDate = $fresh->payments->max('payment_date');

        $fresh->update([
            'payment_status' => $summary['status']->value,
            'paid_at' => $lastPaymentDate ? $lastPaymentDate->format('Y-m-d') : null,
        ]);
    }

    protected function ensureOpenWeek(int $weekId): WorkWeek
    {
        $week = WorkWeek::query()->findOrFail($weekId);

        if ($week->is_closed) {
            throw new DomainException('Esta semana está cerrada. Reábrela para hacer cambios.');
        }

        return $week;
    }
}
