<?php

namespace App\Modules\Dashboard;

use App\Modules\Dashboard\Livewire\DashboardIndex;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class DashboardServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
        $this->loadViewsFrom(__DIR__.'/Resources/views', 'dashboard');

        Livewire::component('dashboard.index', DashboardIndex::class);
    }
}
