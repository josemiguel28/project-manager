<?php

use App\Models\User;
use App\Modules\Payroll\Enums\PaymentStatus;
use App\Modules\Payroll\Livewire\Weeks\WeekDetail;
use App\Modules\Payroll\Livewire\Weeks\WeekForm;
use App\Modules\Payroll\Models\Worker;
use App\Modules\Payroll\Models\WorkerWeekEntry;
use App\Modules\Payroll\Models\WorkWeek;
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

test('week detail updates entries, categories, day assignments, and sets paid_at automatically', function () {
    $week = WorkWeek::factory()->create([
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-07',
    ]);
    $entry = WorkerWeekEntry::factory()->create([
        'work_week_id' => $week->id,
        'base_pay' => 800,
    ]);

    Livewire::test(WeekDetail::class, ['week' => $week])
        ->set("entries.{$entry->id}.extra_amount", '150')
        ->call('toggleCategory', $entry->id, 'Materiales')
        ->call('toggleCategory', $entry->id, 'InvalidCat')
        ->set("entries.{$entry->id}.extra_free_note", 'Tornillos')
        ->set("entries.{$entry->id}.payment_status", 'paid')
        ->set("assignments.{$entry->id}.2026_12_02", 'Bluffton store 033')
        ->assertHasNoErrors();

    $entry->refresh();
    expect((float) $entry->extra_amount)->toBe(150.0);
    expect($entry->extra_categories)->toBe(['Materiales']);
    expect($entry->extra_notes)->toBe('Tornillos');
    expect($entry->payment_status)->toBe(PaymentStatus::Paid);
    expect($entry->paid_at)->not->toBeNull();
    expect($entry->dayAssignments)->toHaveCount(1);
    expect($entry->dayAssignments->first()->assignment_notes)->toBe('Bluffton store 033');
});

test('week detail prevents manipulating entries from another week', function () {
    $weekA = WorkWeek::factory()->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-07']);
    $weekB = WorkWeek::factory()->create(['start_date' => '2026-12-08', 'end_date' => '2026-12-14']);
    $entryB = WorkerWeekEntry::factory()->create(['work_week_id' => $weekB->id]);

    expect(fn () => Livewire::test(WeekDetail::class, ['week' => $weekA])
        ->call('removeWorker', $entryB->id))->toThrow(ModelNotFoundException::class);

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

test('week detail totals sum base and extra keeping refund logic unchanged', function () {
    $week = WorkWeek::factory()->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-07']);
    WorkerWeekEntry::factory()->create([
        'work_week_id' => $week->id,
        'base_pay' => 1000,
        'extra_amount' => 100,
        'payment_status' => PaymentStatus::Paid,
    ]);
    WorkerWeekEntry::factory()->create([
        'work_week_id' => $week->id,
        'base_pay' => 500,
        'extra_amount' => 50,
        'payment_status' => PaymentStatus::Refund,
    ]);

    $totals = Livewire::test(WeekDetail::class, ['week' => $week])->instance()->totals;

    expect($totals['base_total'])->toBe(1500.0);
    expect($totals['extra_total'])->toBe(150.0);
    expect($totals['grand_total'])->toBe(1650.0);
    expect($totals['paid_count'])->toBe(1);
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
