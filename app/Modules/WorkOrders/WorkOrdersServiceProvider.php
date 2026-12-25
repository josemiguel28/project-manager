<?php

namespace App\Modules\WorkOrders;

use App\Modules\WorkOrders\Livewire\WorkOrderForm;
use App\Modules\WorkOrders\Livewire\WorkOrderManager;
use App\Modules\WorkOrders\Livewire\WorkOrderStats;
use App\Modules\WorkOrders\Livewire\WorkOrderTable;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class WorkOrdersServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
        $this->loadViewsFrom(__DIR__.'/Resources/views', 'work-orders');

        Livewire::component('work-orders.manager', WorkOrderManager::class);
        Livewire::component('work-orders.table', WorkOrderTable::class);
        Livewire::component('work-orders.form', WorkOrderForm::class);
        Livewire::component('work-orders.stats', WorkOrderStats::class);
    }
}
