<?php

namespace App\Modules\Projects\Livewire;

use App\Modules\Clients\Livewire\Forms\ClientFormData;
use App\Modules\Clients\Services\ClientService;
use App\Modules\Projects\Enums\ProjectStatus;
use App\Modules\Projects\Livewire\Forms\ProjectExpenseFormData;
use App\Modules\Projects\Livewire\Forms\ProjectExtraFormData;
use App\Modules\Projects\Livewire\Forms\ProjectFormData;
use App\Modules\Projects\Livewire\Forms\ProjectNoteFormData;
use App\Modules\Projects\Livewire\Forms\ProjectPaymentFormData;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectExpense;
use App\Modules\Projects\Models\ProjectExtra;
use App\Modules\Projects\Models\ProjectNote;
use App\Modules\Projects\Models\ProjectPayment;
use App\Modules\Projects\Services\ProjectService;
use DomainException;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detalle de proyecto')]
class ProjectDetail extends Component
{
    #[Locked]
    public int $projectId;

    public string $activeTab = 'expenses';

    public string $expenseCategoryFilter = 'all';

    public string $noteTypeFilter = 'all';

    public bool $showProjectModal = false;

    public bool $showQuickClientModal = false;

    public bool $showExpenseModal = false;

    #[Locked]
    public ?int $editingExpenseId = null;

    public bool $showPaymentModal = false;

    #[Locked]
    public ?int $editingPaymentId = null;

    public string $paymentPercentHelper = '';

    public bool $showExtraModal = false;

    #[Locked]
    public ?int $editingExtraId = null;

    public bool $showNoteModal = false;

    #[Locked]
    public ?int $editingNoteId = null;

    public ProjectFormData $projectForm;

    public ClientFormData $quickClientForm;

    public ProjectExpenseFormData $expenseForm;

    public ProjectPaymentFormData $paymentForm;

    public ProjectExtraFormData $extraForm;

    public ProjectNoteFormData $noteForm;

    public function mount(Project $project): void
    {
        $this->projectId = $project->id;
    }

    #[Computed]
    public function project(): Project
    {
        return app(ProjectService::class)->findOrFail($this->projectId);
    }

    #[Computed]
    public function clientOptions(): Collection
    {
        return app(ClientService::class)->getActiveOptions($this->project->client_id);
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function summary(): array
    {
        return app(ProjectService::class)->summary($this->project);
    }

    #[Computed]
    public function expenses(): Collection
    {
        return app(ProjectService::class)->getExpenses($this->projectId, $this->expenseCategoryFilter);
    }

    #[Computed]
    public function payments(): Collection
    {
        return app(ProjectService::class)->getPayments($this->projectId);
    }

    #[Computed]
    public function extras(): Collection
    {
        return app(ProjectService::class)->getExtras($this->projectId);
    }

    #[Computed]
    public function notes(): Collection
    {
        return app(ProjectService::class)->getNotes($this->projectId, $this->noteTypeFilter);
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['expenses', 'payments', 'extras', 'notes'], true)) {
            $this->activeTab = $tab;
        }
    }

    // --- Proyecto ---

    public function openEditProject(): void
    {
        if ($this->project->isClosed()) {
            Flux::toast(variant: 'danger', text: 'Reabre el proyecto para editar sus datos.');

            return;
        }

        $this->resetValidation();
        $this->projectForm->fillFromModel($this->project);
        $this->showProjectModal = true;
    }

    public function saveProject(ProjectService $service): void
    {
        $validated = $this->projectForm->validate($this->projectForm->rules(), $this->projectForm->messages());

        try {
            $service->saveProject($validated, $this->projectId);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $this->showProjectModal = false;
        unset($this->project, $this->summary);
        Flux::toast(variant: 'success', text: 'Proyecto actualizado.');
    }

    public function openQuickClientModal(): void
    {
        $this->quickClientForm->resetForCreate();
        $this->resetErrorBag('quickClientForm.*');
        $this->showQuickClientModal = true;
    }

    public function saveQuickClient(ClientService $clientService): void
    {
        $validated = $this->quickClientForm->validate(
            $this->quickClientForm->rules(),
            $this->quickClientForm->messages(),
        );

        $client = $clientService->save($validated);
        $this->projectForm->client_id = (string) $client->id;
        $this->projectForm->client_name = $client->name;
        $this->showQuickClientModal = false;
        $this->quickClientForm->resetForCreate();
        unset($this->clientOptions);
        Flux::toast(variant: 'success', text: 'Cliente registrado y seleccionado.');
    }

    public function changeStatus(string $status, ProjectService $service): void
    {
        $parsed = ProjectStatus::tryFrom($status);

        if (! $parsed) {
            return;
        }

        try {
            $service->changeStatus($this->projectId, $parsed);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->project, $this->summary);
        Flux::toast(variant: 'success', text: 'Estado cambiado a '.$parsed->label().'.');
    }

    public function reopenProject(ProjectService $service): void
    {
        $service->reopenProject($this->projectId);
        unset($this->project, $this->summary);
        Flux::toast(variant: 'success', text: 'Proyecto reabierto.');
    }

    public function deleteProject(ProjectService $service): void
    {
        $service->deleteProject($this->projectId);
        Flux::toast(variant: 'success', text: 'Proyecto archivado.');
        $this->redirect(route('projects.index'), navigate: true);
    }

    // --- Gastos ---

    public function openCreateExpense(): void
    {
        if ($this->project->isClosed()) {
            return;
        }

        $this->editingExpenseId = null;
        $this->expenseForm->resetForCreate();
        $this->resetValidation();
        $this->showExpenseModal = true;
    }

    public function openEditExpense(int $id): void
    {
        if ($this->project->isClosed()) {
            return;
        }

        $expense = ProjectExpense::query()->where('project_id', $this->projectId)->findOrFail($id);
        $this->editingExpenseId = $expense->id;
        $this->expenseForm->fillFromModel($expense);
        $this->resetValidation();
        $this->showExpenseModal = true;
    }

    public function saveExpense(ProjectService $service): void
    {
        $validated = $this->expenseForm->validate($this->expenseForm->rules(), $this->expenseForm->messages());

        try {
            $service->saveExpense($this->projectId, $validated, $this->editingExpenseId);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $isEdit = $this->editingExpenseId !== null;
        $this->showExpenseModal = false;
        $this->editingExpenseId = null;
        unset($this->expenses, $this->summary);
        Flux::toast(variant: 'success', text: $isEdit ? 'Gasto actualizado.' : 'Gasto registrado.');
    }

    public function deleteExpense(int $id, ProjectService $service): void
    {
        try {
            $service->deleteExpense($this->projectId, $id);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->expenses, $this->summary);
        Flux::toast(variant: 'success', text: 'Gasto eliminado.');
    }

    // --- Pagos ---

    public function openCreatePayment(): void
    {
        if ($this->project->isClosed()) {
            return;
        }

        $this->editingPaymentId = null;
        $this->paymentPercentHelper = '';
        $this->paymentForm->resetForCreate();
        $this->resetValidation();
        $this->showPaymentModal = true;
    }

    public function openEditPayment(int $id): void
    {
        if ($this->project->isClosed()) {
            return;
        }

        $payment = ProjectPayment::query()->where('project_id', $this->projectId)->findOrFail($id);
        $this->editingPaymentId = $payment->id;
        $this->paymentPercentHelper = '';
        $this->paymentForm->fillFromModel($payment);
        $this->resetValidation();
        $this->showPaymentModal = true;
    }

    public function applyPaymentPercent(): void
    {
        $percent = (float) $this->paymentPercentHelper;
        $totalContract = (float) $this->summary['total_contract'];

        if ($percent <= 0 || $totalContract <= 0) {
            return;
        }

        $this->paymentForm->amount = number_format($totalContract * ($percent / 100), 2, '.', '');
    }

    public function savePayment(ProjectService $service): void
    {
        $validated = $this->paymentForm->validate($this->paymentForm->rules(), $this->paymentForm->messages());

        try {
            $service->savePayment($this->projectId, $validated, $this->editingPaymentId);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $isEdit = $this->editingPaymentId !== null;
        $this->showPaymentModal = false;
        $this->editingPaymentId = null;
        $this->paymentPercentHelper = '';
        unset($this->payments, $this->summary);
        Flux::toast(variant: 'success', text: $isEdit ? 'Pago actualizado.' : 'Pago registrado.');
    }

    public function deletePayment(int $id, ProjectService $service): void
    {
        try {
            $service->deletePayment($this->projectId, $id);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->payments, $this->summary);
        Flux::toast(variant: 'success', text: 'Pago eliminado.');
    }

    // --- Extras ---

    public function openCreateExtra(): void
    {
        if ($this->project->isClosed()) {
            return;
        }

        $this->editingExtraId = null;
        $this->extraForm->resetForCreate();
        $this->resetValidation();
        $this->showExtraModal = true;
    }

    public function openEditExtra(int $id): void
    {
        if ($this->project->isClosed()) {
            return;
        }

        $extra = ProjectExtra::query()->where('project_id', $this->projectId)->findOrFail($id);
        $this->editingExtraId = $extra->id;
        $this->extraForm->fillFromModel($extra);
        $this->resetValidation();
        $this->showExtraModal = true;
    }

    public function saveExtra(ProjectService $service): void
    {
        $validated = $this->extraForm->validate($this->extraForm->rules(), $this->extraForm->messages());

        try {
            $service->saveExtra($this->projectId, $validated, $this->editingExtraId);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $isEdit = $this->editingExtraId !== null;
        $this->showExtraModal = false;
        $this->editingExtraId = null;
        unset($this->extras, $this->summary);
        Flux::toast(variant: 'success', text: $isEdit ? 'Extra actualizado.' : 'Extra agregado.');
    }

    public function toggleExtraApproved(int $id, ProjectService $service): void
    {
        try {
            $service->toggleExtraApproved($this->projectId, $id);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->extras, $this->summary);
        Flux::toast(variant: 'success', text: 'Estado del extra actualizado.');
    }

    public function deleteExtra(int $id, ProjectService $service): void
    {
        try {
            $service->deleteExtra($this->projectId, $id);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->extras, $this->summary);
        Flux::toast(variant: 'success', text: 'Extra eliminado.');
    }

    // --- Bitácora ---

    public function openCreateNote(): void
    {
        if ($this->project->isClosed()) {
            return;
        }

        $this->editingNoteId = null;
        $this->noteForm->resetForCreate();
        $this->resetValidation();
        $this->showNoteModal = true;
    }

    public function openEditNote(int $id): void
    {
        if ($this->project->isClosed()) {
            return;
        }

        $note = ProjectNote::query()->where('project_id', $this->projectId)->findOrFail($id);
        $this->editingNoteId = $note->id;
        $this->noteForm->fillFromModel($note);
        $this->resetValidation();
        $this->showNoteModal = true;
    }

    public function saveNote(ProjectService $service): void
    {
        $validated = $this->noteForm->validate($this->noteForm->rules(), $this->noteForm->messages());

        try {
            $service->saveNote($this->projectId, $validated, $this->editingNoteId);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        $isEdit = $this->editingNoteId !== null;
        $this->showNoteModal = false;
        $this->editingNoteId = null;
        unset($this->notes);
        Flux::toast(variant: 'success', text: $isEdit ? 'Nota actualizada.' : 'Nota agregada a la bitácora.');
    }

    public function deleteNote(int $id, ProjectService $service): void
    {
        try {
            $service->deleteNote($this->projectId, $id);
        } catch (DomainException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        unset($this->notes);
        Flux::toast(variant: 'success', text: 'Nota eliminada.');
    }

    public function render()
    {
        return view('projects::detail');
    }
}
