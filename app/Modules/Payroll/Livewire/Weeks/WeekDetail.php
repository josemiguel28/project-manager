<?php

namespace App\Modules\Payroll\Livewire\Weeks;

use App\Modules\Payroll\Enums\ExpenseCategory;
use App\Modules\Payroll\Enums\PaymentStatus;
use App\Modules\Payroll\Models\WorkWeek;
use App\Modules\Payroll\Services\PayrollService;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class WeekDetail extends Component
{
    #[Locked]
    public int $weekId;

    public string $weekNotes = '';

    public string $selectedWorkerToAdd = '';

    /** @var array<int, array<string, mixed>> */
    public array $entries = [];

    /** @var array<int, array<string, string>> */
    public array $assignments = [];

    public function mount(WorkWeek $week, PayrollService $service): void
    {
        $this->weekId = $week->id;
        $this->weekNotes = $week->notes ?? '';
        $this->loadEntries($service);
    }

    protected function loadEntries(PayrollService $service): void
    {
        $week = $service->findWeekWithDetailsOrFail($this->weekId);
        $dates = array_map(fn (CarbonImmutable $day) => $day->format('Y_m_d'), $week->days());

        foreach ($week->entries as $entry) {
            $this->entries[$entry->id] = [
                'worker_name' => $entry->worker->name,
                'base_pay' => $entry->base_pay !== null ? (string) $entry->base_pay : '',
                'extra_amount' => $entry->extra_amount !== null ? (string) $entry->extra_amount : '',
                'extra_categories' => $entry->extra_categories ?? [],
                'extra_free_note' => $entry->extra_notes ?? '',
                'payment_status' => $entry->payment_status->value,
                'payment_notes' => $entry->payment_notes ?? '',
                'paid_at' => $entry->paid_at?->format('Y-m-d') ?? '',
            ];

            $this->assignments[$entry->id] = array_fill_keys($dates, '');

            foreach ($entry->dayAssignments as $assignment) {
                $key = $assignment->work_date->format('Y_m_d');
                if (array_key_exists($key, $this->assignments[$entry->id])) {
                    $this->assignments[$entry->id][$key] = $assignment->assignment_notes ?? '';
                }
            }
        }
    }

    #[Computed]
    public function week(): WorkWeek
    {
        return app(PayrollService::class)->findWeekOrFail($this->weekId);
    }

    /**
     * @return list<CarbonImmutable>
     */
    #[Computed]
    public function weekDays(): array
    {
        return $this->week->days();
    }

    #[Computed]
    public function availableWorkers(): Collection
    {
        return app(PayrollService::class)->getAvailableWorkersForWeek($this->weekId);
    }

    /**
     * @return array{base_total: float, extra_total: float, grand_total: float, paid_count: int, total_count: int}
     */
    #[Computed]
    public function totals(): array
    {
        return app(PayrollService::class)->calculateTotals($this->entries);
    }

    public function updateWeekNotes(PayrollService $service): void
    {
        $this->validate([
            'weekNotes' => ['nullable', 'string', 'max:500'],
        ], [
            'weekNotes.max' => 'Las notas no pueden superar los 500 caracteres.',
        ]);

        $service->updateWeekNotes($this->weekId, $this->weekNotes);
        unset($this->week);
        $this->dispatch('week-entry-saved');
        Flux::toast(variant: 'success', text: 'Notas de la semana actualizadas.');
    }

    public function addWorker(PayrollService $service): void
    {
        if ($this->selectedWorkerToAdd === '') {
            return;
        }

        $entry = $service->addWorkerToWeek($this->weekId, (int) $this->selectedWorkerToAdd);
        $dates = array_map(fn (CarbonImmutable $day) => $day->format('Y_m_d'), $this->weekDays);

        $this->entries[$entry->id] = [
            'worker_name' => $entry->worker->name,
            'base_pay' => $entry->base_pay !== null ? (string) $entry->base_pay : '',
            'extra_amount' => $entry->extra_amount !== null ? (string) $entry->extra_amount : '',
            'extra_categories' => $entry->extra_categories ?? [],
            'extra_free_note' => $entry->extra_notes ?? '',
            'payment_status' => $entry->payment_status->value,
            'payment_notes' => $entry->payment_notes ?? '',
            'paid_at' => $entry->paid_at?->format('Y-m-d') ?? '',
        ];

        $this->assignments[$entry->id] = array_fill_keys($dates, '');
        $this->selectedWorkerToAdd = '';
        unset($this->availableWorkers, $this->totals);
        Flux::toast(variant: 'success', text: 'Trabajador agregado a la semana.');
    }

    public function updated(string $name, mixed $_value): void
    {
        $parts = explode('.', $name);

        if (str_starts_with($name, 'entries.')) {
            if (count($parts) !== 3) {
                return;
            }
            [, $id, $field] = $parts;
            $allowed = ['base_pay', 'extra_amount', 'extra_free_note', 'payment_status', 'payment_notes', 'paid_at'];
            if (in_array($field, $allowed, true)) {
                $this->saveEntry((int) $id, app(PayrollService::class));
            }

            return;
        }

        if (str_starts_with($name, 'assignments.')) {
            if (count($parts) !== 3) {
                return;
            }
            [, $entryId, $dateKey] = $parts;
            $this->saveDayAssignment((int) $entryId, str_replace('_', '-', $dateKey), app(PayrollService::class));
        }
    }

    public function deleteWeek(PayrollService $service): void
    {
        $service->deleteWeek($this->weekId);
        Flux::toast(variant: 'success', text: 'Semana eliminada.');
        $this->redirect(route('payroll.weeks'), navigate: true);
    }

    public function removeWorker(int $entryId, PayrollService $service): void
    {
        $service->removeEntry($this->weekId, $entryId);
        unset($this->entries[$entryId], $this->assignments[$entryId], $this->totals, $this->availableWorkers);
        Flux::toast(variant: 'success', text: 'Trabajador quitado de la semana.');
    }

    public function toggleCategory(int $entryId, string $category, PayrollService $service): void
    {
        if (! isset($this->entries[$entryId]) || ! in_array($category, ExpenseCategory::values(), true)) {
            return;
        }

        $categories = $this->entries[$entryId]['extra_categories'] ?? [];
        if (in_array($category, $categories, true)) {
            $this->entries[$entryId]['extra_categories'] = array_values(
                array_filter($categories, fn (string $c) => $c !== $category)
            );
        } else {
            $this->entries[$entryId]['extra_categories'][] = $category;
        }

        $this->saveEntry($entryId, $service);
    }

    protected function saveEntry(int $id, PayrollService $service): void
    {
        if (! isset($this->entries[$id])) {
            return;
        }

        $data = $this->entries[$id];

        $validator = Validator::make($data, [
            'base_pay' => ['nullable', 'numeric', 'min:0'],
            'extra_amount' => ['nullable', 'numeric', 'min:0'],
            'extra_free_note' => ['nullable', 'string', 'max:1000'],
            'payment_status' => ['required', Rule::in(PaymentStatus::values())],
            'payment_notes' => ['nullable', 'string', 'max:255'],
            'paid_at' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if ($validator->fails()) {
            $this->addError("entries.{$id}", $validator->errors()->first());

            return;
        }

        $saved = $service->saveEntry($this->weekId, $id, [
            'base_pay' => $data['base_pay'],
            'extra_amount' => $data['extra_amount'],
            'extra_categories' => $data['extra_categories'] ?? [],
            'extra_notes' => $data['extra_free_note'] ?? '',
            'payment_status' => $data['payment_status'],
            'payment_notes' => $data['payment_notes'] ?? '',
            'paid_at' => $data['paid_at'] ?? '',
        ]);

        $this->entries[$id]['paid_at'] = $saved->paid_at?->format('Y-m-d') ?? '';
        $this->resetErrorBag("entries.{$id}");
        unset($this->totals);
        $this->dispatch('week-entry-saved');
    }

    protected function saveDayAssignment(int $entryId, string $workDate, PayrollService $service): void
    {
        if (! isset($this->assignments[$entryId])) {
            return;
        }

        $dateValidator = Validator::make(
            ['work_date' => $workDate],
            ['work_date' => ['required', 'date_format:Y-m-d']],
        );

        if ($dateValidator->fails()) {
            return;
        }

        $date = CarbonImmutable::createFromFormat('Y-m-d', $workDate)->startOfDay();
        $week = $this->week;

        if ($date->lt($week->start_date->startOfDay()) || $date->gt($week->end_date->startOfDay())) {
            return;
        }

        $dateKey = str_replace('-', '_', $workDate);
        $notes = (string) ($this->assignments[$entryId][$dateKey] ?? '');

        if (mb_strlen($notes) > 255) {
            $this->addError("assignments.{$entryId}.{$dateKey}", 'La asignación no puede superar los 255 caracteres.');

            return;
        }

        $this->resetErrorBag("assignments.{$entryId}.{$dateKey}");
        $service->saveAssignment($this->weekId, $entryId, $workDate, $notes);
        $this->dispatch('week-entry-saved');
    }

    public function render()
    {
        return view('payroll::weeks.detail');
    }
}
