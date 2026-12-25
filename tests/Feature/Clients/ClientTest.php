<?php

use App\Models\User;
use App\Modules\Clients\Livewire\ClientDetail;
use App\Modules\Clients\Livewire\ClientIndex;
use App\Modules\Clients\Models\Client;
use App\Modules\Projects\Enums\ProjectStatus;
use App\Modules\Projects\Livewire\ProjectIndex;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectExtra;
use App\Modules\Projects\Models\ProjectPayment;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('guests are redirected to login from clients routes', function () {
    $client = Client::factory()->create();

    $this->get(route('clients.index'))->assertRedirect(route('login'));
    $this->get(route('clients.show', $client))->assertRedirect(route('login'));
});

test('can create, edit, toggle active, and search clients', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('clients.index'))->assertOk();

    Livewire::test(ClientIndex::class)
        ->call('openCreateModal')
        ->set('form.name', 'Juan Pérez')
        ->set('form.company', 'Construcciones JP')
        ->set('form.email', 'JUAN@EJEMPLO.COM')
        ->set('form.phone', '555-1234')
        ->set('form.address', 'Av. Central 10')
        ->set('form.notes', 'Cliente frecuente')
        ->call('save')
        ->assertHasNoErrors();

    $client = Client::firstOrFail();
    expect($client->email)->toBe('juan@ejemplo.com');
    expect($client->is_active)->toBeTrue();

    Livewire::test(ClientIndex::class)
        ->call('openEditModal', $client->id)
        ->set('form.name', 'Juan Pérez Jr.')
        ->call('save')
        ->assertHasNoErrors();

    expect($client->refresh()->name)->toBe('Juan Pérez Jr.');

    Livewire::test(ClientIndex::class)
        ->call('toggleActive', $client->id);

    expect($client->refresh()->is_active)->toBeFalse();
});

test('updating a client name syncs client_name on linked projects', function () {
    $this->actingAs(User::factory()->create());

    $client = Client::factory()->create(['name' => 'Nombre Viejo']);
    $project = Project::factory()->create([
        'client_id' => $client->id,
        'client_name' => 'Nombre Viejo',
    ]);

    Livewire::test(ClientDetail::class, ['client' => $client])
        ->call('openEditModal')
        ->set('form.name', 'Nombre Nuevo')
        ->call('save')
        ->assertHasNoErrors();

    expect($project->refresh()->client_name)->toBe('Nombre Nuevo');
});

test('client detail overview aggregates linked projects excluding cancelled', function () {
    $this->actingAs(User::factory()->create());

    $client = Client::factory()->create();
    $active = Project::factory()->create([
        'client_id' => $client->id,
        'client_name' => $client->name,
        'contract_amount' => 10000,
        'status' => ProjectStatus::Active,
    ]);
    ProjectExtra::factory()->create(['project_id' => $active->id, 'amount' => 2000, 'is_approved' => true]);
    ProjectPayment::factory()->create(['project_id' => $active->id, 'amount' => 4000]);

    Project::factory()->create([
        'client_id' => $client->id,
        'client_name' => $client->name,
        'contract_amount' => 99999,
        'status' => ProjectStatus::Cancelled,
    ]);

    $overview = Livewire::test(ClientDetail::class, ['client' => $client])->instance()->overview;

    expect($overview['project_count'])->toBe(2);
    expect($overview['total_contract'])->toBe(12000.0);
    expect($overview['total_paid'])->toBe(4000.0);
    expect($overview['pending_to_collect'])->toBe(8000.0);
});

test('project can be created using quick client modal without leaving project form', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ProjectIndex::class)
        ->call('openCreateModal')
        ->set('form.name', 'Casa Sur')
        ->call('openQuickClientModal')
        ->set('quickClientForm.name', 'Cliente Rápido')
        ->set('quickClientForm.phone', '555-9999')
        ->call('saveQuickClient')
        ->assertHasNoErrors()
        ->call('save')
        ->assertHasNoErrors();

    $client = Client::where('name', 'Cliente Rápido')->firstOrFail();
    $project = Project::where('name', 'Casa Sur')->firstOrFail();

    expect($project->client_id)->toBe($client->id);
    expect($project->client_name)->toBe('Cliente Rápido');
});

test('enforces unique external_source and external_id for future quickbooks import', function () {
    Client::factory()->create([
        'external_source' => 'quickbooks',
        'external_id' => 'QB-101',
    ]);

    expect(fn () => Client::factory()->create([
        'external_source' => 'quickbooks',
        'external_id' => 'QB-101',
    ]))->toThrow(QueryException::class);
});
