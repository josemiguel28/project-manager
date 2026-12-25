<?php

namespace App\Modules\Projects\Livewire\Forms;

use App\Modules\Projects\Enums\ProjectStatus;
use App\Modules\Projects\Models\Project;
use Illuminate\Validation\Rule;
use Livewire\Form;

class ProjectFormData extends Form
{
    public string $client_id = '';

    public string $name = '';

    public string $client_name = '';

    public string $location = '';

    public string $description = '';

    public string $contract_amount = '';

    public string $estimated_budget = '';

    public string $status = 'active';

    public string $started_at = '';

    public string $estimated_end_at = '';

    public function fillFromModel(Project $project): void
    {
        $this->client_id = $project->client_id !== null ? (string) $project->client_id : '';
        $this->name = $project->name;
        $this->client_name = $project->client_name;
        $this->location = $project->location ?? '';
        $this->description = $project->description ?? '';
        $this->contract_amount = $project->contract_amount !== null ? (string) $project->contract_amount : '';
        $this->estimated_budget = $project->estimated_budget !== null ? (string) $project->estimated_budget : '';
        $this->status = $project->status->value;
        $this->started_at = $project->started_at?->format('Y-m-d') ?? '';
        $this->estimated_end_at = $project->estimated_end_at?->format('Y-m-d') ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:150'],
            'client_name' => ['required_without:client_id', 'nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'contract_amount' => ['nullable', 'numeric', 'min:0'],
            'estimated_budget' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(ProjectStatus::values())],
            'started_at' => ['nullable', 'date'],
            'estimated_end_at' => ['nullable', 'date', Rule::when($this->started_at !== '', ['after_or_equal:started_at'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.exists' => 'El cliente seleccionado no es válido.',
            'name.required' => 'El nombre del proyecto es obligatorio.',
            'client_name.required_without' => 'Selecciona un cliente o ingresa su nombre.',
            'contract_amount.numeric' => 'El monto del contrato debe ser un número.',
            'contract_amount.min' => 'El monto no puede ser negativo.',
            'estimated_budget.numeric' => 'El presupuesto estimado debe ser un número.',
            'estimated_budget.min' => 'El presupuesto no puede ser negativo.',
            'estimated_end_at.after_or_equal' => 'La fecha estimada de fin no puede ser anterior al inicio.',
        ];
    }
}
