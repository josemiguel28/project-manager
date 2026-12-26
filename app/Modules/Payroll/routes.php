<?php

use App\Modules\Payroll\Livewire\Payables\PayablesIndex;
use App\Modules\Payroll\Livewire\Weeks\WeekDetail;
use App\Modules\Payroll\Livewire\Weeks\WeekManager;
use App\Modules\Payroll\Livewire\Workers\WorkerDetail;
use App\Modules\Payroll\Livewire\Workers\WorkerManager;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/payroll/pending', PayablesIndex::class)->name('payroll.pending');
    Route::get('/workers', WorkerManager::class)->name('payroll.workers');
    Route::get('/workers/{worker}', WorkerDetail::class)->name('payroll.workers.show');
    Route::get('/weeks', WeekManager::class)->name('payroll.weeks');
    Route::get('/weeks/{week}', WeekDetail::class)->name('payroll.weeks.show');
});
