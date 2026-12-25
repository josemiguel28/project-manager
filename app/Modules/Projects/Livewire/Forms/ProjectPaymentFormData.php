<?php

namespace App\Modules\Projects\Livewire\Forms;

use App\Modules\Projects\Enums\ProjectPaymentMethod;
use App\Modules\Projects\Models\ProjectPayment;
use Illuminate\Validation\Rule;
use Livewire\Form;

class ProjectPaymentFormData extends Form
{
    public string $payment_date = '';

    public string $concept = '';

    public string $amount = '';

    public string $method = 'transfer';

    public string $reference = '';

    public string $notes = '';

    public function resetForCreate(): void
    {
        $this->reset();
        $this->payment_date = now()->format('Y-m-d');
        $this->method = ProjectPaymentMethod::Transfer->value;
    }

    public function fillFromModel(ProjectPayment $payment): void
    {
        $this->payment_date = $payment->payment_date->format('Y-m-d');
        $this->concept = $payment->concept;
        $this->amount = (string) $payment->amount;
        $this->method = $payment->method->value;
        $this->reference = $payment->reference ?? '';
        $this->notes = $payment->notes ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payment_date' => ['required', 'date'],
            'concept' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', Rule::in(ProjectPaymentMethod::values())],
            'reference' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_date.required' => 'La fecha es obligatoria.',
            'concept.required' => 'El concepto es obligatorio.',
            'amount.required' => 'El monto es obligatorio.',
            'amount.gt' => 'El monto debe ser mayor a cero.',
        ];
    }
}
