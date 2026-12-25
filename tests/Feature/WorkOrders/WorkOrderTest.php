<?php

use App\Models\User;
use App\Modules\WorkOrders\Enums\WorkOrderStatus;
use App\Modules\WorkOrders\Livewire\WorkOrderForm;
use App\Modules\WorkOrders\Livewire\WorkOrderStats;
use App\Modules\WorkOrders\Livewire\WorkOrderTable;
use App\Modules\WorkOrders\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('work orders page can be rendered and paginates results', function () {
    WorkOrder::factory(30)->create(['status' => WorkOrderStatus::Pending]);

    $this->get(route('parkers.store'))->assertOk();

    $component = Livewire::test(WorkOrderTable::class);

    expect($component->instance()->workOrders)->toHaveCount(25);
});

test('can search work orders by description and invoice number', function () {
    WorkOrder::factory()->create([
        'status' => WorkOrderStatus::Pending,
        'service_description' => 'Reparación de compresor central',
        'invoice_number' => 'INV-9988',
    ]);
    WorkOrder::factory()->create([
        'status' => WorkOrderStatus::Pending,
        'service_description' => 'Pintura de fachada',
        'invoice_number' => 'INV-1122',
    ]);

    $byDesc = Livewire::test(WorkOrderTable::class)
        ->set('search', 'compresor');

    expect($byDesc->instance()->workOrders)->toHaveCount(1);

    $byInvoice = Livewire::test(WorkOrderTable::class)
        ->set('search', 'INV-9988');

    expect($byInvoice->instance()->workOrders)->toHaveCount(1);
});

test('can create and update a work order via form object', function () {
    Livewire::test(WorkOrderForm::class)
        ->dispatch('open-create-modal')
        ->set('form.store_number', '033')
        ->set('form.site', 'bluffton')
        ->set('form.service_description', 'AC maintenance')
        ->set('form.work_order_id', 'wot001')
        ->set('form.date_started', '2026-12-01')
        ->set('form.day_done', '2026-12-02')
        ->set('form.amount', '450.50')
        ->set('form.status', 'completed')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('work-order-saved');

    $wo = WorkOrder::firstOrFail();
    expect($wo->site)->toBe('BLUFFTON');
    expect($wo->work_order_id)->toBe('WOT001');
    expect($wo->status)->toBe(WorkOrderStatus::Completed);

    Livewire::test(WorkOrderForm::class)
        ->dispatch('open-edit-modal', id: $wo->id)
        ->set('form.site', 'okatie')
        ->call('save')
        ->assertHasNoErrors();

    expect($wo->refresh()->site)->toBe('OKATIE');
});

test('validates day_done is not before date_started', function () {
    Livewire::test(WorkOrderForm::class)
        ->dispatch('open-create-modal')
        ->set('form.store_number', '010')
        ->set('form.site', 'SAVANNAH')
        ->set('form.service_description', 'Roof check')
        ->set('form.work_order_id', 'WOT999')
        ->set('form.date_started', '2026-12-10')
        ->set('form.day_done', '2026-12-05')
        ->call('save')
        ->assertHasErrors(['form.day_done']);
});

test('quickChangeStatus ignores invalid status and sets day_done on completion', function () {
    $wo = WorkOrder::factory()->create([
        'status' => WorkOrderStatus::Pending,
        'day_done' => null,
    ]);

    Livewire::test(WorkOrderTable::class)
        ->call('quickChangeStatus', $wo->id, 'hacked_status');

    expect($wo->refresh()->status)->toBe(WorkOrderStatus::Pending);

    Livewire::test(WorkOrderTable::class)
        ->call('quickChangeStatus', $wo->id, 'completed');

    $wo->refresh();
    expect($wo->status)->toBe(WorkOrderStatus::Completed);
    expect($wo->day_done)->not->toBeNull();
});

test('work order stats computes month, year, completed and pending counts', function () {
    WorkOrder::factory()->create([
        'status' => WorkOrderStatus::Completed,
        'day_done' => now()->toDateString(),
        'amount' => 500.00,
    ]);
    WorkOrder::factory()->create([
        'status' => WorkOrderStatus::Completed,
        'day_done' => now()->startOfYear()->subYear()->toDateString(),
        'amount' => 999.00,
    ]);
    WorkOrder::factory()->create([
        'status' => WorkOrderStatus::InProgress,
        'day_done' => null,
        'amount' => 200.00,
    ]);

    $metrics = Livewire::test(WorkOrderStats::class)->instance()->metrics;

    expect($metrics['total_billed_month'])->toBe(500.0);
    expect($metrics['total_billed_year'])->toBe(500.0);
    expect($metrics['completed_this_month'])->toBe(1);
    expect($metrics['pending_count'])->toBe(1);
});

test('work order can be deleted from table', function () {
    $wo = WorkOrder::factory()->create(['status' => WorkOrderStatus::Pending]);

    Livewire::test(WorkOrderTable::class)
        ->call('delete', $wo->id)
        ->assertDispatched('work-order-deleted');

    expect(WorkOrder::find($wo->id))->toBeNull();
});
