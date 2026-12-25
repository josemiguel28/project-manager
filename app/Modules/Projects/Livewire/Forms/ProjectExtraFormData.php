<?php

namespace App\Modules\Projects\Livewire\Forms;

use App\Modules\Projects\Models\ProjectExtra;
use Livewire\Form;

class ProjectExtraFormData extends Form
{
    public string $extra_date = '';

    public string $description = '';

    public string $amount = '';

    public bool $is_approved = true;

    public string $notes = '';

    public function resetForCreate(): void
    {
        $this->reset();
        $this->extra_date = now()->format('Y-m-d');
        $this->is_approved = true;
    }

    public function fillFromModel(ProjectExtra $extra): void
    {
        $this->extra_date = $extra->extra_date->format('Y-m-d');
        $this->description = $extra->description;
        $this->amount = (string) $extra->amount;
        $this->is_approved = $extra->is_approved;
        $this->notes = $extra->notes ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'extra_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'is_approved' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'extra_date.required' => 'La fecha es obligatoria.',
            'description.required' => 'La descripción es obligatoria.',
            'amount.required' => 'El monto es obligatorio.',
            'amount.gt' => 'El monto debe ser mayor a cero.',
        ];
    }
}
