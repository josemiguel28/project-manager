<?php

namespace App\Modules\Payroll\Livewire\Weeks;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Semanas')]
class WeekManager extends Component
{
    public function openCreateModal(): void
    {
        $this->dispatch('open-week-create-modal');
    }

    public function render()
    {
        return view('payroll::weeks.index');
    }
}
