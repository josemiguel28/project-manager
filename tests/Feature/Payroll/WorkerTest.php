<?php

use App\Models\User;
use App\Modules\Payroll\Livewire\Workers\WorkerForm;
use App\Modules\Payroll\Livewire\Workers\WorkerTable;
use App\Modules\Payroll\Models\Worker;
use App\Modules\Payroll\Models\WorkerWeekEntry;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('workers page renders for authenticated user', function () {
    $this->get(route('payroll.workers'))->assertOk();
});

test('can create, edit and toggle a worker', function () {
    Livewire::test(WorkerForm::class)
        ->dispatch('open-worker-create-modal')
        ->set('name', 'Carlos')
        ->set('base_weekly_pay', '950.00')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('worker-saved');

    $worker = Worker::firstOrFail();
    expect($worker->name)->toBe('Carlos');
    expect($worker->is_active)->toBeTrue();

    Livewire::test(WorkerForm::class)
        ->dispatch('open-worker-edit-modal', id: $worker->id)
        ->set('name', 'Carlos M.')
        ->call('save')
        ->assertHasNoErrors();

    expect($worker->refresh()->name)->toBe('Carlos M.');

    Livewire::test(WorkerTable::class)
        ->call('toggleActive', $worker->id);

    expect($worker->refresh()->is_active)->toBeFalse();
});

test('worker supports soft deletes and preserves payroll entries', function () {
    $entry = WorkerWeekEntry::factory()->create();
    $worker = $entry->worker;

    $worker->delete();

    expect($worker->fresh()->trashed())->toBeTrue();
    expect($entry->fresh()->worker->name)->toBe($worker->name);
});

test('prevents hard deleting a worker that has payroll entries', function () {
    $entry = WorkerWeekEntry::factory()->create();

    expect(fn () => $entry->worker->forceDelete())->toThrow(QueryException::class);
});
