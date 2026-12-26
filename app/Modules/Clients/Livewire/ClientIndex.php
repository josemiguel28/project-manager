<?php

namespace App\Modules\Clients\Livewire;

use App\Modules\Clients\Livewire\Forms\ClientFormData;
use App\Modules\Clients\Services\ClientService;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Clientes')]
class ClientIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'active';

    public bool $showModal = false;

    #[Locked]
    public ?int $editingId = null;

    public ClientFormData $form;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function clients(): LengthAwarePaginator
    {
        return app(ClientService::class)->getFiltered($this->search, $this->statusFilter);
    }

    /**
     * @return array{total_clients: int, active_clients: int, with_projects: int}
     */
    #[Computed]
    public function summary(): array
    {
        return app(ClientService::class)->indexSummary();
    }

    public function openCreateModal(): void
    {
        $this->editingId = null;
        $this->form->resetForCreate();
        $this->resetValidation();
        $this->showModal = true;
    }

    public function openEditModal(int $id, ClientService $service): void
    {
        $client = $service->findOrFail($id);
        $this->editingId = $client->id;
        $this->form->fillFromModel($client);
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(ClientService $service): void
    {
        $validated = $this->form->validate($this->form->rules(), $this->form->messages());
        $isEdit = $this->editingId !== null;
        $service->save($validated, $this->editingId);

        $this->showModal = false;
        $this->editingId = null;
        $this->form->resetForCreate();
        $this->resetValidation();
        unset($this->clients, $this->summary);

        Flux::toast(variant: 'success', text: $isEdit ? 'Cliente actualizado.' : 'Cliente registrado.');
    }

    public function toggleActive(int $id, ClientService $service): void
    {
        $client = $service->toggleActive($id);
        unset($this->clients, $this->summary);
        Flux::toast(variant: 'success', text: $client->is_active ? 'Cliente activado.' : 'Cliente desactivado.');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->editingId = null;
        $this->form->resetForCreate();
        $this->resetValidation();
    }

    public function render()
    {
        return view('clients::index');
    }
}
