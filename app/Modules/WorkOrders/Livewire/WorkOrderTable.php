<?php

namespace App\Modules\WorkOrders\Livewire;

use App\Modules\WorkOrders\Enums\WorkOrderStatus;
use App\Modules\WorkOrders\Services\WorkOrderService;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class WorkOrderTable extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'pending';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function workOrders(): LengthAwarePaginator
    {
        return app(WorkOrderService::class)->getFiltered($this->search, $this->statusFilter);
    }

    public function quickChangeStatus(int $id, string $status, WorkOrderService $service): void
    {
        $parsed = WorkOrderStatus::tryFrom($status);

        if (! $parsed) {
            return;
        }

        $service->quickChangeStatus($id, $parsed);
        unset($this->workOrders);
        $this->dispatch('work-order-status-changed');
        Flux::toast(variant: 'success', text: 'Estado actualizado a '.$parsed->label().'.');
    }

    public function openEditModal(int $id): void
    {
        $this->dispatch('open-edit-modal', id: $id);
    }

    public function delete(int $id, WorkOrderService $service): void
    {
        $service->delete($id);
        unset($this->workOrders);
        $this->dispatch('work-order-deleted');
        Flux::toast(variant: 'success', text: 'Job eliminado.');
    }

    #[On('work-order-saved')]
    public function refreshTable(): void
    {
        unset($this->workOrders);
    }

    public function render()
    {
        return view('work-orders::table');
    }
}
