<?php

use App\Models\User;
use App\Modules\Projects\Enums\ProjectExpenseCategory;
use App\Modules\Projects\Enums\ProjectNoteType;
use App\Modules\Projects\Enums\ProjectPaymentMethod;
use App\Modules\Projects\Enums\ProjectStatus;
use App\Modules\Projects\Livewire\ProjectDetail;
use App\Modules\Projects\Livewire\ProjectIndex;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectExpense;
use App\Modules\Projects\Models\ProjectExtra;
use App\Modules\Projects\Models\ProjectPayment;
use App\Modules\Projects\Services\ProjectService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('guests are redirected to login from projects routes', function () {
    $project = Project::factory()->create();

    $this->get(route('projects.index'))->assertRedirect(route('login'));
    $this->get(route('projects.show', $project))->assertRedirect(route('login'));
});

test('authenticated user can create a project and view index', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('projects.index'))->assertOk();

    Livewire::test(ProjectIndex::class)
        ->call('openCreateModal')
        ->set('form.name', 'Ampliación bodega')
        ->set('form.client_name', 'Constructora Norte')
        ->set('form.location', 'Savannah')
        ->set('form.contract_amount', '20000')
        ->set('form.estimated_budget', '12000')
        ->set('form.status', 'active')
        ->call('save')
        ->assertHasNoErrors();

    $project = Project::firstOrFail();
    expect($project->name)->toBe('Ampliación bodega');
    expect($project->client_name)->toBe('Constructora Norte');
    expect((float) $project->contract_amount)->toBe(20000.0);
});

test('calculates total contract with approved extras, paid percentage, and balance', function () {
    $this->actingAs(User::factory()->create());

    $project = Project::factory()->create([
        'contract_amount' => 10000,
        'estimated_budget' => 6000,
        'status' => ProjectStatus::Active,
    ]);

    ProjectExtra::factory()->create([
        'project_id' => $project->id,
        'amount' => 2000,
        'is_approved' => true,
    ]);
    ProjectExtra::factory()->create([
        'project_id' => $project->id,
        'amount' => 500,
        'is_approved' => false,
    ]);
    ProjectPayment::factory()->create([
        'project_id' => $project->id,
        'amount' => 3000,
        'method' => ProjectPaymentMethod::Transfer,
        'reference' => 'Cheque #101',
    ]);
    ProjectExpense::factory()->create([
        'project_id' => $project->id,
        'category' => ProjectExpenseCategory::Materials,
        'amount' => 1500,
    ]);

    $summary = Livewire::test(ProjectDetail::class, ['project' => $project])->instance()->summary;

    expect($summary['base_contract'])->toBe(10000.0);
    expect($summary['approved_extras'])->toBe(2000.0);
    expect($summary['pending_extras'])->toBe(500.0);
    expect($summary['total_contract'])->toBe(12000.0);
    expect($summary['total_paid'])->toBe(3000.0);
    expect($summary['paid_percent'])->toBe(25.0);
    expect($summary['pending_to_collect'])->toBe(9000.0);
    expect($summary['total_expenses'])->toBe(1500.0);
    expect($summary['cash_balance'])->toBe(1500.0);
    expect($summary['projected_profit'])->toBe(10500.0);
    expect($summary['budget_used_percent'])->toBe(25.0);
});

test('payment percent helper fills amount from total contract', function () {
    $this->actingAs(User::factory()->create());

    $project = Project::factory()->create(['contract_amount' => 10000]);
    ProjectExtra::factory()->create(['project_id' => $project->id, 'amount' => 2000, 'is_approved' => true]);

    $component = Livewire::test(ProjectDetail::class, ['project' => $project])
        ->call('openCreatePayment')
        ->set('paymentPercentHelper', '25')
        ->call('applyPaymentPercent');

    expect($component->get('paymentForm.amount'))->toBe('3000.00');
});

test('can register expenses, payments, extras, and notes in an open project', function () {
    $this->actingAs(User::factory()->create());

    $project = Project::factory()->create(['contract_amount' => 5000]);

    Livewire::test(ProjectDetail::class, ['project' => $project])
        ->call('openCreateExpense')
        ->set('expenseForm.description', 'Cemento')
        ->set('expenseForm.amount', '350')
        ->set('expenseForm.reference', 'https://drive.google.com/file/123')
        ->call('saveExpense')
        ->assertHasNoErrors()
        ->call('openCreatePayment')
        ->set('paymentForm.concept', 'Anticipo')
        ->set('paymentForm.amount', '2500')
        ->set('paymentForm.reference', 'Cheque #402')
        ->call('savePayment')
        ->assertHasNoErrors()
        ->call('openCreateExtra')
        ->set('extraForm.description', 'Puerta extra')
        ->set('extraForm.amount', '800')
        ->call('saveExtra')
        ->assertHasNoErrors()
        ->call('openCreateNote')
        ->set('noteForm.type', ProjectNoteType::Agreement->value)
        ->set('noteForm.content', 'Cliente aprobó color gris')
        ->call('saveNote')
        ->assertHasNoErrors();

    expect($project->expenses)->toHaveCount(1);
    expect($project->expenses->first()->referenceUrl())->toBe('https://drive.google.com/file/123');
    expect($project->payments)->toHaveCount(1);
    expect($project->payments->first()->referenceUrl())->toBeNull();
    expect($project->extras)->toHaveCount(1);
    expect($project->notes)->toHaveCount(1);
});

test('rejects unsafe javascript urls in expense references', function () {
    $expense = ProjectExpense::factory()->make(['reference' => 'javascript:alert(1)']);

    expect($expense->referenceUrl())->toBeNull();
});

test('closed project blocks mutations until reopened', function () {
    $this->actingAs(User::factory()->create());

    $project = Project::factory()->completed()->create();

    expect(fn () => app(ProjectService::class)->saveExpense($project->id, [
        'expense_date' => now()->toDateString(),
        'category' => ProjectExpenseCategory::Materials->value,
        'description' => 'Intento bloqueado',
        'amount' => 100,
    ]))->toThrow(DomainException::class);

    expect($project->expenses)->toHaveCount(0);

    Livewire::test(ProjectDetail::class, ['project' => $project])
        ->assertSee('Reabrir proyecto')
        ->call('reopenProject');

    expect($project->refresh()->status)->toBe(ProjectStatus::Active);
    expect($project->completed_at)->toBeNull();

    app(ProjectService::class)->saveExpense($project->id, [
        'expense_date' => now()->toDateString(),
        'category' => ProjectExpenseCategory::Materials->value,
        'description' => 'Gasto tras reabrir',
        'amount' => 100,
    ]);

    expect($project->expenses()->count())->toBe(1);
});

test('prevents deleting records belonging to another project', function () {
    $this->actingAs(User::factory()->create());

    $projectA = Project::factory()->create();
    $projectB = Project::factory()->create();
    $expenseB = ProjectExpense::factory()->create(['project_id' => $projectB->id]);

    expect(fn () => app(ProjectService::class)->deleteExpense($projectA->id, $expenseB->id))
        ->toThrow(ModelNotFoundException::class);

    expect($expenseB->fresh())->not->toBeNull();
});
