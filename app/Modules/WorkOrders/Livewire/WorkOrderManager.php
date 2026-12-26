<?php

namespace App\Modules\WorkOrders\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title("Parker's Job Store")]
class WorkOrderManager extends Component
{
    public function openCreateModal(): void
    {
        $this->dispatch('open-create-modal');
    }

    public function render()
    {
        return view('work-orders::index');
    }
}
