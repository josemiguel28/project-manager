<?php

use App\Models\User;
use App\Modules\Payroll\Enums\PaymentStatus;
use App\Modules\Payroll\Enums\PayrollEntryType;
use App\Modules\Payroll\Livewire\Payables\PayablesIndex;
use App\Modules\Payroll\Livewire\Weeks\WeekDetail;
use App\Modules\Payroll\Livewire\Weeks\WeekForm;
use App\Modules\Payroll\Livewire\Workers\WorkerDetail;
use App\Modules\Payroll\Models\Worker;
use App\Modules\Payroll\Models\WorkerWeekEntry;
use App\Modules\Payroll\Models\WorkWeek;
use App\Modules\Payroll\Services\PayrollService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('weeks list renders and creates entries for active workers only', function () {
    $active = Worker::factory()->create(['base_weekly_pay' => 1000]);
    Worker::factory()->inactive()->create();

    $this->get(route('payroll.weeks'))->assertOk();
    $this->get(route('payroll.pending'))->assertOk();

    Livewire::test(WeekForm::class)
        ->dispatch('open-week-create-modal')
        ->set('start_date', '2026-12-01')
        ->set('end_date', '2026-12-07')
        ->set('notes', 'Semana prueba')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('week-saved');

    $week = WorkWeek::firstOrFail();
    expect($week->entries)->toHaveCount(1);
    expect($week->entries->first()->worker_id)->toBe($active->id);
    expect((float) $week->entries->first()->base_pay)->toBe(1000.0);
});

test('rejects overlapping weeks and ranges longer than 14 days', function () {
    WorkWeek::factory()->create([
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-07',
    ]);

    Livewire::test(WeekForm::class)
        ->dispatch('open-week-create-modal')
        ->set('start_date', '2026-12-05')
        ->set('end_date', '2026-12-10')
        ->call('save')
        ->assertHasErrors(['start_date']);

    Livewire::test(WeekForm::class)
        ->dispatch('open-week-create-modal')
        ->set('start_date', '2026-12-10')
        ->set('end_date', '2026-12-30')
        ->call('save')
        ->assertHasErrors(['end_date']);
});

test('formats week ranges crossing month and year boundaries', function () {
    $crossMonth = WorkWeek::factory()->create([
        'start_date' => '2026-11-28',
        'end_date' => '2026-12-04',
    ]);

    $crossYear = WorkWeek::factory()->create([
        'start_date' => '2025-12-29',
        'end_date' => '2026-01-04',
    ]);

    expect($crossMonth->formattedRange())->toBe('28 de Noviembre - 4 de Diciembre 2026');
    expect($crossYear->formattedRange())->toBe('29 de Diciembre 2025 - 4 de Enero 2026');
});

test('auto-sums multiple daily work and expense items and calculates balance automatically', function () {
    $week = WorkWeek::factory()->create([
        'start_date' => '2026-12-18',
        'end_date' => '2026-12-25',
    ]);
    $worker = Worker::factory()->create(['base_weekly_pay' => null]);
    $entry = WorkerWeekEntry::factory()->create([
        'work_week_id' => $week->id,
        'worker_id' => $worker->id,
        'base_pay' => null,
    ]);

    Livewire::test(WeekDetail::class, ['week' => $week])
        ->call('openAddItemModal', $entry->id, '2026-12-18')
        ->set('itemType', PayrollEntryType::Work->value)
        ->set('itemNotes', 'Bluffton pintura')
        ->set('itemAmount', '180')
        ->call('saveItem')
        ->assertHasNoErrors()
        ->call('openAddItemModal', $entry->id, '2026-12-18')
        ->set('itemType', PayrollEntryType::Expense->value)
        ->set('itemCategory', 'Materiales')
        ->set('itemNotes', 'Home Depot')
        ->set('itemAmount', '45')
        ->set('itemReceiptPending', true)
        ->call('saveItem')
        ->assertHasNoErrors()
        ->call('openAddItemModal', $entry->id, '2026-12-19')
        ->set('itemType', PayrollEntryType::Work->value)
        ->set('itemNotes', 'Okatie')
        ->set('itemAmount', '175')
        ->call('saveItem')
        ->assertHasNoErrors();

    $entry = $entry->fresh(['dayAssignments', 'payments']);
    $summary = $entry->summary();

    expect($entry->dayAssignments)->toHaveCount(3);
    expect($summary['work_total'])->toBe(355.0);
    expect($summary['expense_total'])->toBe(45.0);
    expect($summary['total_due'])->toBe(400.0);
    expect($summary['total_paid'])->toBe(0.0);
    expect($summary['balance'])->toBe(400.0);
    expect($summary['pending_receipts'])->toBe(1);
    expect($summary['status'])->toBe(PaymentStatus::Pending);

    // Abono parcial la semana siguiente
    Livewire::test(WeekDetail::class, ['week' => $week])
        ->call('openPaymentsModal', $entry->id)
        ->set('payDate', '2026-12-28')
        ->set('payAmount', '150')
        ->set('payMethod', 'cash')
        ->call('addPayment')
        ->assertHasNoErrors();

    $summary = $entry->fresh(['dayAssignments', 'payments'])->summary();
    expect($summary['balance'])->toBe(250.0);
    expect($summary['status'])->toBe(PaymentStatus::Partial);

    // Verificar vista Por pagar
    $payables = Livewire::test(PayablesIndex::class)->instance()->overview;
    expect($payables['summary']['total_owed'])->toBe(250.0);
    expect($payables['summary']['workers_owed'])->toBe(1);
    expect($payables['summary']['pending_receipts'])->toBe(1);

    // Liquidar desde Por pagar
    Livewire::test(PayablesIndex::class)
        ->call('openPayModal', $entry->id, $worker->name, $week->formattedRange(), 250.0)
        ->set('payDate', '2026-12-29')
        ->set('payAmount', '250')
        ->call('submitPayment')
        ->assertHasNoErrors();

    $summary = $entry->fresh(['dayAssignments', 'payments'])->summary();
    expect($summary['balance'])->toBe(0.0);
    expect($summary['status'])->toBe(PaymentStatus::Paid);
});

test('marks overpayment as advance balance', function () {
    $entry = WorkerWeekEntry::factory()->create(['base_pay' => 500]);

    app(PayrollService::class)->addPayment($entry->id, [
        'payment_date' => now()->toDateString(),
        'amount' => 650,
        'method' => 'cash',
    ]);

    $summary = $entry->fresh(['dayAssignments', 'payments'])->summary();
    expect($summary['balance'])->toBe(-150.0);
    expect($summary['status'])->toBe(PaymentStatus::Advance);
});

test('closed week blocks mutations until reopened', function () {
    $week = WorkWeek::factory()->create([
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-07',
        'is_closed' => true,
        'closed_at' => now()->toDateString(),
    ]);
    $entry = WorkerWeekEntry::factory()->create(['work_week_id' => $week->id, 'base_pay' => 500]);

    expect(fn () => app(PayrollService::class)->addPayment($entry->id, [
        'payment_date' => now()->toDateString(),
        'amount' => 500,
        'method' => 'cash',
    ]))->toThrow(DomainException::class);

    Livewire::test(WeekDetail::class, ['week' => $week])
        ->assertSee('Reabrir semana')
        ->call('reopenWeek');

    expect($week->refresh()->is_closed)->toBeFalse();
});

test('worker statement shows accumulated balance across weeks', function () {
    $worker = Worker::factory()->create();
    $w1 = WorkWeek::factory()->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-07']);
    $w2 = WorkWeek::factory()->create(['start_date' => '2026-12-08', 'end_date' => '2026-12-14']);
    $e1 = WorkerWeekEntry::factory()->create(['work_week_id' => $w1->id, 'worker_id' => $worker->id, 'base_pay' => 1000]);
    WorkerWeekEntry::factory()->create(['work_week_id' => $w2->id, 'worker_id' => $worker->id, 'base_pay' => 800]);

    app(PayrollService::class)->addPayment($e1->id, [
        'payment_date' => '2026-12-10',
        'amount' => 1000,
        'method' => 'transfer',
    ]);

    $this->get(route('payroll.workers.show', $worker))->assertOk();

    $statement = Livewire::test(WorkerDetail::class, ['worker' => $worker->id])->instance()->statement;
    expect($statement['total_due'])->toBe(1800.0);
    expect($statement['total_paid'])->toBe(1000.0);
    expect($statement['balance'])->toBe(800.0);
});

test('week detail prevents manipulating entries from another week', function () {
    $weekA = WorkWeek::factory()->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-07']);
    $weekB = WorkWeek::factory()->create(['start_date' => '2026-12-08', 'end_date' => '2026-12-14']);
    $entryB = WorkerWeekEntry::factory()->create(['work_week_id' => $weekB->id]);

    expect(fn () => app(PayrollService::class)->removeEntry($weekA->id, $entryB->id))
        ->toThrow(ModelNotFoundException::class);

    expect($entryB->fresh())->not->toBeNull();
});

test('database enforces unique worker per week', function () {
    $week = WorkWeek::factory()->create();
    $worker = Worker::factory()->create();

    WorkerWeekEntry::factory()->create([
        'work_week_id' => $week->id,
        'worker_id' => $worker->id,
    ]);

    expect(fn () => WorkerWeekEntry::factory()->create([
        'work_week_id' => $week->id,
        'worker_id' => $worker->id,
    ]))->toThrow(QueryException::class);
});

test('week detail can update notes and add a missing active worker', function () {
    $week = WorkWeek::factory()->create([
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-07',
        'notes' => null,
    ]);
    $existing = Worker::factory()->create(['name' => 'Uno']);
    $missing = Worker::factory()->create(['name' => 'Dos', 'base_weekly_pay' => 900]);

    WorkerWeekEntry::factory()->create([
        'work_week_id' => $week->id,
        'worker_id' => $existing->id,
    ]);

    Livewire::test(WeekDetail::class, ['week' => $week])
        ->set('weekNotes', 'Semana actualizada')
        ->call('updateWeekNotes')
        ->assertHasNoErrors()
        ->set('selectedWorkerToAdd', (string) $missing->id)
        ->call('addWorker')
        ->assertHasNoErrors();

    expect($week->refresh()->notes)->toBe('Semana actualizada');
    expect($week->entries)->toHaveCount(2);
    expect($week->entries->pluck('worker_id'))->toContain($missing->id);
});

test('grouped weeks and week detail aggregate labor and expenses by category', function () {
    $week = WorkWeek::factory()->create([
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-07',
    ]);
    $workerA = Worker::factory()->create(['name' => 'Ana']);
    $workerB = Worker::factory()->create(['name' => 'Luis']);

    $entryA = WorkerWeekEntry::factory()->create([
        'work_week_id' => $week->id,
        'worker_id' => $workerA->id,
        'base_pay' => 500,
        'extra_amount' => 30,
    ]);
    $entryB = WorkerWeekEntry::factory()->create([
        'work_week_id' => $week->id,
        'worker_id' => $workerB->id,
        'base_pay' => null,
    ]);

    $service = app(PayrollService::class);
    $service->saveDayItem($week->id, $entryA->id, [
        'work_date' => '2026-12-02',
        'entry_type' => PayrollEntryType::Expense->value,
        'category' => 'Gasolina',
        'assignment_notes' => 'Tanque',
        'amount' => '80',
    ]);
    $service->saveDayItem($week->id, $entryB->id, [
        'work_date' => '2026-12-03',
        'entry_type' => PayrollEntryType::Work->value,
        'assignment_notes' => 'Pintura',
        'amount' => '200',
    ]);
    $service->saveDayItem($week->id, $entryB->id, [
        'work_date' => '2026-12-03',
        'entry_type' => PayrollEntryType::Expense->value,
        'category' => 'Materiales',
        'assignment_notes' => 'Rodillos',
        'amount' => '150',
    ]);
    $service->saveDayItem($week->id, $entryB->id, [
        'work_date' => '2026-12-04',
        'entry_type' => PayrollEntryType::Expense->value,
        'category' => 'Gasolina',
        'assignment_notes' => 'Ida obra',
        'amount' => '40',
    ]);

    $groups = $service->getGroupedWeeks();
    $month = $groups['2026-12'];
    $weekItem = $month['weeks'][0];

    expect($month['labor_total'])->toBe(700.0);
    expect($month['expense_total'])->toBe(270.0);
    expect($month['legacy_extra_total'])->toBe(30.0);
    expect($month['expenses_by_category'])->toBe([
        'Materiales' => 150.0,
        'Gasolina' => 120.0,
    ]);
    expect($weekItem['labor_total'])->toBe(700.0);
    expect($weekItem['expense_total'])->toBe(270.0);
    expect($weekItem['expenses_by_category'])->toBe([
        'Materiales' => 150.0,
        'Gasolina' => 120.0,
    ]);

    $totals = Livewire::test(WeekDetail::class, ['week' => $week])->instance()->totals;
    expect($totals['labor_total'])->toBe(700.0);
    expect($totals['expense_total'])->toBe(270.0);
    expect($totals['expenses_by_category'])->toBe([
        'Materiales' => 150.0,
        'Gasolina' => 120.0,
    ]);

    $this->get(route('payroll.weeks'))
        ->assertOk()
        ->assertSee('Mano de obra')
        ->assertSee('Materiales')
        ->assertSee('Gasolina')
        ->assertSee('Extra previo');

    $this->get(route('payroll.weeks.show', $week))
        ->assertOk()
        ->assertSee('Desglose de gastos de la semana')
        ->assertSee('Materiales')
        ->assertSee('Gasolina')
        ->assertSee('Extra previo');
});
