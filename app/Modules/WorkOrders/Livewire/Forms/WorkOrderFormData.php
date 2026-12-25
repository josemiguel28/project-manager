<?php

namespace App\Modules\WorkOrders\Livewire\Forms;

use App\Modules\WorkOrders\Enums\WorkOrderStatus;
use App\Modules\WorkOrders\Models\WorkOrder;
use Illuminate\Validation\Rule;
use Livewire\Form;

class WorkOrderFormData extends Form
{
    public string $store_number = '';

    public string $site = '';

    public string $service_description = '';

    public string $work_order_id = '';

    public string $gmail_link = '';

    public string $date_started = '';

    public string $day_done = '';

    public string $assigned_name = '';

    public string $amount = '';

    public string $invoice_number = '';

    public string $invoice_link = '';

    public string $notes = '';

    public string $status = 'pending';

    public function fillFromModel(WorkOrder $workOrder): void
    {
        $this->store_number = $workOrder->store_number;
        $this->site = $workOrder->site;
        $this->service_description = $workOrder->service_description;
        $this->work_order_id = $workOrder->work_order_id;
        $this->gmail_link = $workOrder->gmail_link ?? '';
        $this->date_started = $workOrder->date_started?->format('Y-m-d') ?? '';
        $this->day_done = $workOrder->day_done?->format('Y-m-d') ?? '';
        $this->assigned_name = $workOrder->assigned_name ?? '';
        $this->amount = $workOrder->amount !== null ? (string) $workOrder->amount : '';
        $this->invoice_number = $workOrder->invoice_number ?? '';
        $this->invoice_link = $workOrder->invoice_link ?? '';
        $this->notes = $workOrder->notes ?? '';
        $this->status = $workOrder->status->value;
    }

    /**
     * @return array<string, mixed>
     */
    public function rulesFor(?int $editingId): array
    {
        return [
            'store_number' => ['required', 'string', 'max:20'],
            'site' => ['required', 'string', 'max:100'],
            'service_description' => ['required', 'string', 'max:255'],
            'work_order_id' => [
                'required',
                'string',
                'max:50',
                Rule::unique('work_orders', 'work_order_id')->ignore($editingId),
            ],
            'gmail_link' => ['nullable', 'url', 'starts_with:https://'],
            'date_started' => ['nullable', 'date'],
            'day_done' => ['nullable', 'date', Rule::when($this->date_started !== '', ['after_or_equal:date_started'])],
            'assigned_name' => ['nullable', 'string', 'max:100'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'invoice_number' => ['nullable', 'string', 'max:50'],
            'invoice_link' => ['nullable', 'url', 'starts_with:https://'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', Rule::in(WorkOrderStatus::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validationMessages(): array
    {
        return [
            'store_number.required' => 'El número de tienda es obligatorio.',
            'site.required' => 'El sitio es obligatorio.',
            'service_description.required' => 'La descripción del servicio es obligatoria.',
            'work_order_id.required' => 'El Work Order ID es obligatorio.',
            'work_order_id.unique' => 'Este Work Order ID ya existe.',
            'gmail_link.url' => 'El link de Gmail debe ser una URL válida.',
            'gmail_link.starts_with' => 'El link de Gmail debe comenzar con https://.',
            'invoice_link.url' => 'El link del invoice debe ser una URL válida.',
            'invoice_link.starts_with' => 'El link del invoice debe comenzar con https://.',
            'amount.numeric' => 'El monto debe ser un número.',
            'amount.min' => 'El monto no puede ser negativo.',
            'date_started.date' => 'La fecha de inicio no es válida.',
            'day_done.date' => 'La fecha de finalización no es válida.',
            'day_done.after_or_equal' => 'La fecha de finalización no puede ser anterior a la fecha de inicio.',
            'status.required' => 'El estado es obligatorio.',
        ];
    }
}
