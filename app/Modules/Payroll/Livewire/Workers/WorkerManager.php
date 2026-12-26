<?php

namespace App\Modules\Payroll\Livewire\Workers;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Trabajadores')]
class WorkerManager extends Component
{
    public function openCreateModal(): void
    {
        $this->dispatch('open-worker-create-modal');
    }

    public function render()
    {
        return view('payroll::workers.index');
    }
}
