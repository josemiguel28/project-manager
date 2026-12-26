<?php

namespace App\Modules\Dashboard\Livewire;

use App\Modules\Payroll\Services\PayrollService;
use App\Modules\Projects\Services\ProjectService;
use App\Modules\WorkOrders\Services\WorkOrderService;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Inicio')]
class DashboardIndex extends Component
{
    /**
     * @return array{
     *   work_orders: array{total_billed_month: float, total_billed_year: float, completed_this_month: int, pending_count: int},
     *   projects: array{active_count: int, completed_count: int, total_contract: float, total_collected: float, total_expenses: float, pending_to_collect: float},
     *   payroll: array{total_owed: float, workers_owed: int, weeks_owed: int, pending_receipts: int, total_advance: float},
     *   payables_preview: list<array<string, mixed>>,
     *   active_jobs: Collection,
     *   active_projects: Collection
     * }
     */
    #[Computed]
    public function data(): array
    {
        $workOrderService = app(WorkOrderService::class);
        $projectService = app(ProjectService::class);
        $payrollService = app(PayrollService::class);

        $projectsSummary = $projectService->indexSummary();
        $projectsSummary['pending_to_collect'] = max(0.0, round($projectsSummary['total_contract'] - $projectsSummary['total_collected'], 2));

        $payables = $payrollService->getPayablesOverview('owed');

        return [
            'work_orders' => $workOrderService->stats(),
            'projects' => $projectsSummary,
            'payroll' => $payables['summary'],
            'payables_preview' => array_slice($payables['rows'], 0, 5),
            'active_jobs' => $workOrderService->getActivePreview(5),
            'active_projects' => $projectService->getActivePreview(4),
        ];
    }

    public function render()
    {
        return view('dashboard::index');
    }
}
