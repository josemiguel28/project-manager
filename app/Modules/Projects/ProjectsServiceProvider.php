<?php

namespace App\Modules\Projects;

use App\Modules\Projects\Livewire\ProjectDetail;
use App\Modules\Projects\Livewire\ProjectIndex;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class ProjectsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
        $this->loadViewsFrom(__DIR__.'/Resources/views', 'projects');

        Livewire::component('projects.index', ProjectIndex::class);
        Livewire::component('projects.detail', ProjectDetail::class);
    }
}
