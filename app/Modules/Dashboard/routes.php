<?php

use App\Modules\Dashboard\Livewire\DashboardIndex;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/', DashboardIndex::class)->name('dashboard');
});
