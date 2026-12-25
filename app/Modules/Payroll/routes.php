<?php

use App\Modules\Payroll\Livewire\Weeks\WeekDetail;
use App\Modules\Payroll\Livewire\Weeks\WeekManager;
use App\Modules\Payroll\Livewire\Workers\WorkerManager;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/workers', WorkerManager::class)->name('payroll.workers');
    Route::get('/weeks', WeekManager::class)->name('payroll.weeks');
    Route::get('/weeks/{week}', WeekDetail::class)->name('payroll.weeks.show');
});
