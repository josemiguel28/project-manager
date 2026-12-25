<?php

namespace App\Modules\WorkOrders\Livewire;

use App\Modules\WorkOrders\Livewire\Forms\WorkOrderFormData;
use App\Modules\WorkOrders\Services\WorkOrderService;
use Flux\Flux;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class WorkOrderForm extends Component
{
    public bool $showModal = false;

    #[Locked]
    public ?int $editingId = null;

    public WorkOrderFormData $form;

    #[On('open-create-modal')]
    public function openCreate(): void
    {
        $this->form->reset();
        $this->resetValidation();
        $this->editingId = null;
        $this->showModal = true;
    }

    #[On('open-edit-modal')]
    public function openEdit(int $id, WorkOrderService $service): void
    {
        $this->resetValidation();
        $this->editingId = $id;
        $this->form->fillFromModel($service->findOrFail($id));
        $this->showModal = true;
    }

    public function save(WorkOrderService $service): void
    {
        $validated = $this->form->validate(
            $this->form->rulesFor($this->editingId),
            $this->form->validationMessages(),
        );

        $isEdit = $this->editingId !== null;
        $service->save($validated, $this->editingId);

        $this->showModal = false;
        $this->form->reset();
        $this->resetValidation();
        $this->dispatch('work-order-saved');
        Flux::toast(variant: 'success', text: $isEdit ? 'Job actualizado.' : 'Job creado.');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->form->reset();
        $this->resetValidation();
    }

    public function render()
    {
        return view('work-orders::form');
    }
}
