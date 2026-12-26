<?php

namespace App\Modules\Payroll\Livewire\Workers;

use App\Modules\Payroll\Services\PayrollService;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class WorkerTable extends Component
{
    /**
     * @return array<int, array<string, mixed>>
     */
    #[Computed]
    public function workers(): array
    {
        return app(PayrollService::class)->getWorkersWithBalances();
    }

    public function openEditModal(int $id): void
    {
        $this->dispatch('open-worker-edit-modal', id: $id);
    }

    public function toggleActive(int $id, PayrollService $service): void
    {
        $service->toggleWorkerActive($id);
        unset($this->workers);
        Flux::toast(variant: 'success', text: 'Estado del trabajador actualizado.');
    }

    #[On('worker-saved')]
    public function refresh(): void
    {
        unset($this->workers);
    }

    public function render()
    {
        return view('payroll::workers.table');
    }
}
