<?php

namespace App\Modules\Clients;

use App\Modules\Clients\Livewire\ClientDetail;
use App\Modules\Clients\Livewire\ClientIndex;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class ClientsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
        $this->loadViewsFrom(__DIR__.'/Resources/views', 'clients');

        Livewire::component('clients.index', ClientIndex::class);
        Livewire::component('clients.detail', ClientDetail::class);
    }
}
