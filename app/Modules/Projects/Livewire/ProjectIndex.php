<?php

namespace App\Modules\Projects\Livewire;

use App\Modules\Projects\Livewire\Forms\ProjectFormData;
use App\Modules\Projects\Services\ProjectService;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ProjectIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public bool $showModal = false;

    public ProjectFormData $form;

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

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->form->reset();
        $this->resetValidation();
    }

    public function render()
    {
        return view('projects::index');
    }
}
