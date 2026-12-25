<?php

namespace App\Modules\WorkOrders\Livewire;

use App\Modules\WorkOrders\Services\WorkOrderService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class WorkOrderStats extends Component
{
    /**
     * @return array{total_billed_month: float, total_billed_year: float, completed_this_month: int, pending_count: int}
     */
    #[Computed]
    public function metrics(): array
    {
        return app(WorkOrderService::class)->stats();
    }

    #[On('work-order-saved')]
    #[On('work-order-deleted')]
    #[On('work-order-status-changed')]
    public function refresh(): void
    {
        unset($this->metrics);
    }

    public function render()
    {
        return view('work-orders::stats');
    }
}
