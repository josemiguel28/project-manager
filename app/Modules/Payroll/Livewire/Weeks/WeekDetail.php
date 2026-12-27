<?php

namespace App\Modules\Payroll\Livewire\Weeks;

use App\Modules\Payroll\Enums\ExpenseCategory;
use App\Modules\Payroll\Enums\PayrollEntryType;
use App\Modules\Payroll\Enums\PayrollPaymentMethod;
use App\Modules\Payroll\Models\WorkerDayAssignment;
use App\Modules\Payroll\Models\WorkWeek;
use App\Modules\Payroll\Services\PayrollService;
use Carbon\CarbonImmutable;
use DomainException;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detalle de semana')]
class WeekDetail extends Component
{
    #[Locked]
    public int $weekId;

    public string $weekNotes = '';

    public string $selectedWorkerToAdd = '';

    // Modal renglón diario (trabajo o gasto)
    public bool $showItemModal = false;

    #[Locked]
    public ?int $itemEntryId = null;

    #[Locked]
    public ?int $editingItemId = null;

    public string $itemWorkerName = '';

    public string $itemDate = '';

    public string $itemType = 'work';

    public string $itemCategory = 'Materiales';

    public string $itemNotes = '';

    public string $itemAmount = '';

    public bool $itemReceiptPending = false;

    // Modal pagos / abonos de una entrada
    public bool $showPaymentsModal = false;

    #[Locked]
    public ?int $paymentsEntryId = null;

    public string $paymentsWorkerName = '';

    public string $payDate = '';

    public string $payAmount = '';

    public string $payMethod = 'cash';

    public string $payReference = '';

    public string $payNotes = '';

    // Modal editar sueldo base / extra previo / nota de pago
    public bool $showEntryModal = false;

    #[Locked]
    public ?int $editingEntryId = null;

    public string $editingEntryWorkerName = '';

    public string $entryBasePay = '';

    public string $entryLegacyExtraAmount = '';

    public string $entryLegacyExtraNotes = '';

    public string $entryPaymentNotes = '';

    public function mount(WorkWeek $week): void
    {
        $this->weekId = $week->id;
        $this->weekNotes = $week->notes ?? '';
    }

    #[Computed]
    public function week(): WorkWeek
    {
        return app(PayrollService::class)->findWeekWithDetailsOrFail($this->weekId);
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
     * @return array{base_total: float, work_total: float, labor_total: float, expense_total: float, expenses_by_category: array<string, float>, legacy_extra_total: float, total_due: float, total_paid: float, balance: float, pending_receipts: int, paid_count: int, total_count: int}
     */
    #[Computed]
    public function totals(): array
    {
        $baseTotal = 0.0;
        $workTotal = 0.0;
        $expenseTotal = 0.0;
        $expensesByCategory = [];
        $legacyTotal = 0.0;
        $totalDue = 0.0;
        $totalPaid = 0.0;
        $receipts = 0;
        $paidCount = 0;

        foreach ($this->week->entries as $entry) {
            $summary = $entry->summary();
            $baseTotal += $summary['base_pay'];
            $workTotal += $summary['work_total'];
            $expenseTotal += $summary['expense_total'];
            $legacyTotal += $summary['legacy_extra'];
            $totalDue += $summary['total_due'];
            $totalPaid += $summary['total_paid'];
            $receipts += $summary['pending_receipts'];

            foreach ($summary['expenses_by_category'] as $category => $amount) {
                $expensesByCategory[$category] = ($expensesByCategory[$category] ?? 0.0) + $amount;
            }

            if ($summary['status']->value === 'paid') {
                $paidCount++;
            }
        }

        $expensesByCategory = array_map(fn (float $sum) => round($sum, 2), $expensesByCategory);
        arsort($expensesByCategory);

        return [
            'base_total' => round($baseTotal, 2),
            'work_total' => round($workTotal, 2),
            'labor_total' => round($baseTotal + $workTotal, 2),
            'expense_total' => round($expenseTotal, 2),
            'expenses_by_category' => $expensesByCategory,
            'legacy_extra_total' => round($legacyTotal, 2),
            'total_due' => round($totalDue, 2),
            'total_paid' => round($totalPaid, 2),
            'balance' => round($totalDue - $totalPaid, 2),
            'pending_receipts' => $receipts,
            'paid_count' => $paidCount,
            'total_count' => $this->week->entries->count(),
        ];
    }

    #[Computed]
    public function activePaymentEntry()
    {
        if (! $this->paymentsEntryId) {
            return null;
        }

        return $this->week->entries->firstWhere('id', $this->paymentsEntryId);
    }

    // --- Semana ---

    public function updateWeekNotes(PayrollService $service): void
    {
        $this->validate([
            'weekNotes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $service->updateWeekNotes($this->weekId, $this->weekNotes);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->week);
        Flux::toast(variant: 'success', text: 'Notas de la semana actualizadas.');
    }

    public function closeWeek(PayrollService $service): void
    {
        $service->closeWeek($this->weekId);
        unset($this->week);
        Flux::toast(variant: 'success', text: 'Semana cerrada (solo lectura).');
    }

    public function reopenWeek(PayrollService $service): void
    {
        $service->reopenWeek($this->weekId);
        unset($this->week);
        Flux::toast(variant: 'success', text: 'Semana reabierta.');
    }

    public function deleteWeek(PayrollService $service): void
    {
        $service->deleteWeek($this->weekId);
        Flux::toast(variant: 'success', text: 'Semana eliminada.');
        $this->redirect(route('payroll.weeks'), navigate: true);
    }

    public function addWorker(PayrollService $service): void
    {
        if ($this->selectedWorkerToAdd === '') {
            return;
        }

        try {
            $service->addWorkerToWeek($this->weekId, (int) $this->selectedWorkerToAdd);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $this->selectedWorkerToAdd = '';
        $this->refreshWeek();
        Flux::toast(variant: 'success', text: 'Trabajador agregado a la semana.');
    }

    public function removeWorker(int $entryId, PayrollService $service): void
    {
        try {
            $service->removeEntry($this->weekId, $entryId);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $this->refreshWeek();
        Flux::toast(variant: 'success', text: 'Trabajador quitado de la semana.');
    }

    // --- Editar sueldo base / nota de la fila ---

    public function openEditEntryModal(int $entryId): void
    {
        if ($this->week->is_closed) {
            return;
        }

        $entry = $this->week->entries->firstWhere('id', $entryId);
        if (! $entry) {
            return;
        }

        $this->editingEntryId = $entry->id;
        $this->editingEntryWorkerName = $entry->worker->name;
        $this->entryBasePay = $entry->base_pay !== null ? (string) $entry->base_pay : '';
        $this->entryLegacyExtraAmount = $entry->extra_amount !== null ? (string) $entry->extra_amount : '';
        $this->entryLegacyExtraNotes = $entry->extra_notes ?? '';
        $this->entryPaymentNotes = $entry->payment_notes ?? '';
        $this->resetValidation();
        $this->showEntryModal = true;
    }

    public function saveEntryDetails(PayrollService $service): void
    {
        if (! $this->editingEntryId) {
            return;
        }

        $this->validate([
            'entryBasePay' => ['nullable', 'numeric', 'min:0'],
            'entryLegacyExtraAmount' => ['nullable', 'numeric', 'min:0'],
            'entryLegacyExtraNotes' => ['nullable', 'string', 'max:1000'],
            'entryPaymentNotes' => ['nullable', 'string', 'max:255'],
        ], [
            'entryBasePay.numeric' => 'El sueldo base debe ser un número.',
            'entryBasePay.min' => 'El sueldo base no puede ser negativo.',
            'entryLegacyExtraAmount.numeric' => 'El extra debe ser un número.',
        ]);

        try {
            $service->updateEntryBasePay($this->weekId, $this->editingEntryId, $this->entryBasePay, $this->entryPaymentNotes);
            $service->updateEntryLegacyExtra($this->weekId, $this->editingEntryId, $this->entryLegacyExtraAmount, $this->entryLegacyExtraNotes);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $this->showEntryModal = false;
        $this->editingEntryId = null;
        $this->refreshWeek();
        Flux::toast(variant: 'success', text: 'Resumen semanal actualizado.');
    }

    // --- Renglones diarios (Jornada o Gasto) ---

    public function openAddItemModal(int $entryId, string $workDate): void
    {
        if ($this->week->is_closed) {
            return;
        }

        $entry = $this->week->entries->firstWhere('id', $entryId);
        if (! $entry) {
            return;
        }

        $this->editingItemId = null;
        $this->itemEntryId = $entry->id;
        $this->itemWorkerName = $entry->worker->name;
        $this->itemDate = $workDate;
        $this->itemType = PayrollEntryType::Work->value;
        $this->itemCategory = ExpenseCategory::Materials->value;
        $this->itemNotes = '';
        $this->itemAmount = '';
        $this->itemReceiptPending = false;
        $this->resetValidation();
        $this->showItemModal = true;
    }

    public function openEditItemModal(int $entryId, int $itemId): void
    {
        if ($this->week->is_closed) {
            return;
        }

        $entry = $this->week->entries->firstWhere('id', $entryId);
        if (! $entry) {
            return;
        }

        $item = WorkerDayAssignment::query()->where('worker_week_entry_id', $entry->id)->findOrFail($itemId);

        $this->editingItemId = $item->id;
        $this->itemEntryId = $entry->id;
        $this->itemWorkerName = $entry->worker->name;
        $this->itemDate = $item->work_date->format('Y-m-d');
        $this->itemType = $item->entry_type->value;
        $this->itemCategory = $item->category ?: ExpenseCategory::Materials->value;
        $this->itemNotes = $item->assignment_notes ?? '';
        $this->itemAmount = $item->amount !== null ? (string) $item->amount : '';
        $this->itemReceiptPending = $item->receipt_pending;
        $this->resetValidation();
        $this->showItemModal = true;
    }

    public function saveItem(PayrollService $service): void
    {
        if (! $this->itemEntryId) {
            return;
        }

        $validated = $this->validate([
            'itemDate' => ['required', 'date_format:Y-m-d'],
            'itemType' => ['required', Rule::in(PayrollEntryType::values())],
            'itemCategory' => ['nullable', Rule::in(ExpenseCategory::values())],
            'itemNotes' => ['nullable', 'string', 'max:255'],
            'itemAmount' => ['nullable', 'numeric', 'min:0'],
            'itemReceiptPending' => ['boolean'],
        ], [
            'itemAmount.numeric' => 'El monto debe ser un número.',
            'itemAmount.min' => 'El monto no puede ser negativo.',
        ]);

        $date = CarbonImmutable::createFromFormat('Y-m-d', $validated['itemDate'])->startOfDay();
        if ($date->lt($this->week->start_date->startOfDay()) || $date->gt($this->week->end_date->startOfDay())) {
            $this->addError('itemDate', 'La fecha debe estar dentro de esta semana.');

            return;
        }

        try {
            $service->saveDayItem($this->weekId, $this->itemEntryId, [
                'work_date' => $validated['itemDate'],
                'entry_type' => $validated['itemType'],
                'category' => $validated['itemCategory'] ?? null,
                'assignment_notes' => $validated['itemNotes'] ?? '',
                'amount' => $validated['itemAmount'] ?? '',
                'receipt_pending' => $validated['itemReceiptPending'],
            ], $this->editingItemId);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $isEdit = $this->editingItemId !== null;
        $this->showItemModal = false;
        $this->editingItemId = null;
        $this->refreshWeek();
        Flux::toast(variant: 'success', text: $isEdit ? 'Registro actualizado.' : 'Registro agregado.');
    }

    public function toggleReceiptPending(int $entryId, int $itemId, PayrollService $service): void
    {
        try {
            $service->toggleReceiptPending($this->weekId, $entryId, $itemId);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $this->refreshWeek();
    }

    public function deleteItem(int $entryId, int $itemId, PayrollService $service): void
    {
        try {
            $service->deleteDayItem($this->weekId, $entryId, $itemId);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $this->refreshWeek();
        Flux::toast(variant: 'success', text: 'Registro eliminado.');
    }

    // --- Pagos / Abonos ---

    public function openPaymentsModal(int $entryId): void
    {
        $entry = $this->week->entries->firstWhere('id', $entryId);
        if (! $entry) {
            return;
        }

        $summary = $entry->summary();
        $this->paymentsEntryId = $entry->id;
        $this->paymentsWorkerName = $entry->worker->name;
        $this->payDate = now()->format('Y-m-d');
        $this->payAmount = $summary['balance'] > 0 ? number_format($summary['balance'], 2, '.', '') : '';
        $this->payMethod = PayrollPaymentMethod::Cash->value;
        $this->payReference = '';
        $this->payNotes = '';
        $this->resetValidation();
        $this->showPaymentsModal = true;
    }

    public function addPayment(PayrollService $service): void
    {
        if (! $this->paymentsEntryId) {
            return;
        }

        $validated = $this->validate([
            'payDate' => ['required', 'date'],
            'payAmount' => ['required', 'numeric', 'gt:0'],
            'payMethod' => ['required', Rule::in(PayrollPaymentMethod::values())],
            'payReference' => ['nullable', 'string', 'max:500'],
            'payNotes' => ['nullable', 'string', 'max:500'],
        ], [
            'payDate.required' => 'La fecha es obligatoria.',
            'payAmount.required' => 'El monto es obligatorio.',
            'payAmount.gt' => 'El monto debe ser mayor a cero.',
        ]);

        try {
            $service->addPayment($this->paymentsEntryId, [
                'payment_date' => $validated['payDate'],
                'amount' => $validated['payAmount'],
                'method' => $validated['payMethod'],
                'reference' => $validated['payReference'] ?? '',
                'notes' => $validated['payNotes'] ?? '',
            ], $this->weekId);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $this->payReference = '';
        $this->payNotes = '';
        $this->refreshWeek();
        $entry = $this->week->entries->firstWhere('id', $this->paymentsEntryId);
        $remaining = $entry ? max(0.0, $entry->summary()['balance']) : 0.0;
        $this->payAmount = $remaining > 0 ? number_format($remaining, 2, '.', '') : '';
        Flux::toast(variant: 'success', text: 'Pago registrado.');
    }

    public function deletePayment(int $paymentId, PayrollService $service): void
    {
        if (! $this->paymentsEntryId) {
            return;
        }

        try {
            $service->deletePayment($this->weekId, $this->paymentsEntryId, $paymentId);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $this->refreshWeek();
        Flux::toast(variant: 'success', text: 'Pago eliminado.');
    }

    protected function refreshWeek(): void
    {
        unset($this->week, $this->totals, $this->availableWorkers, $this->activePaymentEntry);
    }

    public function render()
    {
        return view('payroll::weeks.detail');
    }
}
