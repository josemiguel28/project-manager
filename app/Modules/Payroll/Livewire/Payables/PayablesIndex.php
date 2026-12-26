<?php

namespace App\Modules\Payroll\Livewire\Payables;

use App\Modules\Payroll\Enums\PayrollPaymentMethod;
use App\Modules\Payroll\Services\PayrollService;
use DomainException;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Por pagar')]
class PayablesIndex extends Component
{
    public string $filter = 'owed';

    public bool $showPayModal = false;

    #[Locked]
    public ?int $payEntryId = null;

    public string $payWorkerName = '';

    public string $payWeekLabel = '';

    public float $payBalance = 0.0;

    public string $payDate = '';

    public string $payAmount = '';

    public string $payMethod = 'cash';

    public string $payReference = '';

    public string $payNotes = '';

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function overview(): array
    {
        return app(PayrollService::class)->getPayablesOverview($this->filter);
    }

    public function openPayModal(int $entryId, string $workerName, string $weekLabel, float $balance): void
    {
        $this->payEntryId = $entryId;
        $this->payWorkerName = $workerName;
        $this->payWeekLabel = $weekLabel;
        $this->payBalance = max(0.0, $balance);
        $this->payDate = now()->format('Y-m-d');
        $this->payAmount = number_format($this->payBalance, 2, '.', '');
        $this->payMethod = PayrollPaymentMethod::Cash->value;
        $this->payReference = '';
        $this->payNotes = '';
        $this->resetValidation();
        $this->showPayModal = true;
    }

    public function submitPayment(PayrollService $service): void
    {
        if (! $this->payEntryId) {
            return;
        }

        $validated = $this->validate([
            'payDate' => ['required', 'date'],
            'payAmount' => ['required', 'numeric', 'gt:0'],
            'payMethod' => ['required', Rule::in(PayrollPaymentMethod::values())],
            'payReference' => ['nullable', 'string', 'max:500'],
            'payNotes' => ['nullable', 'string', 'max:500'],
        ], [
            'payDate.required' => 'La fecha del pago es obligatoria.',
            'payAmount.required' => 'El monto es obligatorio.',
            'payAmount.gt' => 'El monto debe ser mayor a cero.',
        ]);

        try {
            $service->addPayment($this->payEntryId, [
                'payment_date' => $validated['payDate'],
                'amount' => $validated['payAmount'],
                'method' => $validated['payMethod'],
                'reference' => $validated['payReference'] ?? '',
                'notes' => $validated['payNotes'] ?? '',
            ]);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $this->showPayModal = false;
        $this->payEntryId = null;
        unset($this->overview);
        Flux::toast(variant: 'success', text: 'Pago registrado correctamente.');
    }

    public function render()
    {
        return view('payroll::payables.index');
    }
}
