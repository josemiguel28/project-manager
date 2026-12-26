<?php

namespace App\Modules\Payroll;

use App\Modules\Payroll\Livewire\Payables\PayablesIndex;
use App\Modules\Payroll\Livewire\Weeks\WeekDetail;
use App\Modules\Payroll\Livewire\Weeks\WeekForm;
use App\Modules\Payroll\Livewire\Weeks\WeekList;
use App\Modules\Payroll\Livewire\Weeks\WeekManager;
use App\Modules\Payroll\Livewire\Workers\WorkerDetail;
use App\Modules\Payroll\Livewire\Workers\WorkerForm;
use App\Modules\Payroll\Livewire\Workers\WorkerManager;
use App\Modules\Payroll\Livewire\Workers\WorkerTable;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class PayrollServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
        $this->loadViewsFrom(__DIR__.'/Resources/views', 'payroll');

        Livewire::component('payroll.payables.index', PayablesIndex::class);
        Livewire::component('payroll.workers.manager', WorkerManager::class);
        Livewire::component('payroll.workers.table', WorkerTable::class);
        Livewire::component('payroll.workers.form', WorkerForm::class);
        Livewire::component('payroll.workers.detail', WorkerDetail::class);
        Livewire::component('payroll.weeks.manager', WeekManager::class);
        Livewire::component('payroll.weeks.list', WeekList::class);
        Livewire::component('payroll.weeks.form', WeekForm::class);
        Livewire::component('payroll.weeks.detail', WeekDetail::class);
    }
}
