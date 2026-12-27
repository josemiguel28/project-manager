<?php

namespace App\Modules\Payroll\Livewire\Weeks;

use App\Modules\Payroll\Models\WorkWeek;
use App\Modules\Payroll\Services\PayrollService;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class WeekList extends Component
{
    /**
     * @return array<string, array{label: string, total_due: float, total_paid: float, balance: float, labor_total: float, expense_total: float, legacy_extra_total: float, expenses_by_category: array<string, float>, pending_count: int, pending_receipts: int, weeks: list<array{week: WorkWeek, total_due: float, total_paid: float, balance: float, labor_total: float, expense_total: float, legacy_extra_total: float, expenses_by_category: array<string, float>, paid_count: int, worker_count: int, pending_receipts: int}>}>
     */
    #[Computed]
    public function groupedWeeks(): array
    {
        return app(PayrollService::class)->getGroupedWeeks();
    }

    #[On('week-saved')]
    public function refresh(): void
    {
        unset($this->groupedWeeks);
    }

    public function deleteWeek(int $id, PayrollService $service): void
    {
        $service->deleteWeek($id);
        unset($this->groupedWeeks);
        Flux::toast(variant: 'success', text: 'Semana eliminada.');
    }

    public function render()
    {
        return view('payroll::weeks.list');
    }
}
