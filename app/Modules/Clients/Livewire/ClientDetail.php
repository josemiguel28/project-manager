<?php

namespace App\Modules\Clients\Livewire;

use App\Modules\Clients\Livewire\Forms\ClientFormData;
use App\Modules\Clients\Models\Client;
use App\Modules\Clients\Services\ClientService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Ficha de cliente')]
class ClientDetail extends Component
{
    #[Locked]
    public int $clientId;

    public bool $showEditModal = false;

    public ClientFormData $form;

    public function mount(Client $client): void
    {
        $this->clientId = $client->id;
    }

    #[Computed]
    public function client(): Client
    {
        return app(ClientService::class)->findOrFail($this->clientId);
    }

    /**
     * @return array{projects: Collection, project_count: int, total_contract: float, total_paid: float, pending_to_collect: float}
     */
    #[Computed]
    public function overview(): array
    {
        return app(ClientService::class)->clientOverview($this->client);
    }

    public function openEditModal(): void
    {
        $this->resetValidation();
        $this->form->fillFromModel($this->client);
        $this->showEditModal = true;
    }

    public function save(ClientService $service): void
    {
        $validated = $this->form->validate($this->form->rules(), $this->form->messages());
        $service->save($validated, $this->clientId);

        $this->showEditModal = false;
        unset($this->client, $this->overview);
        Flux::toast(variant: 'success', text: 'Cliente actualizado.');
    }

    public function toggleActive(ClientService $service): void
    {
        $client = $service->toggleActive($this->clientId);
        unset($this->client);
        Flux::toast(variant: 'success', text: $client->is_active ? 'Cliente activado.' : 'Cliente desactivado.');
    }

    public function deleteClient(ClientService $service): void
    {
        $service->delete($this->clientId);
        Flux::toast(variant: 'success', text: 'Cliente archivado.');
        $this->redirect(route('clients.index'), navigate: true);
    }

    public function render()
    {
        return view('clients::detail');
    }
}
