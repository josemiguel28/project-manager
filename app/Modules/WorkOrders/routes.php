<?php

use App\Modules\WorkOrders\Livewire\WorkOrderManager;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/work-orders', WorkOrderManager::class)->name('parkers.store');
});
