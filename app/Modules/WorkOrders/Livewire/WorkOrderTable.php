<?php

namespace App\Modules\WorkOrders\Livewire;

use App\Modules\WorkOrders\Enums\WorkOrderStatus;
use App\Modules\WorkOrders\Services\WorkOrderService;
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

    public ?int $openStatusMenu = null;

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

    public function toggleStatusMenu(int $id): void
    {
        $this->openStatusMenu = $this->openStatusMenu === $id ? null : $id;
    }

    public function quickChangeStatus(int $id, string $status, WorkOrderService $service): void
    {
        $parsed = WorkOrderStatus::tryFrom($status);

        if (! $parsed) {
            return;
        }

        $service->quickChangeStatus($id, $parsed);
        $this->openStatusMenu = null;
        unset($this->workOrders);
        $this->dispatch('work-order-status-changed');
    }

    public function openEditModal(int $id): void
    {
        $this->openStatusMenu = null;
        $this->dispatch('open-edit-modal', id: $id);
    }

    public function delete(int $id, WorkOrderService $service): void
    {
        $service->delete($id);
        $this->openStatusMenu = null;
        unset($this->workOrders);
        $this->dispatch('work-order-deleted');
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
