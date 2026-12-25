<?php

namespace App\Modules\Projects\Livewire\Forms;

use App\Modules\Projects\Enums\ProjectExpenseCategory;
use App\Modules\Projects\Models\ProjectExpense;
use Illuminate\Validation\Rule;
use Livewire\Form;

class ProjectExpenseFormData extends Form
{
    public string $expense_date = '';

    public string $category = 'Materiales';

    public string $description = '';

    public string $amount = '';

    public string $reference = '';

    public string $notes = '';

    public function resetForCreate(): void
    {
        $this->reset();
        $this->expense_date = now()->format('Y-m-d');
        $this->category = ProjectExpenseCategory::Materials->value;
    }

    public function fillFromModel(ProjectExpense $expense): void
    {
        $this->expense_date = $expense->expense_date->format('Y-m-d');
        $this->category = $expense->category->value;
        $this->description = $expense->description;
        $this->amount = (string) $expense->amount;
        $this->reference = $expense->reference ?? '';
        $this->notes = $expense->notes ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'expense_date' => ['required', 'date'],
            'category' => ['required', Rule::in(ProjectExpenseCategory::values())],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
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
            'expense_date.required' => 'La fecha es obligatoria.',
            'description.required' => 'La descripción es obligatoria.',
            'amount.required' => 'El monto es obligatorio.',
            'amount.gt' => 'El monto debe ser mayor a cero.',
        ];
    }
}
