<?php

namespace App\Modules\Projects\Livewire;

use App\Modules\Clients\Livewire\Forms\ClientFormData;
use App\Modules\Clients\Services\ClientService;
use App\Modules\Projects\Livewire\Forms\ProjectFormData;
use App\Modules\Projects\Services\ProjectService;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Proyectos')]
class ProjectIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public bool $showModal = false;

    public bool $showQuickClientModal = false;

    public ProjectFormData $form;

    public ClientFormData $quickClientForm;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function projects(): LengthAwarePaginator
    {
        return app(ProjectService::class)->getFiltered($this->search, $this->statusFilter);
    }

    #[Computed]
    public function clientOptions(): Collection
    {
        return app(ClientService::class)->getActiveOptions();
    }

    /**
     * @return array{active_count: int, completed_count: int, total_contract: float, total_collected: float, total_expenses: float}
     */
    #[Computed]
    public function summary(): array
    {
        return app(ProjectService::class)->indexSummary();
    }

    public function openCreateModal(): void
    {
        $this->form->reset();
        $this->form->status = 'active';
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(ProjectService $service): void
    {
        $validated = $this->form->validate($this->form->rules(), $this->form->messages());
        $project = $service->saveProject($validated);

        $this->showModal = false;
        $this->form->reset();
        $this->resetValidation();
        unset($this->projects, $this->summary);

        Flux::toast(variant: 'success', text: 'Proyecto creado.');
        $this->redirect(route('projects.show', $project), navigate: true);
    }

    public function deleteProject(int $id, ProjectService $service): void
    {
        $service->deleteProject($id);
        unset($this->projects, $this->summary);
        Flux::toast(variant: 'success', text: 'Proyecto archivado.');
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
        $this->form->client_id = (string) $client->id;
        $this->form->client_name = $client->name;
        $this->showQuickClientModal = false;
        $this->quickClientForm->resetForCreate();
        unset($this->clientOptions);
        Flux::toast(variant: 'success', text: 'Cliente registrado y seleccionado.');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->showQuickClientModal = false;
        $this->form->reset();
        $this->resetValidation();
    }

    public function render()
    {
        return view('projects::index');
    }
}
