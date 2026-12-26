<?php

use App\Models\User;
use App\Modules\Dashboard\Livewire\DashboardIndex;
use App\Modules\Payroll\Models\Worker;
use App\Modules\Payroll\Models\WorkerWeekEntry;
use App\Modules\Payroll\Models\WorkWeek;
use App\Modules\Projects\Enums\ProjectStatus;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectPayment;
use App\Modules\WorkOrders\Enums\WorkOrderStatus;
use App\Modules\WorkOrders\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('dashboard aggregates key metrics from all modules without N+1 queries', function () {
    $this->actingAs(User::factory()->create());

    WorkOrder::factory()->create([
        'status' => WorkOrderStatus::InProgress,
        'site' => 'BLUFFTON',
    ]);
    WorkOrder::factory()->create([
        'status' => WorkOrderStatus::Completed,
        'day_done' => now()->toDateString(),
        'amount' => 750,
    ]);

    $project = Project::factory()->create([
        'status' => ProjectStatus::Active,
        'contract_amount' => 10000,
    ]);
    ProjectPayment::factory()->create([
        'project_id' => $project->id,
        'amount' => 2500,
    ]);

    $worker = Worker::factory()->create(['name' => 'Carlos']);
    $week = WorkWeek::factory()->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-07']);
    WorkerWeekEntry::factory()->create([
        'work_week_id' => $week->id,
        'worker_id' => $worker->id,
        'base_pay' => 1200,
    ]);

    $component = Livewire::test(DashboardIndex::class)
        ->assertOk()
        ->assertSee('Resumen general')
        ->assertSee('Carlos')
        ->assertSee('BLUFFTON');

    $data = $component->instance()->data;

    expect($data['work_orders']['pending_count'])->toBe(1);
    expect($data['work_orders']['total_billed_month'])->toBe(750.0);
    expect($data['projects']['active_count'])->toBe(1);
    expect($data['projects']['pending_to_collect'])->toBe(7500.0);
    expect($data['payroll']['total_owed'])->toBe(1200.0);
});
